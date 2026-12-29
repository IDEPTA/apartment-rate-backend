<?php

namespace App\Modules\Import\Services;

use App\Enums\OsmType;
use Generator;
use RuntimeException;

/** Streams the raw/zlib OSM PBF blocks used in Geofabrik extracts. */
final class OsmPbfReader
{
    public function __construct(private string $path) {}

    /** Read one entity type per pass so only referenced ways and nodes need to be retained. */
    public function entities(OsmType $type): Generator
    {
        $stream = fopen($this->path, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Не удалось открыть PBF.');
        }

        try {
            $headerSeen = false;
            while (($length = fread($stream, 4)) !== '') {
                if (strlen($length) !== 4) {
                    throw new RuntimeException('Неполный заголовок блока PBF.');
                }
                $header = $this->fields($this->read($stream, unpack('N', $length)[1], 65536));
                $blob = $this->fields($this->read($stream, $header[3][0], 32 << 20));
                $data = $blob[1][0] ?? (isset($blob[3]) ? gzuncompress($blob[3][0], 32 << 20) : false);
                if (! is_string($data) || (isset($blob[2]) && strlen($data) !== $blob[2][0])) {
                    throw new RuntimeException('Повреждённый или неподдерживаемый блок PBF.');
                }
                if ($header[1][0] === 'OSMHeader') {
                    $features = $this->fields($data)[4] ?? [];
                    if (array_diff($features, ['OsmSchema-V0.6', 'DenseNodes'])) {
                        throw new RuntimeException('Неподдерживаемые обязательные возможности OSM PBF.');
                    }
                    $headerSeen = true;
                } elseif ($header[1][0] === 'OSMData') {
                    if (! $headerSeen) {
                        throw new RuntimeException('Отсутствует заголовок OSMHeader.');
                    }
                    yield from $this->block($data, $type);
                }
            }
        } finally {
            fclose($stream);
        }
    }

    private function read($stream, int $length, int $limit): string
    {
        if ($length <= 0 || $length > $limit || strlen($data = fread($stream, $length)) !== $length) {
            throw new RuntimeException('Некорректная длина блока PBF.');
        }

        return $data;
    }

    private function block(string $data, OsmType $type): Generator
    {
        $block = $this->fields($data);
        $strings = null;
        $step = $block[17][0] ?? 100;
        $latOffset = $block[19][0] ?? 0;
        $lonOffset = $block[20][0] ?? 0;
        $field = match ($type) {
            OsmType::Node => 1, OsmType::Way => 3, OsmType::Relation => 4
        };
        foreach ($block[2] ?? [] as $group) {
            // Geofabrik groups contain one entity type. Skip large unrelated groups without decoding them.
            $first = ord($group[0]) >> 3;
            if ($first !== $field && ! ($type === OsmType::Node && $first === 2)) {
                continue;
            }
            $strings ??= $this->fields($block[1][0])[1];
            $entities = $this->fields($group);
            foreach ($entities[2] ?? [] as $dense) {
                yield from $this->denseNodes($dense, $strings, $step, $latOffset, $lonOffset);
            }
            foreach ($entities[$field] ?? [] as $raw) {
                $f = $this->fields($raw);
                $tags = [];
                $keys = $this->packed($f[2][0] ?? '');
                $values = $this->packed($f[3][0] ?? '');
                foreach ($keys as $i => $key) {
                    $tags[$strings[$key]] = $strings[$values[$i]];
                }
                $id = $f[1][0];
                if ($type === OsmType::Node) {
                    yield [$this->signed($id), $tags, ($lonOffset + $step * $this->signed($f[9][0])) / 1e9, ($latOffset + $step * $this->signed($f[8][0])) / 1e9];
                } elseif ($type === OsmType::Way) {
                    yield [$id, $tags, $f[8][0] ?? ''];
                } else {
                    $members = [];
                    $roles = $this->packed($f[8][0] ?? '');
                    $types = $this->packed($f[10][0] ?? '');
                    foreach ($this->references($f[9][0] ?? '') as $i => $ref) {
                        if ($types[$i] === 1 && in_array($strings[$roles[$i]], ['', 'outer', 'inner'], true)) {
                            $members[] = $ref;
                        }
                    }
                    yield [$id, $tags, $members];
                }
            }
        }
    }

    private function denseNodes(string $raw, array $strings, int $step, int $latOffset, int $lonOffset): Generator
    {
        $f = $this->fields($raw);
        $ids = $f[1][0];
        $lats = $f[8][0];
        $lons = $f[9][0];
        $pairs = $f[10][0] ?? '';
        $i = $a = $b = $t = $id = $lat = $lon = 0;
        while ($i < strlen($ids)) {
            $id += $this->signed($this->varint($ids, $i));
            $lat += $this->signed($this->varint($lats, $a));
            $lon += $this->signed($this->varint($lons, $b));
            $tags = [];
            if ($pairs !== '') {
                while (($key = $this->varint($pairs, $t)) !== 0) {
                    $tags[$strings[$key]] = $strings[$this->varint($pairs, $t)];
                }
            }
            yield [$id, $tags, ($lonOffset + $step * $lon) / 1e9, ($latOffset + $step * $lat) / 1e9];
        }
    }

    public function references(string $packed): Generator
    {
        $offset = $ref = 0;
        while ($offset < strlen($packed)) {
            $ref += $this->signed($this->varint($packed, $offset));
            yield $ref;
        }
    }

    private function packed(string $data): array
    {
        $values = [];
        $pos = 0;
        while ($pos < strlen($data)) {
            $values[] = $this->varint($data, $pos);
        }

        return $values;
    }

    private function fields(string $data): array
    {
        $result = [];
        $pos = 0;
        while ($pos < strlen($data)) {
            $tag = $this->varint($data, $pos);
            if (($tag & 7) === 0) {
                $value = $this->varint($data, $pos);
            } elseif (($tag & 7) === 2) {
                $size = $this->varint($data, $pos);
                if ($size < 0 || $size > strlen($data) - $pos) {
                    throw new RuntimeException('Повреждённое поле PBF.');
                }
                $value = substr($data, $pos, $size);
                $pos += $size;
            } else {
                throw new RuntimeException('Неподдерживаемый тип поля PBF.');
            }
            $result[$tag >> 3][] = $value;
        }

        return $result;
    }

    private function signed(int $number): int
    {
        return ($number >> 1) ^ -($number & 1);
    }

    private function varint(string $data, int &$pos): int
    {
        $value = 0;
        for ($shift = 0; $shift < 64 && isset($data[$pos]); $shift += 7) {
            $byte = ord($data[$pos++]);
            $value |= ($byte & 127) << $shift;
            if ($byte < 128) {
                return $value;
            }
        }

        throw new RuntimeException('Повреждённое число в PBF.');
    }
}
