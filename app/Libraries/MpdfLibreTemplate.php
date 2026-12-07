<?php

namespace App\Libraries;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use RuntimeException;

/**
 * Renderer mPDF untuk template yang sebelumnya dibuat melalui LibreOffice.
 *
 * Jalur ini sengaja dipisahkan dari DocxLabelMerger agar migrasi dapat dilakukan
 * bertahap. Jalur Libre tidak diubah dan tetap menjadi default.
 *
 * Template yang punya 'builder' menghitung teks "Fit to Shape" (SVG) di class ini
 * lalu mengirim hasilnya ke view; 'pagePerTag' => true = tiap tag di halaman sendiri.
 */
class MpdfLibreTemplate
{
    private const TEMPLATES = [
        'turun-harga-kcl'          => ['view' => 'turun-hrg-kcl-mpdf', 'size' => [210, 297], 'builder' => 'buildKcl', 'pagePerTag' => true],
        'turun-harga-kcl-allocation' => ['view' => 'turun-hrg-kcl-mpdf', 'size' => [210, 297], 'builder' => 'buildKclAllocation', 'pagePerTag' => true],
        'turun-harga-tgg'          => ['view' => 'turun-hrg-tgg', 'size' => [210, 297], 'builder' => 'buildTgg', 'pagePerTag' => true],
        'turun-harga-tgg-allvar'   => ['view' => 'turun-hrg-tgg-allvar-mpdf', 'size' => [210, 297], 'builder' => 'buildTggAllvar', 'pagePerTag' => true],
        'turun-harga-tgg-allocation' => ['view' => 'turun-hrg-tgg-allocation-mpdf', 'size' => [210, 297], 'builder' => 'buildTggAllocation', 'pagePerTag' => true],
        'disc-reg-tgg'             => ['view' => 'discount-tgg-mpdf', 'size' => [210, 297], 'builder' => 'buildTggDiscount', 'pagePerTag' => true],
        'disc-reg-tgg-allvar'      => ['view' => 'discount-tgg-mpdf', 'size' => [210, 297], 'builder' => 'buildTggDiscountAllvar', 'pagePerTag' => true],
        'disc-reg-tgg-allocation'  => ['view' => 'discount-tgg-allocation-mpdf', 'size' => [210, 297], 'builder' => 'buildTggDiscountAllocation', 'pagePerTag' => true],
        'disc-reg-kcl'             => ['view' => 'discount-reg-kcl-mpdf', 'size' => [210, 297], 'builder' => 'buildKclDiscount', 'pagePerTag' => true],
        'disc-reg-kcl-allocation'  => ['view' => 'discount-reg-kcl-allocation-mpdf', 'size' => [210, 297], 'builder' => 'buildKclDiscountAllocation', 'pagePerTag' => true],
    ];

    /* ---------- font untuk SVG (file di public/assets/fonts, sama dengan PopA4Pdf) ---------- */
    private const FONTS = [
        'arialblack'     => ['R' => 'ariblk.ttf'],
        'arialnarrow'    => ['R' => 'ARIALN.TTF', 'B' => 'ARIALNB.TTF', 'I' => 'ARIALNI.TTF', 'BI' => 'ARIALNBI.TTF'],
        'arialnarrowb'   => ['R' => 'ARIALNB.TTF'],
        'bookantiqua'    => ['R' => 'BKANT.TTF'],
        'bookantiquab'   => ['R' => 'ANTQUAB.TTF'],
        'calistomt'      => ['R' => 'CALIST.TTF'],
        'berlinsansfbkcl' => ['R' => 'BRLNSDB.TTF'],
        'centurygothic'  => ['R' => 'GOTHIC.TTF', 'B' => 'GOTHICB.TTF', 'I' => 'GOTHICI.TTF', 'BI' => 'GOTHICBI.TTF'],
        'berlinsansfbregular' => ['R' => 'BRLNSR.TTF'],
        'arialb'         => ['R' => 'arialbd.ttf'],     // Arial Bold
        'centurygothicb' => ['R' => 'GOTHICB.TTF'],     // Century Gothic Bold
        'gothici'        => ['R' => 'GOTHICI.TTF'],     // Century Gothic Italic
    ];

    /* ============================================================================
     * 'turun-harga-tgg' — kertas pre-printed (kuning + logo MURAH sudah tercetak), TANPA latar.
     * Halaman = A4 penuh seperti hasil Libre: hanya area kartu yang berisi, sisanya kosong.
     * Semua posisi/ukuran (cm) diukur dari hasil Libre, dari pojok kiri-atas HALAMAN A4.
     * ==========================================================================*/

    // Ubah X/Y (cm) untuk menggeser seluruh isi saat kalibrasi hasil cetak.
    private const TGG_BOX_X = 0.0;
    private const TGG_BOX_Y = 0.0;
    private const TGG_BOX_W = 21.00;
    private const TGG_BOX_H = 29.70;

    // teks        family            w      h      x      base   align     warna      outline           maxRatio
    // (base = garis dasar teks; w/h = lebar & tinggi huruf kapital)
    private const TGG_EL = [
        'pop'      => ['arialnarrow',    2.60, 0.32, 14.80, 1.13, 'left',   '#000000', null,              0],
        // Ukuran diperkecil, posisi tetap sama seperti hasil Libre.
        'nama'     => ['arialblack',    10.60, 0.61, 11.75, 3.33, 'center', '#00B0F0', '#000000 0.08pt', 0.9],
        'plu'      => ['arialnarrow',    2.57, 0.28, 14.64, 3.92, 'left',   '#000000', null,              1.1],
        'rp_lama'  => ['calistomt',      0.60, 0.40,  4.14, 4.10, 'left',   '#FF0000', null,              0],
        'lama'     => ['bookantiqua',    3.58, 1.05,  5.11, 4.71, 'left',   '#000000', '#000000 0.3pt',   1.3],
        'rp_baru'  => ['calistomt',      0.60, 0.40,  8.73, 4.99, 'left',   '#FF0000', null,              0],
        'alokasi'  => ['arialb',         3.54, 0.32,  3.98, 6.76, 'left',   '#FF0000', null,              0],
        'periode1' => ['centurygothicb', 1.97, 0.40,  4.02, 5.71, 'left',   '#000000', null,              0],
    ];
    // Baris kedua "Akhir Periode": rata kiri di x, skala dibuat SAMA dengan baris pertama
    private const TGG_PERIODE2 = ['x' => 4.02, 'h' => 0.40, 'base' => 6.24];

    // Ribuan & ratusan (lebar dibatasi supaya huruf tidak melar)
    private const TGG_BIG   = ['x' => 9.29,  'w' => 4.67, 'h' => 3.15, 'base' => 7.08, 'max' => 1.60];
    private const TGG_BIG_2 = ['h' => 3.20, 'base' => 6.98];
    private const TGG_SMALL = ['x' => 14.24, 'w' => 2.97, 'h' => 1.13, 'base' => 7.06, 'max' => 1.0];

    // Garis coret miring: x1,y1 = ujung KIRI-BAWAH; ujung kanan = akhir harga normal + over
    private const TGG_STRIKE = ['x1' => 4.14, 'y1' => 4.67, 'over' => 0.60, 'slope' => 0.212, 'thick' => 0.07];

    private const TGG_ALLOC_EL = [
        'pop' => ['arialnarrow', 2.10, 0.25, 13.70, 1.13, 'left', '#000000', null, 0],
        'nama' => ['arialblack', 10.60, 0.61, 11.75, 3.13, 'center', '#00B0F0', '#000000 0.08pt', 0.9],
        'plu' => ['arialnarrow', 2.57, 0.28, 14.64, 3.82, 'left', '#000000', null, 1.1],
        'rp_lama' => ['calistomt', 0.60, 0.40, 4.14, 3.98, 'left', '#FF0000', null, 0],
        'lama' => ['bookantiqua', 3.58, 1.05, 5.11, 4.59, 'left', '#000000', '#000000 0.3pt', 1.3],
        'rp_baru' => ['calistomt', 0.60, 0.40, 8.73, 5.09, 'left', '#FF0000', null, 0],
        'alokasi' => ['centurygothicb', 3.30, 0.35, 4.00, 6.77, 'left', '#FF0000', null, 0],
        'periode1' => ['centurygothicb', 2.05, 0.38, 14.70, 4.65, 'left', '#FF0000', null, 0],
        'periode2' => ['centurygothicb', 2.05, 0.38, 14.70, 5.08, 'left', '#FF0000', null, 0],
        'big' => ['bookantiqua', 4.67, 3.15, 9.29, 6.83, 'left', '#FF0000', '#FF0000 0.25pt', 1.60],
        'small' => ['bookantiqua', 2.97, 1.13, 14.24, 6.81, 'left', '#FF0000', '#FF0000 0.45pt', 1.0],
    ];
    private const TGG_ALLOC_NOTE = ['x' => 4.00, 'base' => 5.32, 'h' => 0.30];

