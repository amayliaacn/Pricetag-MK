<?php

namespace Tests\Unit\Controllers;

use App\Controllers\PrintMpdf;
use App\Controllers\PrintPdf;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\IncomingRequest;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class PrintDiscountRejectionTest extends TestCase
{
    /**
     * @dataProvider controllerProvider
     */
    public function testInvalidDiscountIsRejectedBeforePdfPublication(string $controllerClass): void
    {
        $response = $this->invokeDiscountGate($controllerClass, [[
            'id' => 757,
            'sku_plu' => 'fixture-invalid-discount',
            'name' => 'Fixture invalid discount',
            'promo_price' => null,
            'discount_percent' => 100,
        ]]);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('invalid_print_discount', json_decode($response->getBody(), true)['code']);
    }

    /**
     * @dataProvider controllerProvider
     */
    public function testPromotionAndDiscountConflictIsRejectedBeforePdfPublication(string $controllerClass): void
    {
        $response = $this->invokeDiscountGate($controllerClass, [[
            'id' => 758,
            'sku_plu' => 'fixture-conflict',
            'name' => 'Fixture promotion conflict',
            'promo_price' => 4500,
            'discount_percent' => 10,
        ]]);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('conflicting_print_promotion', json_decode($response->getBody(), true)['code']);
    }

    public static function controllerProvider(): array
    {
        return [[PrintPdf::class], [PrintMpdf::class]];
    }

    private function invokeDiscountGate(string $controllerClass, array $products): Response
    {
        $controller = new $controllerClass();
        $request = $this->createMock(IncomingRequest::class);
        $request->method('isAJAX')->willReturn(true);
        $response = new Response(config('App'));

        $requestProperty = new ReflectionProperty($controller, 'request');
        $requestProperty->setAccessible(true);
        $requestProperty->setValue($controller, $request);

        $responseProperty = new ReflectionProperty($controller, 'response');
        $responseProperty->setAccessible(true);
        $responseProperty->setValue($controller, $response);

        $method = new \ReflectionMethod($controller, 'rejectInvalidPrintDiscounts');
        $method->setAccessible(true);

        $result = $method->invoke($controller, $products);
        self::assertInstanceOf(Response::class, $result);

        return $result;
    }
}
