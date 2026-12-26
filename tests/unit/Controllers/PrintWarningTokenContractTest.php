<?php

namespace Tests\Unit\Controllers;

use PHPUnit\Framework\TestCase;

final class PrintWarningTokenContractTest extends TestCase
{
    public function testWarningTokenUsesOneBatchFingerprintInsteadOfProductRows(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/BaseController.php');

        self::assertStringContainsString("'batch_fingerprint' => \$this->warningBatchFingerprint", $source);
        self::assertStringContainsString("hash('sha256'", $source);
        self::assertStringContainsString("'data' => \$product", $source);
    }

    public function testWarningFingerprintStillBindsProductSelectionAndWarnings(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/BaseController.php');

        self::assertStringContainsString("'selection' => \$selections[(string) \$id] ?? []", $source);
        self::assertStringContainsString("'warnings' => \$warnings", $source);
        self::assertStringNotContainsString("'products' => \$relevant", $source);
        self::assertStringNotContainsString("'warning_count' => count(\$warnings)", $source);
    }
}