    private const TGG_DISC_EL = [
        'pop' => ['arialnarrow', 2.10, 0.25, 14.55, 1.45, 'left', '#000000', null, 0],
        'nama' => ['arialblack', 11.50, 0.61, 11.60, 3.40, 'center', '#00B0F0', '#000000 0.08pt', 0],
        'plu' => ['arialnarrow', 2.57, 0.28, 14.64, 4.05, 'left', '#000000', null, 1.1],
        'diskon' => ['bookantiquab', 2.25, 0.55, 3.70, 4.40, 'left', '#FF0000', null, 1.1],
        'program' => ['bookantiqua', 6.40, 3.30, 9.70, 6.90, 'center', '#FF0000', '#FF0000 0.15', 1.8],
        'percent' => ['calistomt', 0.72, 0.90, 12.60, 5.00, 'left', '#FF0000', null, 0],
        'rp_lama' => ['calistomt', 0.414, 0.261, 14.205, 4.95, 'left', '#FF0000', null, 0],
        'lama' => ['bookantiqua', 1.89, 0.486, 15.005, 5.03, 'left', '#000000', null, 1.3],
        'label_lama' => ['arialnarrow', 1.9845, 0.189, 15.20, 5.44, 'center', '#000000', null, 1.1],
        'rp_baru' => ['calistomt', 0.58, 0.38, 14.35, 5.99, 'left', '#FF0000', null, 0],
        'baru' => ['berlinsansfbregular', 3.35, 0.82, 15.10, 6.49, 'left', '#FF0000', null, 1.3],
        'label_baru' => ['arialnarrow', 3.30, 0.24, 15.15, 6.89, 'center', '#000000', null, 1.1],
        'periode1' => ['arialnarrowb', 2.35, 0.23, 3.90, 6.50, 'left', '#000000', null, 1.1],
        'periode2' => ['arialnarrowb', 2.35, 0.23, 3.90, 6.77, 'left', '#000000', null, 1.1],
    ];
    private const TGG_DISC_STRIKE = ['x1' => 14.85, 'y1' => 5.40, 'over' => 0.32, 'slope' => 0.26, 'thick' => 0.06];

    /* ========================================================================== */

    private ?Mpdf $pdf = null;

    public function render(array $groups): string
    {
        if ($groups === []) {
            throw new RuntimeException('Tidak ada item untuk renderer mPDF Libre.');
        }

        $first = array_key_first($groups);
        $config = self::TEMPLATES[$first] ?? null;
        if ($config === null) {
            throw new RuntimeException("Template mPDF belum tersedia: {$first}");
        }

        [$width, $height] = $config['size'];

        $d  = (new ConfigVariables())->getDefaults();
        $fd = (new FontVariables())->getDefaults();

        $pdf = new Mpdf([
            'format' => [$width, $height],
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'tempDir' => WRITEPATH . 'mpdf',
            'fontDir' => array_merge($d['fontDir'], [FCPATH . 'assets/fonts'], is_dir('C:\\Windows\\Fonts') ? ['C:\\Windows\\Fonts'] : []),
            'fontdata' => $fd['fontdata'] + self::FONTS,
        ]);
        $this->pdf = $pdf;

        $firstPage = true;
        if (count($groups) > 1) {
            $orderedItems = [];
            foreach ($groups as $templateKey => $items) {
                $config = self::TEMPLATES[$templateKey] ?? null;
                if ($config === null) {
                    throw new RuntimeException("Template mPDF belum tersedia: {$templateKey}");
                }
                foreach ($items as $item) {
                    $orderedItems[] = ['templateKey' => $templateKey, 'item' => $item];
                }
            }
            usort($orderedItems, static fn (array $a, array $b): int =>
                ((int) ($a['item']['order'] ?? PHP_INT_MAX)) <=> ((int) ($b['item']['order'] ?? PHP_INT_MAX))
            );

            foreach ($orderedItems as $entry) {
                $templateKey = $entry['templateKey'];
                $item = $entry['item'];
                $config = self::TEMPLATES[$templateKey];

                $row = $item['row'] ?? $item;
                $size = ['width' => $config['size'][0], 'height' => $config['size'][1]];
                for ($copy = 0; $copy < max(1, (int) ($item['qty'] ?? 1)); $copy++) {
                    if (! $firstPage) {
                        $pdf->AddPage('', '', '', '', '', 0, 0, 0, 0);
                    }
                    $firstPage = false;
                    $tag = $this->prepareTag($row);
                    $vars = compact('tag', 'size');
                    if (! empty($config['builder'])) {
                        $vars += $this->{$config['builder']}($tag);
                    }
                    $html = view('pricetag/templates/' . $config['view'], $vars);
                    try {
                        $pdf->WriteHTML($html);
                    } catch (\Throwable $e) {
                        $location = $e->getFile() . ':' . $e->getLine();
                        throw new RuntimeException(
                            'Gagal merender template ' . $templateKey . ' di ' . $location . ': ' . $e->getMessage(),
                            0,
                            $e
                        );
                    }
                }
            }

            return $pdf->Output('', 'S');
        }

        foreach ($groups as $templateKey => $items) {
            $config = self::TEMPLATES[$templateKey] ?? null;
            if ($config === null) {
                throw new RuntimeException("Template mPDF belum tersedia: {$templateKey}");
            }

            $tags = [];
            foreach ($items as $item) {
                $row = $item['row'] ?? $item;
                for ($i = 0; $i < max(1, (int) ($item['qty'] ?? 1)); $i++) {
                    $tags[] = $this->prepareTag($row);
                }
            }

            if (! $firstPage) {
                $pdf->AddPage('', '', '', '', '', 0, 0, 0, 0);
            }
            $firstPage = false;
            $size = ['width' => $config['size'][0], 'height' => $config['size'][1]];
            foreach ($tags as $i => $tag) {
                // Teks diposisikan absolut, jadi tiap tag harus di halaman sendiri.
                if (! empty($config['pagePerTag']) && $i > 0) {
                    $pdf->AddPage('', '', '', '', '', 0, 0, 0, 0);
                }

                $vars = compact('tag', 'size');
                if (! empty($config['builder'])) {
                    $vars += $this->{$config['builder']}($tag);
                }

                $html = view('pricetag/templates/' . $config['view'], $vars);
                try {
                    $pdf->WriteHTML($html);
                } catch (\Throwable $e) {
                    $location = $e->getFile() . ':' . $e->getLine();
                    throw new RuntimeException(
                        'Gagal merender template ' . $templateKey . ' di ' . $location . ': ' . $e->getMessage(),
                        0,
                        $e
                    );
                }
            }
        }

        return $pdf->Output('', 'S');
    }

    private function prepareTag(array $row): array
    {
        $promo = (int) round((float) ($row['promo_price'] ?? 0));
        $hasThousands = $promo >= 1000;

        return $row + [
            'display_name' => trim(($row['name'] ?? '') . ' ' . ($row['variant'] ?? '')),
            'periode_display' => (string) ($row['end_period'] ?? ''),
            // Untuk harga di bawah 1.000, digit ratusan pertama menjadi
            // harga besar dan dua digit sisanya menjadi harga kecil tanpa titik
            // (contoh 990 => 9 dan 90). Harga >= 1.000 tetap memakai titik
            // sebelum tiga digit terakhir (contoh 14.360 => 14 dan .360).
            'promo_thousands' => $hasThousands ? (string) intdiv($promo, 1000) : (string) intdiv($promo, 100),
            'promo_hundreds' => $hasThousands
                ? '.' . str_pad((string) ($promo % 1000), 3, '0', STR_PAD_LEFT)
                : str_pad((string) ($promo % 100), 2, '0', STR_PAD_LEFT),
            // Nominal utuh dipakai oleh renderer tanggung agar separator dan
            // jarak antar digit tidak bergantung pada dua kotak berposisi tetap.
            'promo_display' => number_format($promo, 0, ',', '.'),
            'harga_ribuan' => $hasThousands ? (string) intdiv($promo, 1000) : (string) intdiv($promo, 100),
            'harga_ratusan' => $hasThousands
                ? str_pad((string) ($promo % 1000), 3, '0', STR_PAD_LEFT)
                : str_pad((string) ($promo % 100), 2, '0', STR_PAD_LEFT),
            'alokasi' => (string) ($row['allocation_pcs'] ?? ''),
        ];
    }

