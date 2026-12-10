<?php

namespace Tests\Unit\Libraries;

use App\Libraries\PrintRequestValidator;
use PHPUnit\Framework\TestCase;

final class PrintRequestValidatorTest extends TestCase
{
    public function testNormalizesValidPayloadAndCountsProductsNotPopQuantity(): void
    {
        $result = PrintRequestValidator::parse(json_encode([
            'import_id' => 53,
            'expected_product_count' => 1,
            'products' => [[
                'id' => 101,
                'size' => 'tgg',
                'qty' => 2,
                'discount_mode' => 'auto',
                'allvar' => false,
            ]],
            'vegetable_pairs' => [],
        ], JSON_THROW_ON_ERROR), 'application/json', 'print-pdf');

        self::assertTrue($result['valid']);
        self::assertSame([101], $result['data']['tag_ids']);
        self::assertSame(['101' => 2], $result['data']['qty']);
        self::assertSame(['101' => 'tgg'], $result['data']['size']);
        self::assertSame(['101' => 'auto'], $result['data']['discount_mode']);
        self::assertSame(['101' => false], $result['data']['allvar']);
    }

    public function testNormalizesAllVarianAsBooleanTrueForTanggung(): void
    {
        $result = PrintRequestValidator::parse(json_encode([
            'import_id' => null,
            'expected_product_count' => 1,
            'products' => [[
                'id' => 101,
                'size' => 'tgg',
                'qty' => 1,
                'discount_mode' => 'auto',
                'allvar' => true,
            ]],
            'vegetable_pairs' => [],
        ], JSON_THROW_ON_ERROR), 'application/json', 'print-pdf');

        self::assertTrue($result['valid']);
        self::assertTrue($result['data']['allvar']['101']);
        self::assertStringContainsString('$allvarMap[$tagId] === true', (string) file_get_contents(APPPATH . 'Controllers/PrintPdf.php'));
    }

    public function testNormalizesSmallTriangleImportIdForControllerUse(): void
    {
        $result = PrintRequestValidator::parse(json_encode([
            'import_id' => 53,
            'expected_product_count' => 1,
            'products' => [[
                'id' => 101,
                'size' => 'segitiga_kecil',
                'qty' => 1,
                'discount_mode' => 'auto',
                'allvar' => false,
            ]],
            'vegetable_pairs' => [],
        ], JSON_THROW_ON_ERROR), 'application/json', 'print-mpdf');

        self::assertTrue($result['valid']);
        self::assertSame(53, $result['data']['import_id']);
    }

    public function testActivePrintControllersDoNotReadPrintPayloadWithGetPost(): void
    {
        self::assertDoesNotMatchRegularExpression("/getPost\\('(?:import_id|tag_ids|qty|size|allvar|discount_mode|vegetable_pairs)'/", (string) file_get_contents(APPPATH . 'Controllers/PrintPdf.php'));
        self::assertDoesNotMatchRegularExpression("/getPost\\('(?:import_id|tag_ids|qty|size|allvar|discount_mode|vegetable_pairs)'/", (string) file_get_contents(APPPATH . 'Controllers/PrintMpdf.php'));
    }

    public function testRejectsLegacyFormDataContentTypeWithReloadGuidance(): void
    {
        $result = PrintRequestValidator::parse('tag_ids[]=101', 'multipart/form-data', 'print-pdf');

        self::assertFalse($result['valid']);
        self::assertSame(415, $result['status']);
        self::assertSame('unsupported_print_payload', $result['code']);
    }

    public function testRejectsExpectedCountMismatch(): void
    {
        $result = PrintRequestValidator::parse(json_encode([
            'import_id' => null,
            'expected_product_count' => 2,
            'products' => [[
                'id' => 101,
                'size' => 'mpdf',
                'qty' => 1,
                'discount_mode' => 'auto',
                'allvar' => false,
            ]],
            'vegetable_pairs' => [],
        ], JSON_THROW_ON_ERROR), 'application/json', 'print-mpdf');

        self::assertFalse($result['valid']);
        self::assertSame('incomplete_print_payload', $result['code']);
    }

    public function testRejectsEmptySelectionBeforeValidatingPositiveProductCount(): void
    {
        $result = PrintRequestValidator::parse(json_encode([
            'import_id' => 53,
            'expected_product_count' => 0,
            'products' => [],
            'vegetable_pairs' => [],
        ], JSON_THROW_ON_ERROR), 'application/json', 'print-pdf');

        self::assertFalse($result['valid']);
        self::assertSame(422, $result['status']);
        self::assertSame('empty_selection', $result['code']);
    }

    public function testRejectsDuplicateProductIds(): void
    {
        $payload = [
            'import_id' => null,
            'expected_product_count' => 2,
            'products' => [
                ['id' => 101, 'size' => 'mpdf', 'qty' => 1, 'discount_mode' => 'auto', 'allvar' => false],
                ['id' => 101, 'size' => 'mpdf', 'qty' => 1, 'discount_mode' => 'auto', 'allvar' => false],
            ],
            'vegetable_pairs' => [],
        ];

        $result = PrintRequestValidator::parse(json_encode($payload, JSON_THROW_ON_ERROR), 'application/json', 'print-mpdf');

        self::assertFalse($result['valid']);
        self::assertSame('duplicate_print_product', $result['code']);
    }

    public function testRejectsNonStrictNumericFields(): void
    {
        $payload = [
            'import_id' => null,
            'expected_product_count' => 1,
            'products' => [['id' => 101, 'size' => 'mpdf', 'qty' => '1', 'discount_mode' => 'auto', 'allvar' => false]],
            'vegetable_pairs' => [],
        ];

        $result = PrintRequestValidator::parse(json_encode($payload, JSON_THROW_ON_ERROR), 'application/json', 'print-mpdf');

        self::assertFalse($result['valid']);
        self::assertSame('invalid_print_field', $result['code']);
    }

    public function testRejectsMixedSizesAndInvalidPairStructure(): void
    {
        $payload = [
            'import_id' => null,
            'expected_product_count' => 2,
            'products' => [
                ['id' => 101, 'size' => 'vegetable_tgg', 'qty' => 1, 'discount_mode' => 'auto', 'allvar' => false],
                ['id' => 102, 'size' => 'curah', 'qty' => 1, 'discount_mode' => 'auto', 'allvar' => false],
            ],
            'vegetable_pairs' => [['top_id' => 101, 'qty' => 1]],
        ];

        $result = PrintRequestValidator::parse(json_encode($payload, JSON_THROW_ON_ERROR), 'application/json', 'print-mpdf');

        self::assertFalse($result['valid']);
        self::assertContains($result['code'], ['invalid_template_selection', 'invalid_vegetable_pair']);
    }
}
