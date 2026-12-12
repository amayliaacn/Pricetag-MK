<?php

namespace Tests\Unit\Libraries;

use PHPUnit\Framework\TestCase;

final class PrintWarningSigningConfigTest extends TestCase
{
    public function testDedicatedSigningKeyIsNotReadFromGlobalEncryptionKey(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/BaseController.php');

        self::assertStringContainsString("env('PRINT_WARNING_SIGNING_KEY')", $source);
        self::assertDoesNotMatchRegularExpression('/encryption\.key/', $source);
        self::assertStringContainsString("setStatusCode(503)", $source);
        self::assertStringContainsString("print_warning_configuration_unavailable", $source);
    }

    public function testLocalEnvironmentExampleDoesNotContainAnActualKey(): void
    {
        $example = (string) file_get_contents(ROOTPATH . '.env.example');

        self::assertStringContainsString('PRINT_WARNING_SIGNING_KEY=', $example);
        self::assertMatchesRegularExpression('/PRINT_WARNING_SIGNING_KEY=\s*$/m', $example);
    }
}