    /* ====================== turun-harga-tgg ====================== */

    /** Hitung semua teks SVG + garis coret; hasilnya dikirim ke view turun-hrg-tgg.php */
    private function buildTgg(array $tag, bool $applyRegularPromoOffset = true): array
    {
        $text = [
            'pop'      => 'JUMLAH POP : 1',
            'nama'     => mb_strtoupper(trim((string) ($tag['display_name'] ?? ''))),
            'plu'      => '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )',
            'rp_lama'  => 'Rp',
            'lama'     => number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.'),
            'rp_baru'  => 'Rp',
            'alokasi'  => '" TANPA ALOKASI "',
            'periode1' => 'Akhir Periode :',
        ];

        $S = ['w' => self::TGG_BOX_W * 10, 'h' => self::TGG_BOX_H * 10, 'el' => []];
        foreach (self::TGG_EL as $key => $def) {
            [$fam, $w, $h, $x, $base, $align, $color, $outline, $maxRatio] = $def;
            $scalingLimit = $key === 'nama' ? 0.0 : (float) $maxRatio;
            $S['el'][$key] = $this->stretchEl($fam, $text[$key], $w, $h, $x, $base, $align, $scalingLimit) + [
                'color' => $color, 'outline' => $outline,
            ];
        }

        // Harga promo dipisah menjadi dua objek SVG seperti WordArt DOCX:
        // bagian ribuan dan ratusan memiliki kotak serta skala sendiri.
        $isSingleDigitBig = strlen((string) ($tag['promo_thousands'] ?? '')) === 1;
        $isTwoDigitBig = strlen((string) ($tag['promo_thousands'] ?? '')) === 2;
        $bigFamily = 'bookantiqua';
        $bigH = $isSingleDigitBig
            ? 3.27
            : ($isTwoDigitBig ? self::TGG_BIG_2['h'] : self::TGG_BIG['h']);
        $bigBase = $isSingleDigitBig
            ? 7.01
            : ($isTwoDigitBig ? self::TGG_BIG_2['base'] : self::TGG_BIG['base']);
        $bigMaxRatio = $isSingleDigitBig
            ? 2.10 * (self::TGG_BIG['h'] / 3.22) * (3.22 / $bigH)
            : ($isTwoDigitBig
                ? self::TGG_BIG['max'] * (self::TGG_BIG['h'] / $bigH)
                : self::TGG_BIG['max']);
        $S['el']['big'] = $this->stretchEl(
            $bigFamily,
            (string) ($tag['promo_thousands'] ?? ''),
            self::TGG_BIG['w'], $bigH, self::TGG_BIG['x'], $bigBase, 'left', $bigMaxRatio
        ) + ['color' => '#FF0000', 'outline' => '#FF0000 0.25pt'];
        $S['el']['small'] = $this->stretchEl(
            'bookantiqua',
            (string) ($tag['promo_hundreds'] ?? ''),
            self::TGG_SMALL['w'], self::TGG_SMALL['h'], self::TGG_SMALL['x'], self::TGG_SMALL['base'], 'left', self::TGG_SMALL['max']
        ) + ['color' => '#FF0000', 'outline' => '#FF0000 0.45pt'];

        // Kalibrasi hanya untuk Tanggung Reguler; All Varian melewati offset ini.
        if ($applyRegularPromoOffset) {
            foreach (['big', 'small'] as $key) {
                $S['el'][$key]['y'] = round($S['el'][$key]['y'] - 1.5, 2);
            }
        }

        // Baris kedua "Akhir Periode": skala sama dengan baris pertama, rata kiri
        $periode = $this->tanggalPendek((string) ($tag['periode_display'] ?? ''));
        if ($periode !== '') {
            $p2    = self::TGG_PERIODE2;
            $p1    = $S['el']['periode1'];
            $probe = $this->stretchEl('centurygothicb', $periode, 1, $p2['h'], 0, $p2['base'], 'left');
            if ($probe['w0'] > 0) {
                $wCm = $probe['w0'] * $p1['sx'] / 10;
                $S['el']['periode2'] = $this->stretchEl('centurygothicb', $periode, $wCm, $p2['h'], $p2['x'], $p2['base'], 'left')
                    + ['color' => '#000000', 'outline' => null];
            }
        }

        // Garis coret harga normal (ikut lebar angkanya)
        $lama = $S['el']['lama'];
        $x2   = ($lama['x'] + $lama['sx'] * $lama['w0']) / 10 + self::TGG_STRIKE['over'];
        $len  = $x2 - self::TGG_STRIKE['x1'];
        $rise = $len * self::TGG_STRIKE['slope'];
        $pad  = self::TGG_STRIKE['thick'];
        $L = ['strike' => [
            'left' => round(self::TGG_BOX_X + self::TGG_STRIKE['x1'], 3),
            'top'  => round(self::TGG_BOX_Y + self::TGG_STRIKE['y1'] - $rise - $pad, 3),
            'w'    => round($len, 3), 'h' => round($rise + 2 * $pad, 3),
            'y1'   => round($rise + $pad, 3), 'y2' => round($pad, 3), 'sw' => $pad,
        ]];

        $box = ['x' => self::TGG_BOX_X, 'y' => self::TGG_BOX_Y, 'w' => self::TGG_BOX_W, 'h' => self::TGG_BOX_H];

        return compact('S', 'L', 'box');
    }

    /** All Varian memakai geometri Tanggung Reguler dengan override terkalibrasi. */
    private function buildTggAllvar(array $tag): array
    {
        $layout = $this->buildTgg($tag, false);
        $layout['S']['el']['big']['y'] = round($layout['S']['el']['big']['y'] - 3.0, 2);
        $layout['S']['el']['big']['sy'] = round($layout['S']['el']['big']['sy'] * 0.96, 4);
        $layout['S']['el']['small']['y'] = $layout['S']['el']['big']['y'];
        $layout['S']['el']['plu']['text'] = 'All Variant';
        $layout['S']['el']['plu']['y'] = round($layout['S']['el']['plu']['y'] + 2.5, 2);
        $layout['S']['el']['plu']['sx'] = round($layout['S']['el']['plu']['sx'] * 1.15, 4);
        $layout['S']['el']['plu']['sy'] = round($layout['S']['el']['alokasi']['sy'] * 1.40, 4);
        $layout['S']['el']['plu']['letterSpacing'] = 0.35;
        return $layout;
    }

