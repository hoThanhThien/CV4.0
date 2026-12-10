<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Safely migrate selected certificate/personal document files from `public` disk to `private` disk.
 * Never deletes source files until the destination copy is verified. Supports `--dry-run`.
 */
class MigrateCertificatesToPrivateCommand extends Command
{
    protected $signature = 'certificates:migrate-private
                            {--id=* : Specific certificate IDs to migrate}
                            {--category=* : Categories to migrate (e.g. transcript, personal, degree)}
                            {--dry-run : Preview actions without modifying files or database}';

    protected $description = 'Safely migrate selected certificates/personal documents from public storage to private disk';

    public function handle(): int
    {
        $ids = array_filter((array) $this->option('id'));
        $categories = array_filter((array) $this->option('category'));
        $dryRun = (bool) $this->option('dry-run');

        if (empty($ids) && empty($categories)) {
            $this->error('Specify at least one --id or --category to prevent unintended mass changes.');
            return self::FAILURE;
        }

        $query = Certificate::query();
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }
        if (!empty($categories)) {
            $query->whereIn('category', $categories);
        }

        $records = $query->get();
        if ($records->isEmpty()) {
            $this->warn('No matching certificate records found.');
            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY-RUN] ' : '') . "Evaluating {$records->count()} certificate record(s)...");

        foreach ($records as $cert) {
            if ($cert->isPrivate() && $cert->storage_disk === 'private') {
                $this->line(" - #{$cert->id} ({$cert->title}): already on private disk, skipping.");
                continue;
            }

            $mainPath = ltrim((string) $cert->file_path, '/');
            if ($dryRun) {
                $this->line(" - [DRY-RUN] Would move #{$cert->id} ({$cert->category}) main file '{$mainPath}' to private disk.");
                continue;
            }

            if ($mainPath !== '' && Storage::disk('public')->exists($mainPath)) {
                $bytes = Storage::disk('public')->get($mainPath);
                if (!Storage::disk('private')->put($mainPath, $bytes)) {
                    $this->error("Failed writing private copy for #{$cert->id}; source untouched.");
                    continue;
                }
                if (Storage::disk('private')->exists($mainPath)) {
                    Storage::disk('public')->delete($mainPath);
                }
            }

            $updatedExtras = [];
            foreach ((array) ($cert->extra_files ?? []) as $extra) {
                $extraPath = ltrim((string) ($extra['path'] ?? ''), '/');
                if ($extraPath !== '' && Storage::disk('public')->exists($extraPath)) {
                    $bytes = Storage::disk('public')->get($extraPath);
                    if (Storage::disk('private')->put($extraPath, $bytes) && Storage::disk('private')->exists($extraPath)) {
                        Storage::disk('public')->delete($extraPath);
                        $extra['disk'] = 'private';
                    }
                }
                $updatedExtras[] = $extra;
            }

            $cert->forceFill([
                'visibility' => Certificate::VISIBILITY_PRIVATE,
                'storage_disk' => 'private',
                'extra_files' => $updatedExtras,
            ])->save();

            $this->info(" - Migrated #{$cert->id} ({$cert->title}) to private disk.");
        }

        return self::SUCCESS;
    }
}
