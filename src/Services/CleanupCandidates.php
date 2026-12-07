<?php

namespace JuggleGaming\McLogCleaner\Services;

use Throwable;

final class CleanupCandidates
{
    /**
     * @param  list<string>  $logs  File names inside logs/
     * @param  list<string>  $crashes  File names inside crash-reports/
     * @param  array<string, Throwable>  $errors  Directories that could not be read, keyed by directory
     * @param  int  $bytes  Combined size of all found files
     */
    public function __construct(
        public readonly array $logs = [],
        public readonly array $crashes = [],
        public readonly array $errors = [],
        public readonly int $bytes = 0,
    ) {}

    public function paths(): array
    {
        return array_merge(
            array_map(fn (string $name) => LogCleaner::LOGS_DIR . '/' . $name, $this->logs),
            array_map(fn (string $name) => LogCleaner::CRASHES_DIR . '/' . $name, $this->crashes),
        );
    }

    public function count(): int
    {
        return count($this->logs) + count($this->crashes);
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }
}