    /** Layout SVG khusus Tanggung Allocation. */
    private function buildTggAllocation(array $tag): array
    {
        $text = [
            'pop' => 'JUMLAH POP : 2',
            'nama' => mb_strtoupper(trim((string) ($tag['display_name'] ?? ''))),
            'plu' => '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )',
            'rp_lama' => 'Rp',
            'lama' => number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.'),
            'rp_baru' => 'Rp',
            'alokasi' => 'Alokasi : ' . (string) ($tag['alokasi'] ?? '') . ' Pcs',
            'periode1' => 'Akhir Periode :',
            'periode2' => $this->tanggalPendek((string) ($tag['periode_display'] ?? '')),
            'big' => (string) ($tag['promo_thousands'] ?? ''),
            'small' => (string) ($tag['promo_hundreds'] ?? ''),
        ];
        $S = ['w' => 210, 'h' => 297, 'el' => []];
        foreach (self::TGG_ALLOC_EL as $key => $def) {
            [$fam, $w, $h, $x, $base, $align, $color, $outline, $max] = $def;
            $scalingLimit = $key === 'nama' ? 0.0 : (float) $max;
            $S['el'][$key] = $this->stretchEl($fam, $text[$key], $w, $h, $x, $base, $align, $scalingLimit)
                + ['color' => $color, 'outline' => $outline];
        }
        foreach (['*Promo Berlaku', 'Selama Alokasi', 'Masih ada'] as $i => $line) {
            $S['el']['note' . $i] = $this->stretchEl('centurygothicb', $line, 2.55, 0.33, self::TGG_ALLOC_NOTE['x'], self::TGG_ALLOC_NOTE['base'] + $i * 0.38, 'left')
                + ['color' => '#00B0F0', 'outline' => null];
        }
        $isSingleDigitBig = strlen((string) ($tag['promo_thousands'] ?? '')) === 1;
        $isTwoDigitBig = strlen((string) ($tag['promo_thousands'] ?? '')) === 2;
        $bigH = $isSingleDigitBig ? 3.27 : ($isTwoDigitBig ? self::TGG_BIG_2['h'] : self::TGG_BIG['h']);
        $bigBase = ($isSingleDigitBig ? 7.01 : ($isTwoDigitBig ? self::TGG_BIG_2['base'] : self::TGG_BIG['base'])) - 0.45;
        $bigMax = $isSingleDigitBig
            ? 2.10 * (self::TGG_BIG['h'] / 3.22) * (3.22 / $bigH)
            : ($isTwoDigitBig ? self::TGG_BIG['max'] * (self::TGG_BIG['h'] / $bigH) : self::TGG_BIG['max']);
        $S['el']['big'] = $this->stretchEl('bookantiqua', (string) ($tag['promo_thousands'] ?? ''), self::TGG_BIG['w'], $bigH, self::TGG_BIG['x'], $bigBase, 'left', $bigMax)
            + ['color' => '#FF0000', 'outline' => '#FF0000 0.25pt'];
        $S['el']['small'] = $this->stretchEl('bookantiqua', (string) ($tag['promo_hundreds'] ?? ''), self::TGG_SMALL['w'], self::TGG_SMALL['h'], self::TGG_SMALL['x'], self::TGG_SMALL['base'] - 0.45, 'left', self::TGG_SMALL['max'])
            + ['color' => '#FF0000', 'outline' => '#FF0000 0.45pt'];
        $groupAOffset = 0.20;
        $groupBOffset = 0.40;
        foreach (['nama', 'plu', 'rp_lama', 'lama', 'periode1', 'periode2', 'alokasi', 'note0', 'note1', 'note2'] as $key) {
            if (isset($S['el'][$key])) $S['el'][$key]['y'] = round($S['el'][$key]['y'] + ($groupAOffset * 10), 2);
        }
        foreach (['rp_baru', 'big', 'small'] as $key) {
            if (isset($S['el'][$key])) $S['el'][$key]['y'] = round($S['el'][$key]['y'] + ($groupBOffset * 10), 2);
        }
        $lama = $S['el']['lama'];
        $x2 = ($lama['x'] + $lama['sx'] * $lama['w0']) / 10 + self::TGG_STRIKE['over'];
        $left = self::TGG_STRIKE['x1'];
        $width = max(2.0, $x2 - $left);
        $rise = $width * self::TGG_STRIKE['slope'];
        $pad = self::TGG_STRIKE['thick'];
        $strikeY = self::TGG_STRIKE['y1'] - 0.12;
        $box = ['x' => 0.0, 'y' => 0.0, 'w' => 21.00, 'h' => 29.70];
        $L = ['strike' => ['left' => $left, 'top' => $strikeY - $rise - $pad, 'w' => $width, 'h' => $rise + 2 * $pad, 'y1' => $rise + $pad, 'y2' => $pad, 'sw' => $pad]];
        $L['strike']['top'] = round($L['strike']['top'] + $groupAOffset, 3);
        return compact('S', 'L', 'box');
    }

    private function buildKcl(array $tag): array
    {
        $S = ['w' => 210, 'h' => 297, 'el' => []];
        $periodInput = trim((string) ($tag['end_period'] ?? ''));
        $periodTs = strtotime($periodInput);
        $periodDisplay = $periodTs
            ? date('d', $periodTs) . ' ' . ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'][(int) date('n', $periodTs) - 1] . ' ' . date('y', $periodTs)
            : mb_strtoupper($periodInput);

        $text = [
            'pop'      => 'JUMLAH POP : 1',
            'nama'     => mb_strtoupper(trim((string) ($tag['name'] ?? ''))),
            'variant'  => mb_strtoupper(trim((string) ($tag['variant'] ?? '')), 'UTF-8'),
            'plu'      => '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )',
            'normal'   => number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.'),
            'promo'    => number_format((float) ($tag['promo_price'] ?? 0), 0, ',', '.'),
            'rp'       => 'Rp',
            'periode'  => 'Akhir Periode :',
            'tanggal'  => $periodDisplay,
            'note'     => '" TANPA ALOKASI "',
        ];

        // Posisi dalam cm dari kiri-atas halaman A4. Ukuran kotak berasal dari
        // shape DOCX; stretchEl menghitung font metrics dan scaling aktual.
        $defs = [
            'pop'     => ['arialnarrow', $text['pop'],     2.54, 0.32, 12.20, 1.35, 'left',   '#000000', null, 0],
            'nama'    => ['berlinsansfbkcl', $text['nama'], 5.82, 0.64, 11.35, 3.15, 'center', '#00B0F0', '#000000 0.15pt', 0],
            'variant' => ['centurygothic', $text['variant'], 7.95, 0.32, 10.70, 3.80, 'center', '#000000', null, 0],
            'plu'     => ['centurygothic', $text['plu'],  1.75, 0.45, 14.25, 4.375, 'right',  '#000000', null, 0],
            'normal'  => ['bookantiqua', $text['normal'], 2.33, 0.64, 7.10, 4.75, 'left',  '#000000', null, 0],
            'promo'   => ['bookantiquab', $text['promo'],  4.27, 2.16, 10.40, 6.60, 'left',   '#FF0000', '#FF0000 0.25pt', 0],
            'periode' => ['arialblack', $text['periode'], 1.92, 0.40, 6.75, 5.50, 'left', '#000000', null, 0],
            'tanggal' => ['arialblack', $text['tanggal'],  1.55, 0.32, 6.75, 6.10, 'left', '#000000', null, 0],
            'note'    => ['arialb', $text['note'],        2.59, 0.32, 6.45, 6.70, 'left', '#FF0000', null, 0],
        ];

        foreach ($defs as $key => [$family, $value, $w, $h, $x, $base, $align, $color, $outline, $max]) {
            if ($value === '') {
                continue;
            }
            $S['el'][$key] = $this->stretchEl($family, $value, $w, $h, $x, $base, $align, $max) + [
                'color' => $color,
                'outline' => $outline,
            ];
        }

        $S['el']['rp_normal'] = $this->stretchEl('bookantiqua', $text['rp'], 0.45, 0.28, 6.45, 4.35, 'left') + [
            'color' => '#FF0000', 'outline' => null,
        ];
        // X 94 mm sesuai estimasi visual akan menimpa harga (lebar simbol
        // sekitar 12,3 mm dan harga dimulai sekitar 102 mm); gunakan posisi
        // aman tepat di sebelah kiri harga tanpa mengubah ukuran/scaling.
        $S['el']['rp_promo'] = $this->stretchEl('bookantiqua', $text['rp'], 0.50, 0.24, 9.55, 5.42, 'left') + [
            'color' => '#FF0000', 'outline' => null,
        ];

        // Tahap 12: pendekkan bentuk angka promo tanpa mengubah lebarnya.
        $S['el']['promo']['sy'] = round($S['el']['promo']['sy'] * 0.92, 4);

        $normal = $S['el']['normal'];
        $strikeLeft = $normal['x'] / 10 - 0.10;
        $strikeRight = ($normal['x'] + $normal['sx'] * $normal['w0']) / 10 + 0.10;
        $strikeLength = max(0.1, $strikeRight - $strikeLeft);
        $strikeRise = $strikeLength * 0.146;
        $S['strike'] = [
            'left' => round($strikeLeft, 3),
            'top' => round(4.73 - $strikeRise - 0.05, 3),
            'w' => round($strikeLength, 3),
            'h' => round($strikeRise + 0.10, 3),
            'y1' => round($strikeRise + 0.05, 3),
            'y2' => 0.05,
            'sw' => 0.05,
        ];

        // Offset vertikal lokal KCL reguler: semua elemen dan garis coret
        // turun seragam 1 mm tanpa mengubah koordinat X, ukuran, atau scaling.
        $kclYOffsetMm = 1.0;
        foreach ($S['el'] as &$element) {
            $element['y'] = round($element['y'] + $kclYOffsetMm, 4);
        }
        unset($element);
        // Kalibrasi lokal: harga promo, Rp promo, dan PLU turun tambahan 0,5 mm.
        foreach (['promo', 'rp_promo', 'plu'] as $key) {
            if (isset($S['el'][$key])) {
                $S['el'][$key]['y'] = round($S['el'][$key]['y'] + 0.5, 4);
            }
        }
        // Kalibrasi fisik Group 4: nama KCL reguler turun tambahan 1,5 mm.
        $S['el']['nama']['y'] = round($S['el']['nama']['y'] + 1.5, 4);
        $S['strike']['top'] = round($S['strike']['top'] + ($kclYOffsetMm / 10), 4);

        $box = ['x' => 0, 'y' => 0, 'w' => 21, 'h' => 29.7];
        return compact('S', 'box');
    }

