<?php

declare(strict_types=1);

namespace App\Commands;

use App\Libraries\PdfDownloadCleanup;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RuntimeException;

final class CleanupPdfDownloads extends BaseCommand
{
    protected $group = 'POP One';
    protected $name = 'pdf:cleanup-downloads';
    protected $description = 'Membersihkan PDF download POP One yang sudah expired.';
    protected $usage = 'pdf:cleanup-downloads [--execute] [--grace-seconds 900]';
    protected $options = [
        '--execute' => 'Jalankan penghapusan aktual; default hanya dry-run.',
        '--grace-seconds' => 'Grace period orphan/metadata invalid, default 900.',
    ];

    public function run(array $params)
    {
        $graceInput = $this->optionValue($params, 'grace-seconds');
        $grace = $graceInput === null ? 900 : filter_var($graceInput, FILTER_VALIDATE_INT);
        if ($grace === false || $grace < 0) {
            CLI::error('Nilai --grace-seconds harus bilangan bulat non-negatif.');
            return \EXIT_ERROR;
        }

        $directory = realpath(WRITEPATH . 'pricetag_downloads');
        $expected = realpath(WRITEPATH);
        if ($directory === false || $expected === false || dirname($directory) !== $expected || basename($directory) !== 'pricetag_downloads') {
            CLI::error('Direktori cleanup tidak valid.');
            return EXIT_ERROR;
        }

        try {
            $execute = $this->hasFlag($params, 'execute');
            $summary = (new PdfDownloadCleanup())->cleanup($directory, $execute, (int) $grace);
        } catch (RuntimeException $exception) {
            CLI::error($exception->getMessage());
            return EXIT_ERROR;
        }

        CLI::write($execute ? 'Mode: execute' : 'Mode: dry-run');
        foreach ($summary as $key => $value) {
            CLI::write($key . ': ' . $value);
        }
        return $summary['failed'] > 0 ? EXIT_ERROR : EXIT_SUCCESS;
    }

    private function optionValue(array $params, string $name): string|int|float|bool|null
    {
        $prefix = '--' . $name;
        foreach ($_SERVER['argv'] ?? [] as $index => $argument) {
            if ($argument === $prefix) {
                return $_SERVER['argv'][$index + 1] ?? null;
            }
            if (str_starts_with((string) $argument, $prefix . '=')) {
                return substr((string) $argument, strlen($prefix) + 1);
            }
        }
        return $params[$name] ?? CLI::getOption($name);
    }

    private function hasFlag(array $params, string $name): bool
    {
        $prefix = '--' . $name;
        return array_key_exists($name, $params)
            || in_array($prefix, $_SERVER['argv'] ?? [], true)
            || CLI::getOption($name) !== null;
    }
}
