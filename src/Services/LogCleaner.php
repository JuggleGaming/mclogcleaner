<?php

namespace JuggleGaming\McLogCleaner\Services;

use App\Facades\Activity;
use App\Models\Server;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class LogCleaner
{
    public const LOGS_DIR = 'logs';

    public const CRASHES_DIR = 'crash-reports';

    /**
     * @param  int|null  $days  Only files dated before (today - $days) are returned; null returns every matching file.
     */
    public function findFiles(Server $server, bool $logs, bool $crashes, ?int $days): CleanupCandidates
    {
        $threshold = $days === null ? null : now()->subDays($days)->startOfDay();

        $found = [self::LOGS_DIR => [], self::CRASHES_DIR => []];
        $errors = [];
        $bytes = 0;

        foreach ([self::LOGS_DIR => $logs, self::CRASHES_DIR => $crashes] as $directory => $enabled) {
            if (! $enabled) {
                continue;
            }

            try {
                $files = collect($this->listDirectory($server, $directory))
                    ->filter(fn ($file) => $this->matchesPattern($directory, $file['name']))
                    ->filter(fn ($file) => $this->isOlderThan($file['name'], $threshold));

                $found[$directory] = $files->pluck('name')->values()->all();
                $bytes += (int) $files->sum(fn ($file) => (int) ($file['size'] ?? 0));
            } catch (Throwable $e) {
                $errors[$directory] = $e;
            }
        }

        return new CleanupCandidates($found[self::LOGS_DIR], $found[self::CRASHES_DIR], $errors, $bytes);
    }

    public function archive(Server $server, CleanupCandidates $candidates): void
    {
        $timestamp = now()->format('Y-m-d_H-i-s');

        foreach ([
            self::LOGS_DIR => [$candidates->logs, "archive-logs-{$timestamp}"],
            self::CRASHES_DIR => [$candidates->crashes, "archive-crashes-{$timestamp}"],
        ] as $directory => [$files, $name]) {
            if (empty($files)) {
                continue;
            }

            $archive = Http::daemon($server->node)
                ->timeout(60 * 15)
                ->post("/api/servers/{$server->uuid}/files/compress", [
                    'root' => '/' . $directory,
                    'files' => $files,
                    'name' => $name,
                ])
                ->throw()
                ->json();

            Activity::event('server:file.compress')
                ->subject($server)
                ->property('name', $archive['name'] ?? $name)
                ->property('directory', '/' . $directory)
                ->property('files', $files)
                ->log();
        }
    }

    public function delete(Server $server, CleanupCandidates $candidates): void
    {
        Http::daemon($server->node)
            ->post("/api/servers/{$server->uuid}/files/delete", [
                'root' => '/',
                'files' => $candidates->paths(),
            ])
            ->throw();

        foreach ([self::LOGS_DIR => $candidates->logs, self::CRASHES_DIR => $candidates->crashes] as $directory => $files) {
            if (empty($files)) {
                continue;
            }

            Activity::event('server:file.delete')
                ->subject($server)
                ->property('directory', '/' . $directory)
                ->property('files', $files)
                ->log();
        }
    }

    private function listDirectory(Server $server, string $directory): array
    {
        $files = Http::daemon($server->node)
            ->get("/api/servers/{$server->uuid}/files/list-directory", [
                'directory' => $directory,
            ])
            ->throw()
            ->json();

        return is_array($files) ? $files : [];
    }

    private function matchesPattern(string $directory, string $name): bool
    {
        return match ($directory) {
            self::LOGS_DIR => str_ends_with($name, '.log.gz'),
            self::CRASHES_DIR => str_starts_with($name, 'crash-') && str_ends_with($name, '.txt'),
        };
    }

    private function isOlderThan(string $name, ?Carbon $threshold): bool
    {
        if ($threshold === null) {
            return true;
        }

        $date = $this->extractDate($name);

        return $date !== null && $date->lessThan($threshold);
    }

    private function extractDate(string $filename): ?Carbon
    {
        if (preg_match('/(\d{4}-\d{2}-\d{2})/', $filename, $matches)) {
            $date = Carbon::createFromFormat('Y-m-d', $matches[1]);

            return $date ? $date->startOfDay() : null;
        }

        return null;
    }
}