    /** KCL Turun Harga Allocation: geometri tahap 21, dengan data aplikasi dinamis. */
    private function buildKclAllocation(array $tag): array
    {
        $periodTs = strtotime((string) ($tag['end_period'] ?? ''));
        $months = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        $period = $periodTs
            ? date('d', $periodTs) . ' ' . $months[(int) date('n', $periodTs) - 1] . ' ' . date('y', $periodTs)
            : mb_strtoupper((string) ($tag['end_period'] ?? ''), 'UTF-8');

        $S = ['w' => 210, 'h' => 297, 'el' => []];
        $name = mb_strtoupper(trim((string) ($tag['name'] ?? '')), 'UTF-8');
        $variant = mb_strtoupper(trim((string) ($tag['variant'] ?? '')), 'UTF-8');
        $normalText = number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.');
        $promoText = number_format((float) ($tag['promo_price'] ?? 0), 0, ',', '.');
        $allocation = (string) ($tag['allocation_pcs'] ?? '');

        $add = static function (array &$target, string $key, array $el, string $color, ?string $outline = null): void {
            $target[$key] = $el + ['color' => $color, 'outline' => $outline];
        };

        $add($S['el'], 'name', $this->stretchEl('berlinsansfbkcl', $name, 5.82, 0.64, 11.35, 3.15, 'center'), '#00B0F0', '#000000 0.15pt');
        $add($S['el'], 'variant', $this->stretchEl('centurygothic', $variant, 7.95, 0.32, 10.70, 3.80, 'center'), '#000000');
        $add($S['el'], 'normal', $this->stretchEl('bookantiqua', $normalText, 2.33, 0.64, 7.10, 4.75, 'left'), '#000000');
        $add($S['el'], 'promo', $this->stretchEl('bookantiquab', $promoText, 4.27, 2.16, 10.40, 6.60, 'left'), '#FF0000', '#FF0000 0.25pt');
        $S['el']['promo']['sy'] = round($S['el']['promo']['sy'] * 0.92, 4);

        $promoRightMm = $S['el']['promo']['x'] + ($S['el']['promo']['sx'] * $S['el']['promo']['w0']);
        $add($S['el'], 'plu', $this->stretchEl('centurygothic', '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )', 2.10, 0.36, $promoRightMm / 10, 4.375, 'right'), '#000000');
        $add($S['el'], 'rpNormal', $this->stretchEl('bookantiqua', 'Rp', 0.45, 0.28, 6.45, 4.35, 'left'), '#FF0000');
        $add($S['el'], 'rpPromo', $this->stretchEl('bookantiqua', 'Rp', 0.50, 0.24, 9.55, 5.42, 'left'), '#FF0000');

        $normalGroupX = 4.5;
        $S['el']['normal']['x'] = round($S['el']['normal']['x'] + $normalGroupX, 2);
        $S['el']['rpNormal']['x'] = round($S['el']['rpNormal']['x'] + $normalGroupX, 2);
        $S['el']['promo']['y'] = round($S['el']['promo']['y'] + 2.0, 2);
        $S['el']['rpPromo']['y'] = round($S['el']['rpPromo']['y'] - 2.0, 2);
        $S['el']['rpPromo']['x'] = round($S['el']['rpPromo']['x'] + 2.0, 2);
        // Kalibrasi fisik Group 4: baseline awal 31,5 mm + 2,0 mm = 33,5 mm.
        $S['el']['name']['y'] = round($S['el']['name']['y'] + 2.0, 2);

        $allocationCenterMm = 84.5;
        foreach ([
            'promoNote' => ['*Promo berlaku selama alokasi', 82.5 * 25.4 / 72 / 10, 8 * 25.4 / 72 / 10, 5.8, '#00B0F0'],
            'still' => ['Masih Ada', 27 * 25.4 / 72 / 10, 8 * 25.4 / 72 / 10, 6.3, '#00B0F0'],
            'allocation' => ['Alokasi : ' . $allocation . ' Pcs', 55 * 25.4 / 72 / 10, 9 * 25.4 / 72 / 10, 6.8, '#FF0000'],
        ] as $key => [$value, $w, $h, $base, $color]) {
            $add($S['el'], $key, $this->stretchEl('centurygothicb', $value, $w, $h, $allocationCenterMm / 10, $base, 'center'), $color);
        }
        $ap = $this->stretchEl('arialblack', 'AP : ' . $period, 46 * 25.4 / 72 / 10, 10.7 * 25.4 / 72 / 10, 7.45, 5.4, 'left');
        $ap['x'] = round($allocationCenterMm - (($ap['sx'] * $ap['w0']) / 2), 2);
        $add($S['el'], 'ap', $ap, '#000000');

        // Satu offset X grup tahap 21: seluruh desain, kecuali Jumlah POP, -2 mm.
        foreach ($S['el'] as $key => &$element) {
            if ($key !== 'pop') {
                $element['x'] = round($element['x'] - 2.0, 4);
            }
        }
        unset($element);

        // Jumlah POP berada di area header dan tidak termasuk grup desain tahap 21.
        $add($S['el'], 'pop', $this->stretchEl('arialnarrow', 'JUMLAH POP : 1', 2.54, 0.32, 12.20, 1.35, 'left'), '#000000');

        $normal = $S['el']['normal'];
        $strikeLeft = $normal['x'] / 10 - 0.10;
        $strikeRight = ($normal['x'] + ($normal['sx'] * $normal['w0'])) / 10 + 0.10;
        $strikeLength = max(0.1, $strikeRight - $strikeLeft);
        $strikeRise = $strikeLength * 0.25;
        $strikeY1 = 4.73;
        $S['strike'] = [
            'left' => round($strikeLeft, 3),
            'top' => round($strikeY1 - $strikeRise, 3),
            'w' => round($strikeLength, 3),
            'h' => round($strikeRise + 0.02, 3),
            'y1' => round($strikeRise, 3),
            'y2' => 0.0,
            'sw' => 0.075,
        ];

        return ['S' => $S, 'box' => ['x' => 0, 'y' => 0, 'w' => 21, 'h' => 29.7]];
    }

