<?php

namespace App\Modules\Import\Services;

use Closure;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PharData;
use RecursiveIteratorIterator;
use RuntimeException;
use UnexpectedValueException;
use ZipArchive;

class GisHousingImporter
{
    private const array COLUMNS = [
        'full_address' => 'Адрес ОЖФ',
        'fias_id' => 'Глобальный уникальный идентификатор дома по ФИАС',
        'oktmo' => 'Код ОКТМО',
        'management_method' => 'Способ управления',
        'ogrn' => 'ОГРН организации, осуществляющей управление домом',
        'kpp' => 'КПП организации, осуществляющей управление домом',
        'company_name' => 'Наименование организации, осуществляющей управление домом',
        'type' => 'Тип дома',
        'condition' => 'Состояние',
        'total_area' => 'Общая площадь дома',
        'living_area' => 'Жилая площадь в доме',
        'is_regional_dormitory' => 'Дом находится в собственности субъекта Российской Федерации и в полном объеме используется в качестве общежития',
        'is_municipal_dormitory' => 'Дом находится в муниципальной собственности и в полном объеме используется в качестве общежития',
        'dormitory_type' => 'Тип общежития',
        'demolished_at' => 'Дата сноса объекта',
        'cadastral_number' => 'Кадастровый номер',
        'gis_id' => 'Глобальный уникальный идентификатор дома',
        'premise_id' => 'Глобальный уникальный идентификатор помещения',
        'room_id' => 'Глобальный уникальный идентификатор комнаты',
    ];

    private const array RESIDENTIAL_TYPES = ['Жилой', 'Многоквартирный', 'Жилой дом блокированной застройки'];

    /** @return array{files: int, rows: int, houses: int, children: int, excluded: int, invalid: int} */
    public function import(string $archivePath, int $batchSize = 1000, ?Closure $onFile = null): array
    {
        DB::disableQueryLog();
        $stats = ['files' => 0, 'rows' => 0, 'houses' => 0, 'children' => 0, 'excluded' => 0, 'invalid' => 0];

        foreach ($this->csvStreams($archivePath) as $name => $stream) {
            $stats['files']++;
            $headerLine = fgets($stream);

            if ($headerLine === false) {
                throw new RuntimeException("Пустой CSV: {$name}");
            }

            $header = str_getcsv(ltrim($headerLine, "\xEF\xBB\xBF"), '|', '"', '');
            $header = array_map(fn (?string $value): string => trim((string) $value), $header);
            $indexes = array_flip($header);
            $columns = [];

            foreach (self::COLUMNS as $key => $label) {
                if (! array_key_exists($label, $indexes)) {
                    throw new RuntimeException("В {$name} отсутствует колонка: {$label}");
                }

                $columns[$key] = $indexes[$label];
            }

            $batch = [];

            while (($row = fgetcsv($stream, 0, '|', '"', '')) !== false) {
                $stats['rows']++;

                if (count($row) !== count($header)) {
                    $stats['invalid']++;

                    continue;
                }

                if ($this->text($row[$columns['premise_id']]) !== null || $this->text($row[$columns['room_id']]) !== null) {
                    $stats['children']++;

                    continue;
                }

                if (! in_array(trim($row[$columns['type']]), self::RESIDENTIAL_TYPES, true)
                    || $this->text($row[$columns['demolished_at']]) !== null) {
                    $stats['excluded']++;

                    continue;
                }

                $house = [];

                foreach ($columns as $key => $index) {
                    $house[$key] = $this->text($row[$index]);
                }

                if (! Str::isUuid($house['gis_id']) || $house['full_address'] === null) {
                    $stats['invalid']++;

                    continue;
                }

                $house['gis_id'] = strtolower($house['gis_id']);
                $house['fias_id'] = Str::isUuid($house['fias_id']) ? strtolower($house['fias_id']) : null;
                $batch[$house['gis_id']] = $house;

                if (count($batch) >= $batchSize) {
                    $this->saveBatch($batch);
                    $stats['houses'] += count($batch);
                    $batch = [];
                }
            }

            if (! feof($stream)) {
                throw new RuntimeException("Ошибка чтения CSV: {$name}");
            }

            if ($batch !== []) {
                $this->saveBatch($batch);
                $stats['houses'] += count($batch);
            }

            if ($onFile !== null) {
                $onFile($name, $stats);
            }
        }

        if ($stats['files'] === 0) {
            throw new RuntimeException('В архиве не найдены CSV-файлы.');
        }

        return $stats;
    }

