<?php

namespace JuggleGaming\McLogCleaner\Console\Commands;

use App\Models\Server;
use Illuminate\Console\Command;
use JuggleGaming\McLogCleaner\Services\LogCleaner;

class CleanLogsCommand extends Command
{
    protected $signature = 'mclogcleaner:clean
                            {server_uuid : The UUID of the server}
                            {--days= : Only process files older than this number of days (default: plugin setting)}
                            {--all : Process all matching files regardless of their age}
                            {--logs : Only process log files}
                            {--crashes : Only process crash reports}
                            {--archive : Archive the files before deleting them}
                            {--delete : Delete the files without archiving them}
                            {--dry-run : Simulate the cleanup without changing any files}';

    protected $description = 'Cleans up old Minecraft logs and crash reports for a specific server using its UUID';

    public function handle(LogCleaner $cleaner): int
    {
        if ($this->option('all') && $this->option('days') !== null) {
            $this->error('--all and --days cannot be combined.');
            return Command::FAILURE;
        }

        if ($this->option('archive') && $this->option('delete')) {
            $this->error('--archive and --delete cannot be combined.');
            return Command::FAILURE;
        }

        $days = $this->resolveDays();
        if ($days === false) {
            $this->error('--days must be a whole number of 0 or greater.');
            return Command::FAILURE;
        }

        [$cleanLogs, $cleanCrashes] = $this->resolveTargets();
        $archive = $this->resolveArchive();
        $isDryRun = (bool) $this->option('dry-run');

        $serverUuid = $this->argument('server_uuid');
        $server = Server::where('uuid', $serverUuid)->first();

        if (! $server) {
            $this->error("Server with UUID '{$serverUuid}' was not found.");
            return Command::FAILURE;
        }

        $targets = array_filter([
            $cleanLogs ? 'logs' : null,
            $cleanCrashes ? 'crash reports' : null,
        ]);

        $this->info(sprintf(
            "Searching %s%s on server '%s' (action: %s)...",
            implode(' and ', $targets),
            $days === null ? ' of any age' : " older than {$days} days",
            $server->name,
            $archive ? 'archive' : 'delete',
        ));

        try {
            $candidates = $cleaner->findFiles($server, $cleanLogs, $cleanCrashes, $days);

            foreach ($candidates->errors as $directory => $error) {
                $label = $directory === LogCleaner::LOGS_DIR ? 'logs' : 'crash reports';
                $this->warn("Could not read {$label}: " . $error->getMessage());
            }

            $files = $candidates->paths();
            $count = count($files);

            if ($count === 0) {
                $this->info('No files were found that match the selection.');
                return Command::SUCCESS;
            }

            $size = convert_bytes_to_readable($candidates->bytes);

            if ($isDryRun) {
                $this->warn($archive
                    ? "[Dry-Run] Would archive {$count} files."
                    : "[Dry-Run] Would delete {$count} files ({$size} would be freed).");
                $this->newLine();
                $this->listFiles($files);
                return Command::SUCCESS;
            }

            $this->info($archive ? 'Archiving the following files:' : 'Deleting the following files:');
            $this->listFiles($files);

            if ($archive) {
                $cleaner->archive($server, $candidates);
            }

            $cleaner->delete($server, $candidates);

            $this->newLine();
            $this->info($archive
                ? "Successfully archived {$count} files."
                : "Successfully deleted {$count} files ({$size} freed).");

            return Command::SUCCESS;

        } catch (\Throwable $e) {
            report($e);

            $this->error('Error while cleaning files:');
            $this->error($e->getMessage());

            return Command::FAILURE;
        }
    }

    private function resolveDays(): int|null|false
    {
        if ($this->option('all')) {
            return null;
        }

        $option = $this->option('days');

        if ($option !== null) {
            $days = filter_var($option, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

            return $days === false ? false : $days;
        }

        $mode = config('mclogcleaner.default_mode', 7);

        return match (true) {
            $mode === 'custom' => (int) config('mclogcleaner.default_custom_days', 14),
            (int) $mode === -1 => null,
            default => (int) $mode,
        };
    }

    /**
     * @return array{0: bool, 1: bool} [logs, crashes]
     */
    private function resolveTargets(): array
    {
        $logs = (bool) $this->option('logs');
        $crashes = (bool) $this->option('crashes');

        if ($logs || $crashes) {
            return [$logs, $crashes];
        }

        $defaults = config('mclogcleaner.default_targets', ['logs']);

        return [in_array('logs', $defaults, true), in_array('crashes', $defaults, true)];
    }

    private function resolveArchive(): bool
    {
        if ($this->option('archive')) {
            return true;
        }

        if ($this->option('delete')) {
            return false;
        }

        return config('mclogcleaner.default_action', 'delete') === 'archive';
    }

    /**
     * @param  list<string>  $files
     */
    private function listFiles(array $files): void
    {
        foreach ($files as $file) {
            $this->line(" - {$file}");
        }
    }
}