    /** KCL Diskon Reguler Non Allocation: geometri POC v9. */
    private function buildKclDiscount(array $tag): array
    {
        $periodInput = trim((string) ($tag['end_period'] ?? ''));
        $periodTs = strtotime($periodInput);
        $months = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        $period = $periodTs
            ? date('d', $periodTs) . ' ' . $months[(int) date('n', $periodTs) - 1] . ' ' . date('Y', $periodTs)
            : mb_strtoupper($periodInput, 'UTF-8');
        $name = mb_strtoupper(trim((string) ($tag['name'] ?? '')), 'UTF-8');
        $variant = mb_strtoupper(trim((string) ($tag['variant'] ?? '')), 'UTF-8');
        $rate = (string) round((float) ($tag['discount_percent'] ?? 0));
        $normal = number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.');
        $promo = number_format((float) ($tag['promo_price'] ?? 0), 0, ',', '.');
        $plu = '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )';

        $S = ['w' => 210, 'h' => 297, 'el' => []];
        $add = static function (array &$target, string $key, array $element, string $color, ?string $outline = null): void {
            $target[$key] = $element + ['color' => $color, 'outline' => $outline];
        };

        $add($S['el'], 'pop', $this->stretchEl('arialnarrow', 'JUMLAH POP : 1', 2.548, .318, 9.446, 1.279, 'left'), '#000000');
        $add($S['el'], 'name', $this->stretchEl('berlinsansfbkcl', $name, 5.053, .653, 11.1435, 3.193, 'center'), '#00B0F0', '#000000 0.12');
        if ($variant !== '') {
            $add($S['el'], 'variant', $this->stretchEl('centurygothic', $variant, 7.576, .318, 10.464, 3.819, 'center'), '#000000');
        }
        $add($S['el'], 'discountLabel', $this->stretchEl('bookantiquab', 'Diskon :', 2.0, .40, 6.659, 4.60, 'left'), '#FF0000');
        $add($S['el'], 'discount', $this->stretchEl('bookantiquab', $rate, 4.46, 1.65, 10.95, 5.85, 'center'), '#FF0000', '#FF0000 0.12');
        $add($S['el'], 'percent', $this->stretchEl('arialnarrowb', '%', .70, .675, 13.552, 4.8775, 'left'), '#FF0000');
        $add($S['el'], 'plu', $this->stretchEl('gothici', $plu, 1.95, .32, 6.659, 5.50, 'left'), '#000000');
        $add($S['el'], 'rpNormal', $this->stretchEl('calistomt', 'Rp', .37, .32, 8.60, 6.43, 'left'), '#FF0000');
        $normalElement = $this->stretchEl('bookantiquab', $normal, 1.55, .57, 9.05, 6.78, 'left');
        $add($S['el'], 'normal', $normalElement, '#000000');
        $add($S['el'], 'rpPromo', $this->stretchEl('calistomt', 'Rp', .37, .32, 11.60, 6.43, 'left'), '#FF0000');
        $add($S['el'], 'promo', $this->stretchEl('berlinsansfbregular', $promo, 2.208, .65, 12.20, 6.78, 'left'), '#FF0000');
        $add($S['el'], 'periodLabel', $this->stretchEl('arialblack', 'Akhir Periode :', 1.875, .408, 6.659, 6.20, 'left'), '#000000');
        $add($S['el'], 'period', $this->stretchEl('arialblack', $period, 1.488, .408, 6.659, 6.85, 'left'), '#000000');

        $normalLeft = $normalElement['x'];
        $normalRight = $normalLeft + 15.5;
        $S['strike'] = [
            'x1' => round($normalLeft - 1.0, 3),
            'y1' => 66.02,
            'x2' => round($normalRight + 1.0, 3),
            'y2' => 63.29,
            'sw' => .264583,
        ];
        $S['arrow'] = ['path' => 'M 109.5 65.8 L 112.5 65.8 L 112.5 65.1 L 113.5 66.2 L 112.5 67.3 L 112.5 66.6 L 109.5 66.6'];

        // Local physical-print adjustment: move every POP component down 1.0 mm,
        // except JUMLAH POP, while preserving all relative geometry.
        $kclDiscountYOffsetMm = 1.0;
        foreach ($S['el'] as $key => &$element) {
            if ($key !== 'pop') {
                $element['y'] = round($element['y'] + $kclDiscountYOffsetMm, 4);
            }
        }
        unset($element);
        $S['el']['name']['y'] = round($S['el']['name']['y'] + 0.5, 4);
        $S['strike']['y1'] = round($S['strike']['y1'] + $kclDiscountYOffsetMm, 4);
        $S['strike']['y2'] = round($S['strike']['y2'] + $kclDiscountYOffsetMm, 4);
        $S['arrow']['dy'] = $kclDiscountYOffsetMm;

        return ['S' => $S, 'box' => ['x' => 0, 'y' => 0, 'w' => 21, 'h' => 29.7]];
    }

    private function buildKclDiscountAllocation(array $tag): array
    {
        $periodInput = trim((string) ($tag['end_period'] ?? ''));
        $periodTs = strtotime($periodInput);
        $months = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        $period = $periodTs ? date('d', $periodTs) . ' ' . $months[(int) date('n', $periodTs) - 1] . " '" . date('y', $periodTs) : mb_strtoupper($periodInput, 'UTF-8');
        $name = mb_strtoupper(trim((string) ($tag['name'] ?? '')), 'UTF-8');
        $variant = mb_strtoupper(trim((string) ($tag['variant'] ?? '')), 'UTF-8');
        $normal = number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.');
        $promo = number_format((float) ($tag['promo_price'] ?? 0), 0, ',', '.');
        $allocation = (string) ($tag['allocation_pcs'] ?? '');
        $S = ['w' => 210, 'h' => 297, 'el' => []];
        $add = static function (array &$target, string $key, array $element, string $color, ?string $outline = null): void { $target[$key] = $element + ['color' => $color, 'outline' => $outline]; };
        $add($S['el'], 'pop', $this->stretchEl('arialnarrow', 'JUMLAH POP : ' . (int) ($tag['qty'] ?? 1), 2.55, .32, 14.35, 1.60, 'right'), '#000000');
        $add($S['el'], 'name', $this->stretchEl('arialblack', $name, 5.45, .635, 11.25, 3.18, 'center', 0), '#00B0F0', '#000000 0.08');
        if ($variant !== '') $add($S['el'], 'variant', $this->stretchEl('centurygothic', $variant, 7.62, .318, 10.55, 3.82, 'center', 0), '#000000');
        $add($S['el'], 'discountLabel', $this->stretchEl('bookantiqua', 'Diskon :', 2.0, .40, 6.68, 4.58, 'left'), '#FF0000');
        $add($S['el'], 'discount', $this->stretchEl('bookantiquab', (string) round((float) ($tag['discount_percent'] ?? 0)), 4.46, 1.905, 11.30, 6.00, 'center', 0), '#FF0000', '#FF0000 0.12');
        $add($S['el'], 'percent', $this->stretchEl('arialnarrowb', '%', .80, .95, 13.65, 5.05, 'left'), '#FF0000');
        $add($S['el'], 'plu', $this->stretchEl('arialblack', '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )', 2.13, .28, 6.55, 5.03, 'left'), '#000000');
        $add($S['el'], 'ap', $this->stretchEl('arialblack', 'AP : ' . $period, 2.13, .28, 6.55, 5.40, 'left'), '#000000');
        $add($S['el'], 'note1', $this->stretchEl('centurygothic', '*Promo Berlaku', 1.25, .28, 6.55, 5.87, 'left'), '#00B0F0');
        $add($S['el'], 'note2', $this->stretchEl('centurygothic', 'Selama Alokasi masih Ada', 2.13, .28, 6.55, 6.25, 'left'), '#00B0F0');
        $add($S['el'], 'allocation', $this->stretchEl('centurygothic', 'Alokasi : ' . $allocation . 'Pcs', 2.13, .2862, 6.55, 6.70, 'left'), '#FF0000');
        $add($S['el'], 'rpNormal', $this->stretchEl('calistomt', 'Rp', .20, .399, 8.88, 6.70, 'left'), '#FF0000');
        $normalElement = $this->stretchEl('bookantiqua', $normal, 1.415, .399, 9.25, 6.70, 'left', 1.3); $add($S['el'], 'normal', $normalElement, '#000000');
        $add($S['el'], 'rpPromo', $this->stretchEl('berlinsansfbregular', 'Rp', .20, .399, 11.78, 6.70, 'left'), '#FF0000');
        $add($S['el'], 'promo', $this->stretchEl('berlinsansfbregular', $promo, 2.187, .44, 12.25, 6.70, 'left', 0), '#FF0000');
        $S['el']['normal']['y'] = 67.5;
        $kclAllocationYOffsetMm = 2.0;
        foreach ($S['el'] as $key => &$element) {
            if ($key !== 'pop') {
                $element['y'] = round($element['y'] + $kclAllocationYOffsetMm, 4);
            }
        }
        unset($element);
        $normalRight = $normalElement['x'] + $normalElement['w0'] * $normalElement['sx'];
        $S['strike'] = ['x1' => round($normalElement['x'] - 1, 2), 'y1' => round(67.0 + $kclAllocationYOffsetMm, 4), 'x2' => round($normalRight + 1, 2), 'y2' => round(63.5 + $kclAllocationYOffsetMm, 4), 'sw' => .22];
        $arrowWidth = 6.2; $arrowStroke = .25;
        $leftBoundary = max($normalRight, (float) $S['strike']['x2']); $rightBoundary = (float) $S['el']['rpPromo']['x'];
        $arrowVisualWidth = $arrowWidth + $arrowStroke; $arrowGap = ($rightBoundary - $leftBoundary - $arrowVisualWidth) / 2;
        if ($arrowGap < 0) throw new \RuntimeException('Insufficient horizontal space for centered allocation arrow.');
        $arrowX = $leftBoundary + $arrowGap + ($arrowStroke / 2); $arrowShift = $arrowX - 108.2;
        $S['arrow'] = [
            'path' => sprintf('M %.3f %.3f L %.3f %.3f L %.3f %.3f L %.3f %.3f L %.3f %.3f L %.3f %.3f L %.3f %.3f', $arrowX, 64.5 + $kclAllocationYOffsetMm, $arrowX + 4.2, 64.5 + $kclAllocationYOffsetMm, $arrowX + 4.2, 63.5 + $kclAllocationYOffsetMm, $arrowX + 6.2, 65.0 + $kclAllocationYOffsetMm, $arrowX + 4.2, 66.5 + $kclAllocationYOffsetMm, $arrowX + 4.2, 65.5 + $kclAllocationYOffsetMm, $arrowX, 65.5 + $kclAllocationYOffsetMm),
            'x_before' => 108.2, 'x_after' => round($arrowX, 3), 'width_mm' => $arrowWidth, 'stroke_mm' => $arrowStroke,
            'left_boundary_mm' => round($leftBoundary, 3), 'right_boundary_mm' => round($rightBoundary, 3),
            'left_gap_mm' => round($arrowGap, 3), 'right_gap_mm' => round($arrowGap, 3), 'shift_mm' => round($arrowShift, 3),
        ];
        return ['S' => $S, 'box' => ['x' => 0, 'y' => 0, 'w' => 21, 'h' => 29.7]];
    }

