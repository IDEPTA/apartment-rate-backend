<?php

namespace App\Modules\Import\Commands;

use App\Modules\Import\Services\GisHousingImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportGisHousing extends Command
{
    protected $signature = 'import:gis-housing {--batch=1000 : Количество домов в пакете (1–2000)}';

    protected $description = 'Импорт жилых домов из архива реестра ГИС ЖКХ';

    /**
     * Execute the console command.
     */
    public function handle(GisHousingImporter $importer): int
    {
        $directory = storage_path('app/imports/gis-housing');
        $archives = array_values(array_filter(
            glob($directory.'/*') ?: [],
            fn (string $path): bool => is_file($path) && preg_match('/\.(?:zip|tar|tar\.gz|tgz)$/iD', $path) === 1,
        ));
        $batchSize = filter_var($this->option('batch'), FILTER_VALIDATE_INT);

        if (count($archives) !== 1) {
            $this->error("В каталоге {$directory} должен находиться ровно один архив ZIP, TAR или TAR.GZ. Найдено: ".count($archives));

            return self::FAILURE;
        }

        $archive = $archives[0];

        if (! is_readable($archive)) {
            $this->error('Архив недоступен для чтения.');

            return self::FAILURE;
        }

        if ($batchSize === false || $batchSize < 1 || $batchSize > 2000) {
            $this->error('Размер пакета должен быть целым числом от 1 до 2000.');

            return self::FAILURE;
        }

        $this->info('Импорт начат. CSV читаются из архива без распаковки.');

        try {
            $stats = $importer->import($archive, $batchSize, function (string $file, array $stats): void {
                $this->line("Обработан {$file}. Всего домов: {$stats['houses']}.");
            });
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            $this->warn('Уже записанные пакеты сохранены. После устранения ошибки импорт можно повторить.');

            return self::FAILURE;
        }

        $this->table(['CSV', 'Строк', 'Домов', 'Помещений/комнат', 'Нежилых/снесённых', 'Ошибочных строк'], [[
            $stats['files'], $stats['rows'], $stats['houses'], $stats['children'], $stats['excluded'], $stats['invalid'],
        ]]);
        $this->info(sprintf('Готово. Пик выделенной памяти PHP: %.1f МБ. Архив сохранён.', memory_get_peak_usage(true) / 1024 / 1024));

        return self::SUCCESS;
    }
}
