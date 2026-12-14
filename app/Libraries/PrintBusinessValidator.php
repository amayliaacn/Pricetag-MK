<?php

declare(strict_types=1);

namespace App\Libraries;

final class PrintBusinessValidator
{
    /**
     * @param array<int,array<string,mixed>> $products Authorized product rows only.
     * @param array<string,array{size:string,discount_mode:string,allvar:bool}> $selections
     * @return array{valid:bool,code:string|null,message:string|null,products:array,warnings:array,summary:array,effective_products:array}
     */
    public static function validate(array $products, array $selections, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $errors = [];
        $warnings = [];
        $effective = [];

        foreach ($products as $product) {
            $id = (int) ($product['id'] ?? 0);
            $selection = $selections[(string) $id] ?? [];
            $size = (string) ($selection['size'] ?? $product['template_size'] ?? '');
            $mode = (string) ($selection['discount_mode'] ?? 'auto');
            $allvar = ($selection['allvar'] ?? false) === true;
            $problems = [];
            $solutions = [];
            $rawPromo = self::number($product['promo_price'] ?? null);
            $rawDiscount = self::number($product['discount_percent'] ?? null);
            $normal = self::number($product['normal_price'] ?? null);
            $allocation = self::number($product['allocation_pcs'] ?? null);
            $effectivePromo = $rawPromo > 0 ? (int) round($rawPromo) : null;

            if (trim((string) ($product['name'] ?? '')) === '') {
                self::add($problems, $solutions, 'missing_product_name', 'Nama produk wajib diisi.', 'Isi nama produk.');
            }

            $discountCheck = DiscountValidator::forPrinting($product['discount_percent'] ?? null);
            if (! $discountCheck['valid']) {
                self::add($problems, $solutions, 'invalid_print_discount', $discountCheck['message'] ?? 'Diskon tidak valid.', 'Perbaiki persentase diskon.');
            }

            if ($rawPromo > 0 && $rawDiscount > 0) {
                return self::conflict($product, $rawPromo, $rawDiscount, $effective);
            }

            if ($size === 'curah' && $rawDiscount > 0) {
                self::add($problems, $solutions, 'vegetable_discount_forbidden', 'Vegetable hanya menerima harga promo nominal.', 'Kosongkan persentase diskon dan isi harga promo nominal.');
            }

            $diskonOnly = $size === 'a5' && $normal <= 0 && $rawPromo <= 0 && $rawDiscount > 0;
            $requiresPromo = in_array($size, ['tgg', 'kcl', 'a5', 'segitiga', 'segitiga_kecil', 'curah'], true)
                && ! $diskonOnly
                && ! ($size === 'segitiga' && $normal > 0 && $rawPromo <= 0 && $rawDiscount <= 0)
                && $rawDiscount <= 0;
            if ($requiresPromo && $rawPromo <= 0) {
                self::add($problems, $solutions, 'missing_promotion', 'Harga promo atau diskon aktif diperlukan untuk variasi ini.', 'Isi harga promo nominal atau persentase diskon yang valid.');
            }

            if ($normal < 0 || $rawPromo < 0 || $allocation < 0) {
                self::add($problems, $solutions, 'negative_print_value', 'Nilai harga atau alokasi tidak boleh negatif.', 'Perbaiki nilai menjadi kosong, nol, atau positif sesuai variasi.');
            }

            $endRequired = in_array($size, ['tgg', 'kcl', 'mpdf', 'segitiga_kecil', 'a5', 'segitiga'], true)
                && ! ($size === 'a5' && $rawDiscount <= 0 && $rawPromo <= 0);
            if ($endRequired && trim((string) ($product['end_period'] ?? '')) === '') {
                self::add($problems, $solutions, 'missing_end_period', 'Akhir periode wajib diisi dan harus berupa tanggal valid.', 'Isi akhir periode sebelum mencetak.');
            }
            if (trim((string) ($product['end_period'] ?? '')) !== '' && ! self::dateValue((string) $product['end_period'])) {
                self::add($problems, $solutions, 'invalid_end_period', 'Akhir periode tidak valid.', 'Gunakan tanggal yang valid.');
            }
            if (in_array($size, ['mpdf'], true) && $rawDiscount > 0 && trim((string) ($product['start_period'] ?? '')) !== '') {
                if (! self::dateValue((string) $product['start_period'])) {
                    self::add($problems, $solutions, 'invalid_start_period', 'Awal periode tidak valid.', 'Gunakan tanggal yang valid.');
                } elseif (self::dateValue((string) $product['end_period']) && $product['start_period'] > $product['end_period']) {
                    self::add($problems, $solutions, 'period_order_invalid', 'Awal periode tidak boleh melebihi akhir periode.', 'Perbaiki urutan periode.');
                }
            }

            if ($normal <= 0 && ! ($size === 'a5' && $rawDiscount > 0 && $rawPromo <= 0)) {
                self::add($problems, $solutions, 'invalid_normal_price', 'Harga normal harus positif untuk variasi ini.', 'Isi harga normal positif.');
            }
            if ($rawPromo > 0 && $normal > 0 && $rawPromo >= $normal) {
                self::add($problems, $solutions, 'promo_not_lower_than_normal', 'Harga promo harus lebih rendah dari harga normal.', 'Perbaiki harga promo.');
            }

            if ($size === 'vegetable_tgg' && $rawPromo > 0) {
                self::add($problems, $solutions, 'promo_forbidden', 'Vegetable Tanggung tidak menerima harga promo.', 'Kosongkan harga promo.');
            }
            if (in_array($size, ['fresh', 'pricetag'], true) && ($rawPromo > 0 || $rawDiscount > 0)) {
                self::add($problems, $solutions, 'promotion_forbidden', 'Variasi ini tidak menerima program promo.', 'Kosongkan harga promo dan diskon.');
            }
            if ($allvar && $allocation > 0) {
                self::add($problems, $solutions, 'allvar_allocation_conflict', 'All Varian tidak dapat digunakan bersama alokasi.', 'Nonaktifkan All Varian atau kosongkan alokasi.');
            }

            if ($size === 'segitiga' && $rawDiscount <= 0 && $rawPromo <= 0 && $normal > 0) {
                $effectivePromo = null;
            } elseif ($rawPromo <= 0 && $rawDiscount > 0 && in_array($size, ['kcl', 'tgg', 'a5', 'segitiga'], true)
                && $mode !== 'show' && $rawDiscount < 10 && $normal > 0) {
                $effectivePromo = (int) round($normal * (1 - $rawDiscount / 100));
            }

            if ($rawDiscount > 0 && $mode !== 'show' && in_array($size, ['kcl', 'tgg', 'a5', 'segitiga'], true)
                && $effectivePromo !== null && $effectivePromo >= $normal) {
                self::add($problems, $solutions, 'invalid_effective_promo', 'Harga promo hasil perhitungan tidak valid.', 'Periksa harga normal dan persentase diskon.');
            }

            if (trim((string) ($product['variant'] ?? '')) === '') {
                $warningSizes = ['kcl', 'mpdf', 'a5', 'segitiga', 'segitiga_kecil'];
                if (in_array($size, $warningSizes, true)) {
                    $warnings[] = ['id' => $id, 'name' => (string) $product['name'], 'template' => $size, 'code' => 'empty_variant', 'message' => 'Varian kosong.', 'values' => ['variant' => $product['variant'] ?? null]];
                }
            }
            $endPeriod = $product['end_period'] ?? null;
            if ($endPeriod !== null && self::dateValue((string) $endPeriod) && (string) $endPeriod < $today
                && $endRequired) {
                $warnings[] = ['id' => $id, 'name' => (string) $product['name'], 'template' => $size, 'code' => 'expired_end_period', 'message' => 'Akhir periode telah berlalu.', 'values' => ['end_period' => $endPeriod]];
            }

            $effective[$id] = $product + [
                'raw_promo_price' => $rawPromo,
                'raw_discount_percent' => $rawDiscount,
                'promo_price' => $effectivePromo,
                'classification' => $allocation > 0 ? 'allocation' : 'regular',
            ];
            if ($problems !== []) {
                $errors[] = self::productError($product, $size, $problems, $solutions, $effectivePromo);
            }
        }

        $invalid = count($errors);
        return [
            'valid' => $invalid === 0,
            'code' => $invalid === 0 ? null : 'invalid_print_business_rules',
            'message' => $invalid === 0 ? null : 'Periksa data produk sebelum mencetak.',
            'products' => $errors,
            'warnings' => $warnings,
            'summary' => ['selected' => count($products), 'valid' => count($products) - $invalid, 'invalid' => $invalid],
            'effective_products' => $effective,
        ];
    }