    private function buildTggDiscount(array $tag): array
    {
        $text = [
            'pop' => 'JUMLAH POP : 1',
            'nama' => mb_strtoupper(trim((string) ($tag['display_name'] ?? ''))),
            'plu' => '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )',
            'diskon' => 'Diskon :', 'program' => (string) round((float) ($tag['discount_percent'] ?? 0)), 'percent' => '%',
            'rp_lama' => 'Rp', 'lama' => number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.'), 'label_lama' => '( Harga Normal )',
            'rp_baru' => 'Rp', 'baru' => number_format((float) ($tag['promo_price'] ?? 0), 0, ',', '.'), 'label_baru' => '( Harga Sesudah di Diskon )',
            'periode1' => 'Akhir Periode :', 'periode2' => $this->tanggalPendekDiscount((string) ($tag['periode_display'] ?? '')),
        ];
        $S = ['w' => 210, 'h' => 297, 'el' => []];
        foreach (self::TGG_DISC_EL as $key => $def) {
            [$fam, $w, $h, $x, $base, $align, $color, $outline, $max] = $def;
            $S['el'][$key] = $this->stretchEl($fam, $text[$key], $w, $h, $x, $base, $align, (float) $max) + ['color' => $color, 'outline' => $outline];
        }
        $periodeWidth = $S['el']['periode1']['sx'] * $S['el']['periode1']['w0'];
        $periodeScaleX = min(1.0, 19.8 / max(0.001, $periodeWidth));
        foreach (['periode1', 'periode2'] as $key) $S['el'][$key]['sx'] = round($S['el'][$key]['sx'] * $periodeScaleX, 6);
        $program = $S['el']['program']; $programWidth = $program['sx'] * $program['w0'];
        $periodRight = max($S['el']['periode1']['x'] + $S['el']['periode1']['sx'] * $S['el']['periode1']['w0'], $S['el']['periode2']['x'] + $S['el']['periode2']['sx'] * $S['el']['periode2']['w0']);
        $safeLeft = $periodRight + 1.5; $safeRight = $S['el']['percent']['x'] - 1.5;
        if (($safeRight - $safeLeft) >= $programWidth) $S['el']['program']['x'] = round(min(max($program['x'], $safeLeft), $safeRight - $programWidth), 2);
        $nama = $S['el']['nama']; $namaRight = $nama['x'] + $nama['sx'] * $nama['w0'];
        $S['el']['rp_baru']['sx'] = round($S['el']['rp_baru']['sx'] * .90, 4); $S['el']['rp_baru']['sy'] = round($S['el']['rp_baru']['sy'] * .90, 4);
        $baru = $S['el']['baru']; $baruWidth = $baru['sx'] * $baru['w0']; $baruX = round($namaRight - $baruWidth, 2); $promoShift = $baruX - $baru['x'];
        $S['el']['baru']['x'] = $baruX; $S['el']['rp_baru']['x'] = round($S['el']['rp_baru']['x'] + $promoShift, 2);
        $promoLeft = $S['el']['rp_baru']['x']; $promoRight = $baruX + $baruWidth; $promoCenter = ($promoLeft + $promoRight) / 2;
        $S['el']['label_baru']['x'] = round($promoCenter - $S['el']['label_baru']['sx'] * $S['el']['label_baru']['w0'] / 2, 2);
        if (strlen($text['program']) === 1 && $program['w0'] > 0) {
            $targetWidth = self::TGG_DISC_EL['program'][1] * 10;
            $priceLeft = min($promoLeft, $baruX, $S['el']['label_baru']['x']);
            $right = min($safeRight, $priceLeft - 1.5);
            if ($right - $safeLeft >= $targetWidth) {
                $S['el']['program']['sx'] = round($targetWidth / $program['w0'], 4);
                $S['el']['program']['x'] = round(min(max($program['x'], $safeLeft), $right - $targetWidth), 2);
            }
        }
        $lama = $S['el']['lama']; $normalCenter = ($lama['x'] + $lama['x'] + $lama['sx'] * $lama['w0']) / 2;
        $S['el']['label_lama']['x'] = round($normalCenter - $S['el']['label_lama']['sx'] * $S['el']['label_lama']['w0'] / 2, 2);
        $left = self::TGG_DISC_STRIKE['x1']; $width = max(1.5, ($lama['x'] + $lama['sx'] * $lama['w0']) / 10 + self::TGG_DISC_STRIKE['over'] - $left); $rise = $width * self::TGG_DISC_STRIKE['slope']; $pad = self::TGG_DISC_STRIKE['thick'];
        $L = ['strike' => ['left' => $left, 'top' => round($lama['y'] / 10 - .35, 3), 'w' => $width, 'h' => .35, 'y1' => .30, 'y2' => round(.30 - self::TGG_DISC_STRIKE['slope'], 3), 'sw' => $pad]];
        return ['S' => $S, 'L' => $L, 'box' => ['x' => 0., 'y' => 0., 'w' => 21., 'h' => 29.7]];
    }

    private function buildTggDiscountAllvar(array $tag): array
    {
        $layout = $this->buildTggDiscount($tag); $product = $layout['S']['el']['nama']; $productRight = $product['x'] + $product['sx'] * $product['w0']; $targetWidthMm = 28.575;
        $allVariant = $this->stretchEl('arialnarrow', 'All Variant', $targetWidthMm / 10, (9 * .352778) / 10, ($productRight - $targetWidthMm) / 10, $layout['S']['el']['plu']['y'] / 10, 'left', 1.1);
        $allVariant['sx'] = round($targetWidthMm / max(.001, $allVariant['w0']), 4); $allVariant['x'] = round($productRight - $allVariant['sx'] * $allVariant['w0'] - 2., 2);
        $layout['S']['el']['plu'] = $allVariant + ['color' => '#000000', 'outline' => null]; return $layout;
    }

