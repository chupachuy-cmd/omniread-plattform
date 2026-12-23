<?php

namespace App\Console\Commands;

use App\Models\BookFile;
use App\Models\Deliverable;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ReportOrphanedFiles extends Command
{
    /**
     * @var string
     */
    protected $signature = 'storage:orphans {--delete : Elimina los archivos privados no referenciados}';

    /**
     * @var string
     */
    protected $description = 'Reporta registros sin archivo y archivos privados no referenciados.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $disk = Storage::disk('private');
        $missing = 0;
        $orphans = 0;
        $deleted = 0;

        BookFile::query()->chunkById(200, function (Collection $files) use ($disk, &$missing): void {
            foreach ($files as $file) {
                if (! $disk->exists($file->storage_path)) {
                    $this->warn("Falta el archivo fuente #{$file->id}: {$file->storage_path}");
                    $missing++;
                }
            }
        });

        Deliverable::query()->chunkById(200, function (Collection $deliverables) use ($disk, &$missing): void {
            foreach ($deliverables as $deliverable) {
                if (! $disk->exists($deliverable->storage_path)) {
                    $this->warn("Falta el entregable #{$deliverable->id}: {$deliverable->storage_path}");
                    $missing++;
                }
            }
        });

        $referenced = BookFile::query()
            ->pluck('storage_path')
            ->merge(Deliverable::query()->pluck('storage_path'))
            ->flip();

        foreach ($disk->allFiles() as $path) {
            if (str_starts_with(basename($path), '.')) {
                continue;
            }

            if ($referenced->has($path)) {
                continue;
            }

            $this->line("Archivo no referenciado: {$path}");
            $orphans++;

            if ($this->option('delete')) {
                $disk->delete($path);
                $deleted++;
            }
        }

        $this->info("Registros sin archivo: {$missing}. Archivos no referenciados: {$orphans}.");

        if ($this->option('delete')) {
            $this->info("Archivos eliminados: {$deleted}.");
        }

        return self::SUCCESS;
    }
}
