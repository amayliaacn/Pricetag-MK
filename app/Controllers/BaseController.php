<?php

namespace App\Controllers;

use App\Libraries\DiscountValidator;
use App\Libraries\PrintRequestValidator;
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
}