    private function buildTggDiscountAllocation(array $tag): array
    {
        $text = ['pop' => 'JUMLAH POP : 1', 'nama' => mb_strtoupper(trim((string) ($tag['display_name'] ?? ''))), 'plu' => '( PLU : ' . ($tag['sku_plu'] ?? '') . ' )', 'program' => (string) round((float) ($tag['discount_percent'] ?? 0)), 'percent' => '%', 'diskon' => 'Diskon :', 'lama' => number_format((float) ($tag['normal_price'] ?? 0), 0, ',', '.'), 'promo' => number_format((float) ($tag['promo_price'] ?? 0), 0, ',', '.'), 'allocation' => 'Alokasi : ' . (string) ($tag['allocation_pcs'] ?? 0) . 'Pcs', 'ap' => $this->tanggalPendekDiscount((string) ($tag['periode_display'] ?? ''))];
        $S = ['w' => 210, 'h' => 297, 'el' => []];
        $named = function (string $key, string $family, string $value, float $w, float $h, float $x, float $base, string $align = 'left', float $max = 0) use (&$S): void {
            $S['el'][$key] = $this->stretchEl($family, $value, $w, $h, $x, $base, $align, $max);
            $S['el'][$key]['color'] = in_array($key, ['product', 'note0', 'note1', 'note2', 'ap'], true) ? '#00B0F0' : (in_array($key, ['program', 'percent', 'diskon', 'normalRp', 'promoRp', 'promo', 'allocation'], true) ? '#FF0000' : '#000000');
            $S['el'][$key]['outline'] = $key === 'program' ? '#FF0000 0.25pt' : null;
        };
        $named('product', 'arialblack', $text['nama'], 11.2, .7, 11.40, 3.42, 'center', 1.1); $S['el']['product']['outline'] = '#000000 0.15';
        $named('plu', 'arialnarrow', $text['plu'], 2.8, .32, 15.65, 4.13, 'center', 1.1); $named('pop', 'arialnarrow', $text['pop'], 3., .32, 16., 1.6, 'center', 1.1);
        $named('program', 'bookantiqua', $text['program'], 6.4, 3.1, 6.5, 6.9, 'left', 0); $named('percent', 'calistomt', $text['percent'], .72, .9, 13., 5., 'left'); $named('diskon', 'bookantiqua', $text['diskon'], 1.8, .55, 3.9, 4.5, 'left', 1.1);
        $named('note0', 'arialnarrowb', '*Promo Berlaku', 2.4, .36, 3.9, 5.4, 'left', 1.1); $named('note1', 'arialnarrowb', 'Selama Alokasi', 2.4, .36, 3.9, 5.8, 'left', 1.1); $named('note2', 'arialnarrowb', 'Masih Ada', 2.4, .36, 3.9, 6.2, 'left', 1.1);
        $named('allocation', 'arialnarrowb', $text['allocation'], 2.2, .32, 3.9, 6.93, 'left', 1.1); $named('ap', 'arialblack', 'AP : ' . $text['ap'], 2.3, .32, 17.05, 4.67, 'right', 1.1);
        $named('normal', 'bookantiqua', $text['lama'], 1.805, .4617, 15.955, 5.4, 'center', 1.3); $named('promo', 'berlinsansfbregular', $text['promo'], 3.5, .5, 15.545, 6.5, 'left', 1.9); $named('normalRp', 'calistomt', 'Rp', .475, .266, 14.605, 5.25, 'center', 1.1); $named('promoRp', 'calistomt', 'Rp', .5, .28, 13.64, 6.35, 'center', 1.1);
        $productRight = $S['el']['product']['x'] + $S['el']['product']['sx'] * $S['el']['product']['w0']; $promoWidth = $S['el']['promo']['sx'] * $S['el']['promo']['w0']; $promoRpWidth = $S['el']['promoRp']['sx'] * $S['el']['promoRp']['w0']; $S['el']['promo']['x'] = round($productRight + .5 - $promoWidth, 2); $S['el']['promoRp']['x'] = round($S['el']['promo']['x'] - 1.2 - $promoRpWidth, 3); $S['el']['normalRp']['x'] = round($S['el']['normal']['x'] - 1.2 - $S['el']['normalRp']['sx'] * $S['el']['normalRp']['w0'], 3);
        $label = function (string $family, string $value, float $size): float {
            $this->pdf->SetFont($family, '', $size / 0.352778);
            return $this->pdf->GetStringWidth($value);
        };
        $normalLabelSize = 2.8 * 1.05; $normalLabelW = $label('arialnarrow', '( Harga Normal )', $normalLabelSize);
        $promoLabelBaseW = $label('arialnarrow', '( Harga Sesudah di Diskon )', 2.8); $promoLabelScaleX = 1.225; $promoLabelW = $promoLabelBaseW * $promoLabelScaleX;
        $normalPriceWidth = $S['el']['normal']['sx'] * $S['el']['normal']['w0']; $normalGroupLeft = $S['el']['normalRp']['x']; $normalGroupRight = $S['el']['normal']['x'] + $normalPriceWidth; $normalCenter = ($normalGroupLeft + $normalGroupRight) / 2;
        $groupLeft = $S['el']['promoRp']['x']; $groupRight = $S['el']['promo']['x'] + $promoWidth; $groupCenter = ($groupLeft + $groupRight) / 2; $promoLabelX = $groupCenter - $promoLabelW / 2;
        $rightGroupRight = $productRight + .5; $groupShift = max(0, $promoLabelX + $promoLabelW - $rightGroupRight);
        if ($groupShift > 0) { $S['el']['promo']['x'] = round($S['el']['promo']['x'] - $groupShift, 2); $S['el']['promoRp']['x'] = round($S['el']['promoRp']['x'] - $groupShift, 3); }
        $promoRpRight = $S['el']['promo']['x'] - 1.2; $S['el']['promoRp']['x'] = round($promoRpRight - $promoRpWidth, 3); $groupLeft = $S['el']['promoRp']['x']; $groupRight = $S['el']['promo']['x'] + $promoWidth; $promoLabelX = (($groupLeft + $groupRight) / 2) - $promoLabelW / 2;
        $S['el']['normalLabel'] = ['family' => 'Arial Narrow', 'fs' => $normalLabelSize, 'text' => '( Harga Normal )', 'x' => round($normalCenter - $normalLabelW / 2, 3), 'y' => 56.8, 'sx' => 1, 'sy' => 1, 'color' => '#000000', 'outline' => null, 'w0' => $normalLabelW];
        $S['el']['promoLabel'] = ['family' => 'Arial Narrow', 'fs' => 2.8, 'text' => '( Harga Sesudah di Diskon )', 'x' => round($promoLabelX, 3), 'y' => 68, 'sx' => $promoLabelScaleX, 'sy' => 1, 'color' => '#000000', 'outline' => null, 'w0' => $promoLabelBaseW];
        $lama = $S['el']['normal']; $left = $lama['x'] / 10; $right = ($lama['x'] + $lama['sx'] * $lama['w0']) / 10; $width = max(1.5, $right - $left); $rise = $width * .212; $pad = .07;
        return ['S' => $S, 'L' => ['strike' => ['left' => $left, 'top' => 5.32 - $rise - $pad, 'w' => $width, 'h' => $rise + 2 * $pad, 'y1' => $rise + $pad, 'y2' => $pad, 'sw' => $pad]], 'box' => ['x' => 0, 'y' => 0, 'w' => 21, 'h' => 29.7]];
    }

    private function tanggalPendekDiscount(string $ymd): string
    {
        $ts = strtotime($ymd);
        if (! $ts) return mb_strtoupper(trim($ymd));
        $months = [1 => 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        return date('d', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('y', $ts);
    }

    /** "2026-09-15" -> "15 SEP 2026" (kalau bukan tanggal valid, dipakai apa adanya) */
    private function tanggalPendek(string $ymd): string
    {
        $ts = strtotime($ymd);
        if (! $ts) {
            return mb_strtoupper(trim($ymd));
        }
        $b = [1 => 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
        return date('d', $ts) . ' ' . $b[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }

    /* ---------- util regang teks (sama dengan PopA4Pdf::stretchEl / stretchBox) ---------- */

    /** Teks diregangkan ke kotak wCm x hCm (tinggi = huruf kapital); base = garis dasar. Satuan SVG: mm. */
    private function stretchEl(string $fam, string $text, float $wCm, float $hCm, float $xCm, float $baseCm, string $align, float $maxRatio = 0): array
    {
        $base = 10.0;
        $this->pdf->SetFont($fam, '', $base / 0.352778);
        $w0  = $this->pdf->GetStringWidth($text);
        $cap = (($this->pdf->CurrentFont['desc']['CapHeight'] ?? 700) / 1000) * $base;
        if ($w0 <= 0 || $cap <= 0) {
            return ['family' => $fam, 'fs' => $base, 'x' => 0, 'y' => 0, 'sx' => 1, 'sy' => 1, 'w0' => 0, 'text' => $text];
        }
        $sy = ($hCm * 10) / $cap;
        $sx = ($wCm * 10) / $w0;
        if ($maxRatio > 0) {
            $sx = min($sx, $sy * $maxRatio);
        }
        $drawn = $w0 * $sx;
        $xMm = $xCm * 10;
        $x = match ($align) {
            'right'  => $xMm - $drawn,
            'center' => $xMm - $drawn / 2,
            default  => $xMm,
        };

        return [
            'family' => $fam, 'fs' => $base, 'text' => $text,
            'x' => round($x, 2), 'y' => round($baseCm * 10, 2),
            'sx' => round($sx, 4), 'sy' => round($sy, 4), 'w0' => round($w0, 3),
        ];
    }

    /** Kotak berformat x + w + h + base + max (lebar dibatasi sx <= sy * max). Rata kiri. */
    private function stretchBox(string $fam, string $text, array $box): array
    {
        $base = 10.0;
        $this->pdf->SetFont($fam, '', $base / 0.352778);
        $w0  = $this->pdf->GetStringWidth($text);
        $cap = (($this->pdf->CurrentFont['desc']['CapHeight'] ?? 700) / 1000) * $base;
        if ($w0 <= 0 || $cap <= 0) {
            return ['family' => $fam, 'fs' => $base, 'x' => 0, 'y' => 0, 'sx' => 1, 'sy' => 1, 'text' => $text];
        }
        $sy = ($box['h'] * 10) / $cap;
        $sx = min(($box['w'] * 10) / $w0, $sy * $box['max']);

        return ['family' => $fam, 'fs' => $base, 'x' => round($box['x'] * 10, 2), 'y' => round($box['base'] * 10, 2),
                'sx' => round($sx, 4), 'sy' => round($sy, 4), 'text' => $text];
    }
}
