<?php

namespace Tests\Unit\Libraries;

use App\Libraries\PrintBusinessValidator;
use PHPUnit\Framework\TestCase;

final class PrintBusinessValidatorTest extends TestCase
{
    private function row(array $overrides = []): array
    {
        return array_merge([
            'id' => 101,
            'sku_plu' => '12345',
            'name' => 'Produk Uji',
            'variant' => 'Varian Uji',
            'template_size' => 'kcl',
            'normal_price' => 10000,
            'promo_price' => 9000,
            'discount_percent' => null,
            'start_period' => null,
            'end_period' => '2099-12-31',
            'allocation_pcs' => 0,
        ], $overrides);
    }

    public function testRejectsMissingEndPeriodForSmallPriceDrop(): void
    {
        $result = PrintBusinessValidator::validate([$this->row(['end_period' => null])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        self::assertFalse($result['valid']);
        self::assertSame('invalid_print_business_rules', $result['code']);
        self::assertSame('missing_end_period', $result['products'][0]['problems'][0]['code']);
    }

    public function testRejectsVegetablePercentageDiscountWithoutCalculatingPromo(): void
    {
        $result = PrintBusinessValidator::validate([$this->row([
            'template_size' => 'curah',
            'promo_price' => null,
            'discount_percent' => 20,
        ])], [
            '101' => ['size' => 'curah', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        self::assertFalse($result['valid']);
        self::assertSame('invalid_print_business_rules', $result['code']);
        self::assertSame('vegetable_discount_forbidden', $result['products'][0]['problems'][0]['code']);
        self::assertNull($result['effective_products'][101]['promo_price']);
    }

    public function testClassifiesPositiveAllocationAsAllocation(): void
    {
        $result = PrintBusinessValidator::validate([$this->row(['allocation_pcs' => 12])], [
            '101' => ['size' => 'tgg', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        self::assertTrue($result['valid']);
        self::assertSame('allocation', $result['effective_products'][101]['classification']);
    }

    public function testWarningOnlyProductRemainsValid(): void
    {
        $result = PrintBusinessValidator::validate([$this->row(['variant' => ''])], [
            '101' => ['size' => 'a5', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        self::assertTrue($result['valid']);
        self::assertSame(1, $result['summary']['valid']);
        self::assertSame('empty_variant', $result['warnings'][0]['code']);
        self::assertArrayHasKey('values', $result['warnings'][0]);
        self::assertSame('', $result['warnings'][0]['values']['variant']);
    }

    public function testExpiredPeriodWarningIncludesAuthoritativeEndPeriod(): void
    {
        $result = PrintBusinessValidator::validate([$this->row(['end_period' => '2026-09-30'])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ], '2026-12-14');

        self::assertSame('expired_end_period', $result['warnings'][0]['code']);
        self::assertSame('2026-09-30', $result['warnings'][0]['values']['end_period']);
    }

    public function testA4DiscountUsesEffectivePromoAndRawPromoConflictIsRejectedFirst(): void
    {
        $result = PrintBusinessValidator::validate([$this->row([
            'template_size' => 'mpdf',
            'promo_price' => 8000,
            'discount_percent' => 20,
        ])], [
            '101' => ['size' => 'mpdf', 'discount_mode' => 'show', 'allvar' => false],
        ]);

        self::assertFalse($result['valid']);
        self::assertSame('conflicting_print_promotion', $result['code']);
    }

    public function testRejectsNominalPriceDropWithoutPromoOrDiscount(): void
    {
        $result = PrintBusinessValidator::validate([$this->row([
            'template_size' => 'kcl',
            'promo_price' => null,
            'discount_percent' => null,
        ])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        self::assertFalse($result['valid']);
        self::assertSame('missing_promotion', $result['products'][0]['problems'][0]['code']);
    }

    public function testA4PriceDropDoesNotConvertPercentageDiscount(): void
    {
        $result = PrintBusinessValidator::validate([$this->row([
            'template_size' => 'mpdf',
            'promo_price' => null,
            'discount_percent' => 5,
        ])], [
            '101' => ['size' => 'mpdf', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        self::assertTrue($result['valid']);
        self::assertNull($result['effective_products'][101]['promo_price']);
    }

    public function testEnrichesInvalidNormalPriceWithAuthoritativeZero(): void
    {
        $result = PrintBusinessValidator::validate([$this->row([
            'normal_price' => 0,
            'promo_price' => 8000,
        ])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        $problem = array_values(array_filter($result['products'][0]['problems'], static fn (array $item): bool => $item['code'] === 'invalid_normal_price'))[0];
        self::assertSame(0, $problem['values']['normal_price']);
    }

    public function testEnrichmentPreservesNullAndNegativeValues(): void
    {
        $nullResult = PrintBusinessValidator::validate([$this->row(['normal_price' => null])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ]);
        $nullProblem = array_values(array_filter($nullResult['products'][0]['problems'], static fn (array $item): bool => $item['code'] === 'invalid_normal_price'))[0];
        self::assertNull($nullProblem['values']['normal_price']);

        $negativeResult = PrintBusinessValidator::validate([$this->row(['normal_price' => -5])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ]);
        $negativeProblem = array_values(array_filter($negativeResult['products'][0]['problems'], static fn (array $item): bool => $item['code'] === 'negative_print_value'))[0];
        self::assertSame(-5, $negativeProblem['values']['normal_price']);
    }

    public function testEnrichesComparisonDiscountAndPeriodValues(): void
    {
        $result = PrintBusinessValidator::validate([$this->row([
            'normal_price' => 10000,
            'promo_price' => 12000,
            'discount_percent' => null,
        ])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ]);

        $problems = array_column($result['products'][0]['problems'], null, 'code');
        self::assertSame(10000, $problems['promo_not_lower_than_normal']['values']['normal_price']);
        self::assertSame(12000, $problems['promo_not_lower_than_normal']['values']['promo_price']);

        $periodResult = PrintBusinessValidator::validate([$this->row([
            'template_size' => 'mpdf',
            'promo_price' => null,
            'discount_percent' => 5,
            'start_period' => '2026-12-31',
            'end_period' => '2026-01-01',
        ])], [
            '101' => ['size' => 'mpdf', 'discount_mode' => 'auto', 'allvar' => false],
        ]);
        $periodProblems = array_column($periodResult['products'][0]['problems'], null, 'code');
        self::assertSame('2026-12-31', $periodProblems['period_order_invalid']['values']['start_period']);
        self::assertSame('2026-01-01', $periodProblems['period_order_invalid']['values']['end_period']);

        $discountResult = PrintBusinessValidator::validate([$this->row(['promo_price' => null, 'discount_percent' => 100])], [
            '101' => ['size' => 'kcl', 'discount_mode' => 'auto', 'allvar' => false],
        ]);
        $discountProblems = array_column($discountResult['products'][0]['problems'], null, 'code');
        self::assertSame(100, $discountProblems['invalid_print_discount']['values']['discount_percent']);
    }
}