    private static function number(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private static function dateValue(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private static function add(array &$problems, array &$solutions, string $code, string $problem, string $solution): void
    {
        $problems[] = ['code' => $code, 'message' => $problem];
        $solutions[] = $solution;
    }

    private static function productError(array $product, string $size, array $problems, array $solutions, ?int $effectivePromo = null): array
    {
        foreach ($problems as &$problem) {
            $values = self::problemValues($product, (string) ($problem['code'] ?? ''), $effectivePromo);
            if ($values !== []) $problem['values'] = $values;
        }
        unset($problem);
        return ['id' => (int) $product['id'], 'name' => (string) $product['name'], 'plu' => (string) ($product['sku_plu'] ?? ''), 'template' => $size, 'problems' => $problems, 'solutions' => $solutions];
    }

    /** @return array<string,mixed> */
    private static function problemValues(array $product, string $code, ?int $effectivePromo): array
    {
        $has = static fn (string $key): bool => array_key_exists($key, $product);
        return match ($code) {
            'invalid_normal_price' => $has('normal_price') ? ['normal_price' => $product['normal_price']] : [],
            'promo_not_lower_than_normal' => ($has('normal_price') || $has('promo_price')) ? [
                ...($has('normal_price') ? ['normal_price' => $product['normal_price']] : []),
                ...($has('promo_price') ? ['promo_price' => $product['promo_price']] : []),
            ] : [],
            'invalid_print_discount' => $has('discount_percent') ? ['discount_percent' => $product['discount_percent']] : [],
            'conflicting_print_promotion' => ($has('promo_price') || $has('discount_percent')) ? [
                ...($has('promo_price') ? ['promo_price' => $product['promo_price']] : []),
                ...($has('discount_percent') ? ['discount_percent' => $product['discount_percent']] : []),
            ] : [],
            'missing_end_period', 'invalid_end_period' => $has('end_period') ? ['end_period' => $product['end_period']] : [],
            'invalid_start_period' => $has('start_period') ? ['start_period' => $product['start_period']] : [],
            'period_order_invalid' => ($has('start_period') || $has('end_period')) ? [
                ...($has('start_period') ? ['start_period' => $product['start_period']] : []),
                ...($has('end_period') ? ['end_period' => $product['end_period']] : []),
            ] : [],
            'negative_print_value' => array_filter([
                ...($has('normal_price') ? ['normal_price' => $product['normal_price']] : []),
                ...($has('promo_price') ? ['promo_price' => $product['promo_price']] : []),
                ...($has('allocation_pcs') ? ['allocation_pcs' => $product['allocation_pcs']] : []),
            ], static fn (mixed $value): bool => is_numeric($value) && (float) $value < 0),
            'allvar_allocation_conflict' => $has('allocation_pcs') ? ['allocation_pcs' => $product['allocation_pcs'], 'allvar' => true] : ['allvar' => true],
            'invalid_effective_promo' => [
                ...($has('normal_price') ? ['normal_price' => $product['normal_price']] : []),
                ...($has('discount_percent') ? ['discount_percent' => $product['discount_percent']] : []),
                'effective_promo_price' => $effectivePromo,
            ],
            'missing_product_name' => $has('name') ? ['name' => $product['name']] : [],
            default => [],
        };
    }

    private static function conflict(array $product, float $promo, float $discount, array $effective): array
    {
        return ['valid' => false, 'code' => 'conflicting_print_promotion', 'message' => 'Harga promo dan persentase diskon aktif bersamaan.', 'products' => [['id' => (int) $product['id'], 'name' => (string) $product['name'], 'plu' => (string) ($product['sku_plu'] ?? ''), 'promo_price' => $promo, 'discount_percent' => $discount]], 'warnings' => [], 'summary' => ['selected' => 1, 'valid' => 0, 'invalid' => 1], 'effective_products' => $effective];
    }
}
