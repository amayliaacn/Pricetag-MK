<?php

declare(strict_types=1);

namespace App\Libraries;

final class PrintRequestValidator
{
    private const PDF_SIZES = ['kcl', 'tgg'];
    private const MPDF_SIZES = ['mpdf', 'pricetag', 'a5', 'fresh', 'curah', 'segitiga', 'segitiga_kecil', 'vegetable_tgg'];

    /**
     * @return array{valid: bool, status: int, code: string|null, message: string|null, details: array, data: array}
     */
    public static function parse(string $body, ?string $contentType, string $endpoint): array
    {
        $empty = [
            'valid' => false,
            'status' => 400,
            'code' => 'invalid_print_payload',
            'message' => 'Data pencetakan tidak valid.',
            'details' => [],
            'data' => [],
        ];

        if ($contentType === null || ! preg_match('/\Aapplication\/json(?:\s*;|\s*$)/i', $contentType)) {
            return self::failure(415, 'unsupported_print_payload', 'Format data pencetakan tidak didukung. Silakan muat ulang halaman dan coba kembali.');
        }
        if (trim($body) === '') {
            return self::failure(400, 'invalid_print_payload', 'Body data pencetakan kosong atau tidak valid.');
        }

        try {
            $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::failure(400, 'invalid_print_payload', 'Data pencetakan bukan JSON yang valid.');
        }
        if (! is_array($payload) || array_is_list($payload)) {
            return self::failure(400, 'invalid_print_payload', 'Struktur data pencetakan harus berupa object JSON.');
        }

        $required = ['import_id', 'expected_product_count', 'products', 'vegetable_pairs'];
        foreach ($required as $field) {
            if (! array_key_exists($field, $payload)) {
                return self::failure(422, 'incomplete_print_payload', 'Data pencetakan tidak lengkap.', [$field]);
            }
        }

        if ($payload['import_id'] !== null && (! is_int($payload['import_id']) || $payload['import_id'] <= 0)) {
            return self::failure(422, 'invalid_print_field', 'Import ID tidak valid.', ['import_id']);
        }
        if (! is_array($payload['products']) || $payload['products'] === []) {
            return self::failure(422, 'empty_selection', 'Pilih minimal satu produk untuk dicetak.');
        }
        if (! is_int($payload['expected_product_count']) || $payload['expected_product_count'] <= 0) {
            return self::failure(422, 'invalid_print_field', 'Jumlah produk pencetakan tidak valid.', ['expected_product_count']);
        }
        if ($payload['expected_product_count'] !== count($payload['products'])) {
            return self::failure(422, 'incomplete_print_payload', 'Jumlah produk pencetakan tidak sesuai.');
        }
        if (! is_array($payload['vegetable_pairs']) || ! array_is_list($payload['vegetable_pairs'])) {
            return self::failure(422, 'invalid_print_field', 'Format pasangan Vegetable Tanggung tidak valid.', ['vegetable_pairs']);
        }

        $allowedSizes = $endpoint === 'print-pdf' ? self::PDF_SIZES : self::MPDF_SIZES;
        $ids = [];
        $normalized = [
            'tag_ids' => [],
            'qty' => [],
            'size' => [],
            'discount_mode' => [],
            'allvar' => [],
            'vegetable_pairs' => [],
            'import_id' => $payload['import_id'],
            'warning_confirmation_token' => null,
        ];
        if (array_key_exists('warning_confirmation_token', $payload)) {
            if (! is_string($payload['warning_confirmation_token']) || strlen($payload['warning_confirmation_token']) > 4096) {
                return self::failure(422, 'invalid_print_field', 'Konfirmasi peringatan tidak valid.', ['warning_confirmation_token']);
            }
            $normalized['warning_confirmation_token'] = $payload['warning_confirmation_token'];
        }
        $sizes = [];

        foreach ($payload['products'] as $index => $product) {
            if (! is_array($product) || array_is_list($product)) {
                return self::failure(422, 'invalid_print_field', 'Format produk pencetakan tidak valid.', [$index]);
            }
            foreach (['id', 'size', 'qty', 'discount_mode', 'allvar'] as $field) {
                if (! array_key_exists($field, $product)) {
                    return self::failure(422, 'incomplete_print_payload', 'Data produk pencetakan tidak lengkap.', [$index . '.' . $field]);
                }
            }
            $id = $product['id'];
            if (! is_int($id) || $id < 1 || $id > 4294967295) {
                return self::failure(422, 'invalid_print_field', 'ID produk tidak valid.', [$index . '.id']);
            }
            if (isset($ids[$id])) {
                return self::failure(422, 'duplicate_print_product', 'Produk tidak boleh dipilih lebih dari satu kali.', [$id]);
            }
            if (! is_string($product['size']) || ! in_array($product['size'], array_merge(self::PDF_SIZES, self::MPDF_SIZES), true)
                || ! in_array($product['size'], $allowedSizes, true)) {
                return self::failure(422, 'invalid_template_selection', 'Ukuran template tidak sesuai dengan endpoint pencetakan.', [$index . '.size']);
            }
            if (! is_int($product['qty']) || $product['qty'] < 1) {
                return self::failure(422, 'invalid_print_field', 'Qty Cetak harus berupa bilangan bulat positif.', [$index . '.qty']);
            }
            if (! is_string($product['discount_mode']) || ! in_array($product['discount_mode'], ['auto', 'show'], true)) {
                return self::failure(422, 'invalid_print_field', 'Mode diskon tidak valid.', [$index . '.discount_mode']);
            }
            if (! is_bool($product['allvar'])) {
                return self::failure(422, 'invalid_print_field', 'All Varian harus berupa boolean.', [$index . '.allvar']);
            }
            if ($product['allvar'] && $product['size'] !== 'tgg') {
                return self::failure(422, 'invalid_allvar_selection', 'All Varian hanya tersedia untuk template Tanggung.', [$id]);
            }

            $ids[$id] = true;
            $sizes[$product['size']] = true;
            $normalized['tag_ids'][] = $id;
            $normalized['qty'][(string) $id] = $product['qty'];
            $normalized['size'][(string) $id] = $product['size'];
            $normalized['discount_mode'][(string) $id] = $product['discount_mode'];
            $normalized['allvar'][(string) $id] = $product['allvar'];
        }

        if (count($sizes) > 1) {
            return self::failure(422, 'invalid_template_selection', 'Tidak dapat mencetak beberapa ukuran template sekaligus.');
        }

        $paired = [];
        foreach ($payload['vegetable_pairs'] as $index => $pair) {
            if (! is_array($pair) || array_is_list($pair)) {
                return self::failure(422, 'invalid_vegetable_pair', 'Pasangan Vegetable Tanggung tidak lengkap.', [$index]);
            }
            foreach (['top_id', 'bottom_id', 'qty'] as $field) {
                if (! array_key_exists($field, $pair)) {
                    return self::failure(422, 'invalid_vegetable_pair', 'Pasangan Vegetable Tanggung tidak lengkap.', [$index . '.' . $field]);
                }
            }
            if (! is_int($pair['top_id']) || ! is_int($pair['bottom_id']) || ! is_int($pair['qty']) || $pair['qty'] < 1
                || $pair['top_id'] < 1 || $pair['bottom_id'] < 1 || $pair['top_id'] === $pair['bottom_id']) {
                return self::failure(422, 'invalid_vegetable_pair', 'ID dan qty pasangan Vegetable Tanggung tidak valid.', [$index]);
            }
            if (! isset($ids[$pair['top_id']], $ids[$pair['bottom_id']])
                || ($normalized['size'][(string) $pair['top_id']] ?? null) !== 'vegetable_tgg'
                || ($normalized['size'][(string) $pair['bottom_id']] ?? null) !== 'vegetable_tgg') {
                return self::failure(422, 'invalid_vegetable_pair', 'Produk pasangan harus dipilih dan menggunakan template Vegetable Tanggung.', [$index]);
            }
            if (isset($paired[$pair['top_id']], $paired[$pair['bottom_id']])) {
                return self::failure(422, 'invalid_vegetable_pair', 'Produk tidak boleh digunakan pada lebih dari satu pasangan.', [$index]);
            }
            $paired[$pair['top_id']] = true;
            $paired[$pair['bottom_id']] = true;
            $normalized['vegetable_pairs'][] = [
                'top_id' => $pair['top_id'],
                'bottom_id' => $pair['bottom_id'],
                'qty' => $pair['qty'],
            ];
        }

        return [
            'valid' => true,
            'status' => 200,
            'code' => null,
            'message' => null,
            'details' => [],
            'data' => $normalized,
        ];
    }

    private static function failure(int $status, string $code, string $message, array $details = []): array
    {
        return ['valid' => false, 'status' => $status, 'code' => $code, 'message' => $message, 'details' => $details, 'data' => []];
    }
}
