<?php

namespace App\Controllers;

use App\Libraries\DiscountValidator;
use App\Libraries\PrintRequestValidator;
use App\Libraries\PrintBusinessValidator;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Parse the active print JSON contract and return a consistent error response.
     */
    protected function parsePrintPayload(string $endpoint): ?array
    {
        $result = PrintRequestValidator::parse(
            (string) $this->request->getBody(),
            $this->request->getHeaderLine('Content-Type') ?: null,
            $endpoint,
        );

        if (! $result['valid']) {
            $this->response
                ->setStatusCode($result['status'])
                ->setJSON([
                    'success' => false,
                    'code' => $result['code'],
                    'message' => $result['message'],
                    'details' => $result['details'],
                ]);
            return null;
        }

        return $result['data'];
    }

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }
    protected function rejectInvalidPrintDiscounts(array $products): ?ResponseInterface
    {
        $errors = [];
        foreach ($products as $product) {
            $discount = $product['discount_percent'] ?? null;
            $result = DiscountValidator::forPrinting($discount);
            if (!$result['valid']) {
                $errors[] = [
                    'id' => (int) $product['id'],
                    'plu' => (string) $product['sku_plu'],
                    'name' => (string) $product['name'],
                    'discount_percent' => $discount,
                    'reason' => $result['message'],
                ];
            }
        }
        if ($errors === []) {
            $conflicts = [];
            foreach ($products as $product) {
                $promoPrice = $product['promo_price'] ?? null;
                $discount = $product['discount_percent'] ?? null;
                if ((float) $promoPrice <= 0 || (float) $discount <= 0) {
                    continue;
                }

                $conflicts[] = [
                    'id' => (int) $product['id'],
                    'plu' => (string) $product['sku_plu'],
                    'name' => (string) $product['name'],
                    'promo_price' => $promoPrice,
                    'discount_percent' => $discount,
                ];
            }
            if ($conflicts === []) {
                return null;
            }

            $message = 'Pencetakan dibatalkan karena terdapat produk yang memiliki harga promo dan persentase diskon secara bersamaan.';
            $guidance = 'Silakan perbaiki data produk melalui Edit dan pilih salah satu jenis promo.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'code' => 'conflicting_print_promotion',
                    'message' => $message,
                    'products' => $conflicts,
                    'guidance' => $guidance,
                ]);
            }

            $details = array_map(static fn (array $conflict): string => sprintf(
                'ID: %d | PLU: %s | Produk: %s | Harga Promo: %s | Diskon: %s%%',
                $conflict['id'],
                $conflict['plu'],
                $conflict['name'],
                (string) $conflict['promo_price'],
                (string) $conflict['discount_percent']
            ), $conflicts);
            return redirect()->back()->with('error', implode("\n", [$message, ...$details, $guidance]));
        }

        $message = 'Gagal mencetak. Terdapat produk dengan diskon tidak valid.';
        $guidance = 'Silakan perbaiki diskon produk sebelum mencetak kembali. Diskon harus berupa bilangan bulat antara 1% dan 99%.';
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'code' => 'invalid_print_discount',
                'message' => $message,
                'products' => $errors,
                'guidance' => $guidance,
            ]);
        }

        $details = array_map(static fn (array $error): string => sprintf(
            'ID: %d | PLU: %s | Produk: %s | Diskon: %s | %s',
            $error['id'],
            $error['plu'],
            $error['name'],
            (string) $error['discount_percent'],
            $error['reason']
        ), $errors);
        return redirect()->back()->with('error', implode("\n", [$message, ...$details, $guidance]));
    }

    /**
     * Product-aware gate. Must be called only after lookup and scope filtering.
     * @return array{products:array,warnings:array,summary:array,effective_products:array}|ResponseInterface
     */
    protected function validatePrintBusiness(array $products, array $sizeMap, array $discountMode, array $allvarMap, string $endpoint, ?string $confirmationToken = null): array|ResponseInterface
    {
        $selections = [];
        foreach ($products as $id => $_product) {
            $selections[(string) $id] = [
                'size' => (string) ($sizeMap[$id] ?? ''),
                'discount_mode' => (string) ($discountMode[$id] ?? 'auto'),
                'allvar' => ($allvarMap[$id] ?? false) === true,
            ];
        }
        $result = PrintBusinessValidator::validate(array_values($products), $selections);
        if (! $result['valid']) {
            $status = $result['code'] === 'conflicting_print_promotion' ? 422 : 422;
            return $this->response->setStatusCode($status)->setJSON([
                'success' => false,
                'code' => $result['code'],
                'message' => $result['message'],
                'products' => $result['products'],
                'warnings' => $result['warnings'],
                'summary' => $result['summary'],
            ]);
        }
        if ($result['warnings'] !== []) {
            try {
                $confirmed = $this->validWarningConfirmation($confirmationToken, $endpoint, $products, $selections, $result['warnings']);
                if ($confirmed) {
                    return $result;
                }
                $confirmation = $this->warningConfirmation($endpoint, $products, $selections, $result['warnings']);
            } catch (\RuntimeException $exception) {
                log_message('error', 'Print warning signing configuration unavailable: {message}', ['message' => $exception->getMessage()]);
                return $this->response->setStatusCode(503)->setJSON([
                    'success' => false,
                    'code' => 'print_warning_configuration_unavailable',
                    'message' => 'Pencetakan tidak dapat dilanjutkan karena konfigurasi sistem belum tersedia. Silakan hubungi administrator.',
                ]);
            }
            return $this->response->setStatusCode(409)->setJSON([
                'success' => false,
                'code' => 'print_warning_confirmation_required',
                'message' => 'Beberapa peringatan perlu dikonfirmasi sebelum mencetak.',
                'warnings' => $result['warnings'],
                'warning_confirmation' => $confirmation,
            ]);
        }
        return $result;
    }

    private function warningSecret(): string
    {
        $secret = trim((string) env('PRINT_WARNING_SIGNING_KEY'));
        if ($secret === '' || ! preg_match('/\A[0-9a-f]{64,}\z/i', $secret)) {
            throw new \RuntimeException('Konfigurasi signing warning tidak tersedia.');
        }
        return $secret;
    }

    private function warningPayload(string $endpoint, array $products, array $selections, array $warnings, int $expires): array
    {
        return [
            'user_id' => (int) session()->get('id'),
            'scope' => session()->get('outlet_id'),
            'endpoint' => $endpoint,
            'batch_fingerprint' => $this->warningBatchFingerprint($products, $selections, $warnings),
            'expires_at' => $expires,
        ];
    }

    private function warningBatchFingerprint(array $products, array $selections, array $warnings): string
    {
        $bound = [];
        foreach ($products as $id => $product) {
            $bound[(string) (int) $id] = [
                'data' => $product,
                'selection' => $selections[(string) $id] ?? [],
            ];
        }
        ksort($bound, SORT_NUMERIC);
        return hash('sha256', json_encode([
            'products' => $bound,
            'warnings' => $warnings,
        ], JSON_THROW_ON_ERROR));
    }

    private function warningConfirmation(string $endpoint, array $products, array $selections, array $warnings): array
    {
        $expires = time() + 600;
        $payload = $this->warningPayload($endpoint, $products, $selections, $warnings, $expires);
        $encoded = rtrim(strtr(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encoded, $this->warningSecret());
        return ['token' => $encoded . '.' . $signature, 'expires_at' => gmdate('c', $expires), 'fingerprint' => hash('sha256', $encoded)];
    }

    private function validWarningConfirmation(?string $token, string $endpoint, array $products, array $selections, array $warnings): bool
    {
        if ($token === null || ! str_contains($token, '.')) return false;
        [$encoded, $signature] = explode('.', $token, 2);
        if (! hash_equals(hash_hmac('sha256', $encoded, $this->warningSecret()), $signature)) return false;
        $payload = json_decode((string) base64_decode(strtr($encoded, '-_', '+/')), true);
        if (! is_array($payload) || (int) ($payload['expires_at'] ?? 0) < time()) return false;
        $expected = $this->warningPayload($endpoint, $products, $selections, $warnings, (int) $payload['expires_at']);
        return hash_equals(hash('sha256', json_encode($expected, JSON_THROW_ON_ERROR)), hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR)));
    }
}
