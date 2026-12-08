<?php

declare(strict_types=1);

namespace App\Libraries;

use RuntimeException;

final class PdfDownloadCleanup
{
    private const LOCK_NAME = '.pop-one-downloads.lock';

    /** @var callable(string): bool */
    private $deleter;

    public function __construct(?callable $deleter = null)
    {
        $this->deleter = $deleter ?? static fn (string $path): bool => unlink($path);
    }

    /** @return array<string, int> */
    public function cleanup(string $directory, bool $execute = false, int $graceSeconds = 900): array
    {
        if ($graceSeconds < 0) {
            throw new RuntimeException('Grace period tidak boleh negatif.');
        }

        $target = $this->canonicalDirectory($directory);
        $summary = [
            'inspected' => 0, 'retained' => 0, 'candidates' => 0,
            'deleted' => 0, 'failed' => 0, 'skipped_locked' => 0,
            'freed_bytes' => 0,
        ];

        $this->withLock($target, function () use ($target, $execute, $graceSeconds, &$summary): void {
            $entries = scandir($target);
            if ($entries === false) {
                throw new RuntimeException('Direktori cleanup tidak dapat dibaca.');
            }

            $files = [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $path = $target . DIRECTORY_SEPARATOR . $entry;
                if (is_link($path) || ! is_file($path)) {
                    continue;
                }
                if (preg_match('/^([a-f0-9]{32})\.(pdf|json)$/', $entry, $match) !== 1) {
                    continue;
                }
                $files[$match[1]][$match[2]] = $path;
                $summary['inspected']++;
            }

            $now = time();
            foreach ($files as $pair) {
                $json = $pair['json'] ?? null;
                $pdf = $pair['pdf'] ?? null;
                $metadata = $json !== null ? json_decode((string) file_get_contents($json), true) : null;
                $validMetadata = is_array($metadata) && isset($metadata['expires_at']) && is_numeric($metadata['expires_at']);
                $expired = $validMetadata && (int) $metadata['expires_at'] < $now;
                $oldEnough = $this->oldEnough($json ?? $pdf, $now, $graceSeconds);
                $candidate = $expired || ! $validMetadata && $oldEnough || ($json === null || $pdf === null) && $oldEnough;

                if (! $candidate) {
                    $summary['retained'] += count($pair);
                    continue;
                }

                $summary['candidates'] += count($pair);
                if (! $execute) {
                    continue;
                }

                foreach ($pair as $path) {
                    $size = is_file($path) ? (int) filesize($path) : 0;
                    if (($this->deleter)($path)) {
                        $summary['deleted']++;
                        $summary['freed_bytes'] += $size;
                    } else {
                        $summary['failed']++;
                    }
                }
            }
        }, true);

        return $summary;
    }

    public function withLock(string $directory, callable $callback, bool $exclusive = false): mixed
    {
        $target = $this->canonicalDirectory($directory);
        $handle = fopen($target . DIRECTORY_SEPARATOR . self::LOCK_NAME, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Lock storage PDF tidak dapat dibuka.');
        }

        try {
            if (! flock($handle, $exclusive ? LOCK_EX : LOCK_SH)) {
                throw new RuntimeException('Lock storage PDF tidak dapat diperoleh.');
            }
            try {
                return $callback($target);
            } finally {
                flock($handle, LOCK_UN);
            }
        } finally {
            fclose($handle);
        }
    }

    private function canonicalDirectory(string $directory): string
    {
        $real = realpath($directory);
        if ($real === false || ! is_dir($real) || is_link($directory)) {
            throw new RuntimeException('Direktori cleanup tidak valid.');
        }
        return rtrim($real, DIRECTORY_SEPARATOR);
    }

    private function oldEnough(?string $path, int $now, int $graceSeconds): bool
    {
        if ($path === null || ! is_file($path)) {
            return false;
        }
        $mtime = filemtime($path);
        return $mtime !== false && ($now - $mtime) >= $graceSeconds;
    }
}