    /** @return Generator<string, resource> */
    private function csvStreams(string $archivePath): Generator
    {
        $zip = new ZipArchive;

        if ($zip->open($archivePath, ZipArchive::RDONLY) === true) {
            try {
                for ($index = 0; $index < $zip->numFiles; $index++) {
                    $name = $zip->getNameIndex($index);

                    if ($name === false || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'csv') {
                        continue;
                    }

                    $stream = $zip->getStreamIndex($index);

                    if ($stream === false) {
                        throw new RuntimeException("Не удалось прочитать файл из ZIP: {$name}");
                    }

                    try {
                        yield $name => $stream;
                    } finally {
                        fclose($stream);
                    }
                }
            } finally {
                $zip->close();
            }

            return;
        }

        try {
            $archive = new PharData($archivePath);
        } catch (UnexpectedValueException $exception) {
            throw new RuntimeException('Не удалось открыть архив. Поддерживаются ZIP, TAR и TAR.GZ.', previous: $exception);
        }

        foreach (new RecursiveIteratorIterator($archive) as $file) {
            if (! $file->isFile() || $file->isLink() || strtolower($file->getExtension()) !== 'csv') {
                continue;
            }

            $stream = fopen($file->getPathname(), 'rb');

            if ($stream === false) {
                throw new RuntimeException("Не удалось прочитать файл из TAR: {$file->getFilename()}");
            }

            try {
                yield $file->getFilename() => $stream;
            } finally {
                fclose($stream);
            }
        }
    }

    /** @param array<string, array<string, string|null>> $rows */
    private function saveBatch(array $rows): void
    {
        DB::transaction(function () use ($rows): void {
            $now = now()->toDateTimeString();
            $existingAddresses = DB::table('buildings')->whereIn('gis_id', array_keys($rows))->pluck('address_id', 'gis_id')->all();
            $fiasIds = array_values(array_filter(array_column($rows, 'fias_id')));
            $addressIds = DB::table('addresses')->whereIn('fias_id', $fiasIds)->pluck('id', 'fias_id')->all();
            $addresses = $companies = $buildings = [];

            foreach ($rows as $gisId => $row) {
                $fiasId = $row['fias_id'];
                $addressId = $addressIds[$fiasId] ?? $existingAddresses[$gisId] ?? (string) Str::uuid7();

                if ($fiasId !== null) {
                    $addressIds[$fiasId] = $addressId;
                }

                $addresses[$addressId] = [
                    'id' => $addressId,
                    'fias_id' => $fiasId,
                    'full_address' => $row['full_address'],
                    'oktmo' => preg_match('/^\d{8}(?:\d{3})?$/D', $row['oktmo'] ?? '') ? $row['oktmo'] : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (preg_match('/^\d{13}(?:\d{2})?$/D', $row['ogrn'] ?? '')) {
                    $companies[$row['ogrn']] = [
                        'id' => (string) Str::uuid7(),
                        'ogrn' => $row['ogrn'],
                        'kpp' => $row['kpp'],
                        'name' => $row['company_name'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $buildings[$gisId] = [
                    'id' => (string) Str::uuid7(),
                    'gis_id' => $gisId,
                    'address_id' => $addressId,
                    'management_company_id' => null,
                    'type' => $row['type'],
                    'condition' => $row['condition'],
                    'management_method' => $row['management_method'],
                    'cadastral_number' => $row['cadastral_number'],
                    'total_area' => $this->decimal($row['total_area']),
                    'living_area' => $this->decimal($row['living_area']),
                    'is_regional_dormitory' => $this->boolean($row['is_regional_dormitory']),
                    'is_municipal_dormitory' => $this->boolean($row['is_municipal_dormitory']),
                    'dormitory_type' => $row['dormitory_type'],
                    'last_synced_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('addresses')->upsert(array_values($addresses), ['id'], ['fias_id', 'full_address', 'oktmo', 'updated_at']);

            if ($companies !== []) {
                DB::table('management_companies')->upsert(array_values($companies), ['ogrn'], ['kpp', 'name', 'updated_at']);
                $companyIds = DB::table('management_companies')->whereIn('ogrn', array_keys($companies))->pluck('id', 'ogrn')->all();

                foreach ($rows as $gisId => $row) {
                    $buildings[$gisId]['management_company_id'] = $companyIds[$row['ogrn']] ?? null;
                }
            }

            DB::table('buildings')->upsert(array_values($buildings), ['gis_id'], [
                'address_id', 'management_company_id', 'type', 'condition', 'management_method',
                'cadastral_number', 'total_area', 'living_area', 'is_regional_dormitory',
                'is_municipal_dormitory', 'dormitory_type', 'last_synced_at', 'updated_at',
            ]);
        });
    }

    private function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return in_array($value, ['', '-', 'Не выбран', 'Информация не размещена в системе'], true) ? null : $value;
    }

    private function decimal(?string $value): ?string
    {
        $value = str_replace([',', ' ', "\xC2\xA0"], ['.', '', ''], $value ?? '');

        return preg_match('/^\d{1,12}(?:\.\d{1,4})?$/D', $value) ? $value : null;
    }

    private function boolean(?string $value): ?bool
    {
        return match ($value) {
            'да' => true,
            'нет' => false,
            default => null,
        };
    }
}
