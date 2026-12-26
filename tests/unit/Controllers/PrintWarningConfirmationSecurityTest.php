<?php

namespace Tests\Unit\Controllers;

use App\Controllers\BaseController;
use PHPUnit\Framework\TestCase;

final class PrintWarningConfirmationSecurityTest extends TestCase
{
    private object $controller;

    protected function setUp(): void
    {
        $this->controller = new class extends BaseController {};
        session()->set(['id' => 9, 'outlet_id' => 7]);
    }

    public function testValidTokenIsAcceptedAndPayloadChangesAreRejected(): void
    {
        [$products, $selections, $warnings] = $this->fixture();
        $token = $this->invoke('warningConfirmation', 'print-mpdf', $products, $selections, $warnings)['token'];

        self::assertTrue($this->invoke('validWarningConfirmation', $token, 'print-mpdf', $products, $selections, $warnings));
        self::assertFalse($this->invoke('validWarningConfirmation', $token, 'print-pdf', $products, $selections, $warnings));
        $changed = $selections; $changed['101']['allvar'] = true;
        self::assertFalse($this->invoke('validWarningConfirmation', $token, 'print-mpdf', $products, $changed, $warnings));
        $changedWarnings = $warnings; $changedWarnings[0]['values']['end_period'] = '2099-01-01';
        self::assertFalse($this->invoke('validWarningConfirmation', $token, 'print-mpdf', $products, $selections, $changedWarnings));
    }

    public function testSignatureAndExpiryAreRejected(): void
    {
        [$products, $selections, $warnings] = $this->fixture();
        $token = $this->invoke('warningConfirmation', 'print-mpdf', $products, $selections, $warnings)['token'];
        [$encoded, $signature] = explode('.', $token, 2);
        self::assertFalse($this->invoke('validWarningConfirmation', $encoded . '.' . str_repeat('0', 64), 'print-mpdf', $products, $selections, $warnings));

        $expired = $this->invoke('warningPayload', 'print-mpdf', $products, $selections, $warnings, time() - 1);
        $encodedExpired = rtrim(strtr(base64_encode(json_encode($expired, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $expiredToken = $encodedExpired . '.' . hash_hmac('sha256', $encodedExpired, env('PRINT_WARNING_SIGNING_KEY'));
        self::assertFalse($this->invoke('validWarningConfirmation', $expiredToken, 'print-mpdf', $products, $selections, $warnings));
    }

    public function testFingerprintIsStableAndChangesWhenBoundDataChanges(): void
    {
        [$products, $selections, $warnings] = $this->fixture();
        $a = $this->invoke('warningBatchFingerprint', $products, $selections, $warnings);
        $b = $this->invoke('warningBatchFingerprint', $products, $selections, $warnings);
        self::assertSame($a, $b);
        $products[102]['name'] = 'Changed';
        self::assertNotSame($a, $this->invoke('warningBatchFingerprint', $products, $selections, $warnings));
    }

    private function fixture(): array
    {
        $products = [
            101 => ['id' => 101, 'name' => 'Product A', 'template_size' => 'tgg', 'end_period' => '2026-01-01'],
            102 => ['id' => 102, 'name' => 'Product B', 'template_size' => 'tgg', 'end_period' => '2026-01-01'],
        ];
        $selections = [
            '101' => ['size' => 'tgg', 'discount_mode' => 'auto', 'allvar' => false],
            '102' => ['size' => 'tgg', 'discount_mode' => 'auto', 'allvar' => false],
        ];
        $warnings = [['id' => 101, 'code' => 'expired_end_period', 'values' => ['end_period' => '2026-01-01']]];
        return [$products, $selections, $warnings];
    }

    private function invoke(string $method, mixed ...$args): mixed
    {
        $reflection = new \ReflectionMethod(BaseController::class, $method);
        $reflection->setAccessible(true);
        return $reflection->invoke($this->controller, ...$args);
    }
}
