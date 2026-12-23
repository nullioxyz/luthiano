<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateMediaDisk extends Command
{
    protected $signature = 'media:migrate-disk
        {--target=spaces : Disco de destino (deve existir em config/filesystems.php)}
        {--from=local,public : Discos de origem a migrar, separados por vírgula}
        {--id=* : Migrar apenas IDs específicos da tabela media (padrão: todos que baterem com --from)}
        {--dry-run : Só lista o que seria migrado, não copia nem altera o banco}
        {--delete-source : Depois de confirmar a cópia com sucesso, apaga os arquivos do disco de origem}';

    protected $description = 'Migra arquivos do spatie/laravel-medialibrary de discos locais para um disco de bucket (spaces/s3), copiando original + conversões + responsive images e atualizando a coluna disk.';

    public function handle(): int
    {
        $target = $this->option('target');
        $fromDisks = array_filter(array_map('trim', explode(',', (string) $this->option('from'))));
        $ids = $this->option('id');
        $dryRun = (bool) $this->option('dry-run');
        $deleteSource = (bool) $this->option('delete-source');

        if (empty($fromDisks)) {
            $this->error('Informe pelo menos um disco de origem em --from.');

            return self::FAILURE;
        }

        $query = Media::query()->whereIn('disk', $fromDisks);

        if (! empty($ids)) {
            $query->whereIn('id', $ids);
        }

        $mediaItems = $query->orderBy('id')->get();

        if ($mediaItems->isEmpty()) {
            $this->info('Nenhum registro de media encontrado nos discos: '.implode(', ', $fromDisks));

            return self::SUCCESS;
        }

        $this->info(sprintf(
            '%d registro(s) de media serão migrados de [%s] para "%s".%s',
            $mediaItems->count(),
            implode(', ', $fromDisks),
            $target,
            $dryRun ? ' (dry-run, nada será alterado)' : ''
        ));

        $targetDisk = Storage::disk($target);
        $migrated = 0;
        $failures = [];

        foreach ($mediaItems as $media) {
            $sourceDiskName = $media->disk;
            $sourceDisk = Storage::disk($sourceDiskName);
            $basePath = dirname($media->getPathRelativeToRoot());

            if (! $sourceDisk->exists($basePath)) {
                $this->warn("[media #{$media->id}] pasta '{$basePath}' não existe no disco '{$sourceDiskName}', pulando.");
                $failures[] = $media->id;

                continue;
            }

            $files = $sourceDisk->allFiles($basePath);

            if (empty($files)) {
                $this->warn("[media #{$media->id}] nenhum arquivo em '{$basePath}' no disco '{$sourceDiskName}', pulando.");
                $failures[] = $media->id;

                continue;
            }

            $this->line("[media #{$media->id}] {$sourceDiskName} -> {$target}: ".count($files).' arquivo(s)');

            if ($dryRun) {
                foreach ($files as $file) {
                    $this->line("  - {$file}");
                }

                continue;
            }

            $copiedOk = true;

            foreach ($files as $file) {
                try {
                    $stream = $sourceDisk->readStream($file);

                    if ($stream === false || $stream === null) {
                        throw new \RuntimeException("não foi possível abrir stream de leitura para '{$file}'.");
                    }

                    $targetDisk->writeStream($file, $stream);

                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    if (! $targetDisk->exists($file)) {
                        throw new \RuntimeException("arquivo '{$file}' não apareceu no disco de destino após a cópia.");
                    }

                    if ($targetDisk->size($file) !== $sourceDisk->size($file)) {
                        throw new \RuntimeException("tamanho de '{$file}' diverge entre origem e destino.");
                    }
                } catch (\Throwable $e) {
                    $this->error("  falhou em '{$file}': ".$e->getMessage());
                    $copiedOk = false;
                    break;
                }
            }

            if (! $copiedOk) {
                $failures[] = $media->id;
                $this->error("[media #{$media->id}] cópia incompleta — registro do banco NÃO foi alterado, nada foi apagado.");

                continue;
            }

            $media->disk = $target;
            if ($media->conversions_disk) {
                $media->conversions_disk = $target;
            }
            $media->save();

            $migrated++;
            $this->info("[media #{$media->id}] migrado com sucesso ({$sourceDiskName} -> {$target}).");

            if ($deleteSource) {
                foreach ($files as $file) {
                    $sourceDisk->delete($file);
                }
                $this->line("[media #{$media->id}] arquivos removidos do disco '{$sourceDiskName}'.");
            }
        }

        $this->newLine();
        $this->info("Concluído: {$migrated} migrado(s) de {$mediaItems->count()}.");

        if (! empty($failures)) {
            $this->warn('IDs com falha ou pulados: '.implode(', ', $failures));
        }

        return empty($failures) ? self::SUCCESS : self::FAILURE;
    }
}
