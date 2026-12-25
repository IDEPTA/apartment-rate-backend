<?php

namespace App\Modules\Import\Services;

use App\Enums\CityType;
use App\Modules\Address\Models\City;
use App\Modules\Address\Models\District;
use App\Modules\Address\Models\Region;
use Closure;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use PharData;
use Ramsey\Uuid\Uuid;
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

    private const array SETTLEMENT_TYPES = [
        'г' => CityType::City,
        'п' => CityType::Settlement,
        'с' => CityType::Selo,
        'д' => CityType::Village,
        'х' => CityType::Khutor,
        'ст-ца' => CityType::Stanitsa,
        'сл' => CityType::Sloboda,
        'рп' => CityType::WorkersSettlement,
        'пгт' => CityType::UrbanTypeSettlement,
        'аул' => CityType::Aul,
    ];

    /** @var array<string, string> */
    private array $regions = [];

    /** @var array<string, string> */
    private array $cities = [];

    /** @var array<string, string> */
    private array $districts = [];

    private int $unresolvedAddresses = 0;

    /** @return array{files: int, rows: int, houses: int, children: int, excluded: int, invalid: int, regions: int, cities: int, districts: int, unresolved_addresses: int} */
    public function import(string $archivePath, int $batchSize = 1000, ?Closure $onFile = null): array
    {
        DB::disableQueryLog();
        $this->regions = $this->cities = $this->districts = [];
        $this->unresolvedAddresses = 0;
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

                if (
                    ! in_array(trim($row[$columns['type']]), self::RESIDENTIAL_TYPES, true)
                    || $this->text($row[$columns['demolished_at']]) !== null
                ) {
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

        return $stats + [
            'regions' => count($this->regions),
            'cities' => count($this->cities),
            'districts' => count($this->districts),
            'unresolved_addresses' => $this->unresolvedAddresses,
        ];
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
            $existingGeography = DB::table('addresses')
                ->whereIn('id', array_merge(array_values($existingAddresses), array_values($addressIds)))
                ->get(['id', 'city_id', 'district_id'])
                ->keyBy('id');
            $addresses = $companies = $buildings = [];

            foreach ($rows as $gisId => $row) {
                $fiasId = $row['fias_id'];
                $addressId = $addressIds[$fiasId] ?? $existingAddresses[$gisId] ?? (string) Str::uuid7();
                $geography = $this->resolveGeography($row['full_address']);
                $existingAddress = $existingGeography->get($addressId);
                $cityId = $geography['city_id'] ?? $existingAddress?->city_id;
                $districtId = $geography['district_id'];

                if ($districtId === null && $existingAddress?->city_id === $cityId) {
                    $districtId = $existingAddress?->district_id;
                }

                if ($fiasId !== null) {
                    $addressIds[$fiasId] = $addressId;
                }

                $addresses[$addressId] = [
                    'id' => $addressId,
                    'city_id' => $cityId,
                    'district_id' => $districtId,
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

            DB::table('addresses')->upsert(array_values($addresses), ['id'], ['city_id', 'district_id', 'fias_id', 'full_address', 'oktmo', 'updated_at']);

            if ($companies !== []) {
                DB::table('management_companies')->upsert(array_values($companies), ['ogrn'], ['kpp', 'name', 'updated_at']);
                $companyIds = DB::table('management_companies')->whereIn('ogrn', array_keys($companies))->pluck('id', 'ogrn')->all();

                foreach ($rows as $gisId => $row) {
                    $buildings[$gisId]['management_company_id'] = $companyIds[$row['ogrn']] ?? null;
                }
            }

            DB::table('buildings')->upsert(array_values($buildings), ['gis_id'], [
                'address_id',
                'management_company_id',
                'type',
                'condition',
                'management_method',
                'cadastral_number',
                'total_area',
                'living_area',
                'is_regional_dormitory',
                'is_municipal_dormitory',
                'dormitory_type',
                'last_synced_at',
                'updated_at',
            ]);
            DB::afterCommit(fn () => Redis::set('housing:version', (string) Str::uuid()));
        });
    }

    /** @return array{city_id: string|null, district_id: string|null} */
    private function resolveGeography(string $address): array
    {
        $parts = array_map(fn (string $part): string => trim(preg_replace('/\s+/u', ' ', $part)), explode(',', $address));

        if (preg_match('/^\d{6}$/D', $parts[0])) {
            array_shift($parts);
        }

        $regionName = array_shift($parts);

        if ($regionName === null || ! preg_match('/(?:\s(?:обл(?:асть)?|край|респ(?:ублика)?|АО|Аобл)\.?$|^(?:Респ(?:ублика)?|обл(?:асть)?|край)\.?\s)/ui', $regionName)) {
            $this->unresolvedAddresses++;

            return ['city_id' => null, 'district_id' => null];
        }

        $regionKey = mb_strtolower($regionName);
        $regionId = $this->regions[$regionKey] ??= Region::firstOrCreate(['name' => $regionName])->id;
        $path = [];

        foreach ($parts as $index => $part) {
            $path[] = mb_strtolower($part);

            if (! preg_match('/^(г|п|с|д|х|ст-ца|сл|рп|пгт|аул)\.?\s+(.+)$/ui', $part, $settlement)) {
                if (preg_match('/^(?:р-н|м\.о\.|г\.о\.)\.?\s+/ui', $part)) {
                    continue;
                }

                break;
            }

            $type = self::SETTLEMENT_TYPES[mb_strtolower($settlement[1])];

            if ($type === CityType::Village && preg_match('/^\d/u', $settlement[2])) {
                break;
            }

            // The complete territorial path distinguishes namesakes in different regional districts.
            $cityKey = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, 'gis-housing/city/'.json_encode([$regionId, $path], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            if (! isset($this->cities[$cityKey])) {
                $city = City::find($cityKey);

                if ($city === null) {
                    $city = new City([
                        'region_id' => $regionId,
                        'name' => $settlement[2],
                        'type' => $type,
                    ]);
                    $city->id = $cityKey;
                    $city->save();
                } elseif ($city->getRawOriginal('type') !== $type->value) {
                    $city->type = $type;
                    $city->save();
                }

                $this->cities[$cityKey] = $city->id;
            }

            $cityId = $this->cities[$cityKey];
            $districtId = null;

            if ($type === CityType::City && preg_match('/^р-н\.?\s+(.+)$/ui', $parts[$index + 1] ?? '', $district)) {
                $districtKey = $cityId.'/'.mb_strtolower($district[1]);
                $districtId = $this->districts[$districtKey] ??= District::firstOrCreate([
                    'city_id' => $cityId,
                    'name' => $district[1],
                ])->id;
            }

            return ['city_id' => $cityId, 'district_id' => $districtId];
        }

        $this->unresolvedAddresses++;

        return ['city_id' => null, 'district_id' => null];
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
