<?php

namespace Tests\Unit\Views;

use PHPUnit\Framework\TestCase;

final class PrintNoticeTemplateLabelTest extends TestCase
{
    public function testTanggungAndKecilHaveExplicitLabels(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Views/pricetag/index.php');

        self::assertStringContainsString("kcl:'Kecil'", $source);
        self::assertStringContainsString("tgg:'Tanggung'", $source);
    }
}
