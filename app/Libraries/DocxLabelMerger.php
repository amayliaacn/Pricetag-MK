<?php

namespace App\Libraries;

use RuntimeException;
use ZipArchive;

class DocxLabelMerger
{
    protected string $templatePath;
    protected string $workDir;
    protected string $requestId;

    public function __construct(string $templatePath)
    {
        if (! is_file($templatePath)) {
            throw new RuntimeException("Template docx tidak ditemukan: {$templatePath}");
        }

        $this->templatePath = $templatePath;
        $this->requestId = bin2hex(random_bytes(8));

        $this->workDir = WRITEPATH . 'pricetag_tmp/' . bin2hex(random_bytes(8));
        mkdir($this->workDir, 0775, true);
    }

    public function generate(array $items): string
    {
        return $this->generateWithManifest($items)['path'];
    }

    /**
     * @return array{path:string, pages:array<int,array{product_id:int,start:int,end:int,qty:int}>}
     */
    public function generateWithManifest(array $items): array
    {
        log_message('debug', "[print:{id}] DOCX start template={template} items={items}", ['id' => $this->requestId, 'template' => basename($this->templatePath), 'items' => count($items)]);
        if (empty($items)) {
            throw new RuntimeException('Tidak ada produk yang dipilih untuk dicetak.');
        }

        $docxPaths = [];
        foreach ($items as $i => $item) {
            $docxPaths[$i] = $this->mergeToDocx($item['field_values'], "label_{$i}.docx");
        }
        log_message('debug', "[print:{id}] DOCX merged count={count}", ['id' => $this->requestId, 'count' => count($docxPaths)]);

        $pdfPaths = $this->convertBatchToPdf($docxPaths);
        log_message('debug', "[print:{id}] DOCX converted count={count}", ['id' => $this->requestId, 'count' => count($pdfPaths)]);

        $finalPerItem = [];
        $pages = [];
        $pageCursor = 1;
        foreach ($items as $i => $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $this->assertPageCount($pdfPaths[$i], 1, 'single product source');
            $finalPerItem[] = $this->duplicatePages($pdfPaths[$i], $qty, "final_{$i}.pdf");
            $pages[] = [
                'product_id' => (int) ($item['product_id'] ?? 0),
                'start' => $pageCursor,
                'end' => $pageCursor + $qty - 1,
                'qty' => $qty,
            ];
            $pageCursor += $qty;
        }

        $combined = $this->concatPdfs($finalPerItem, 'gabungan_pricetag.pdf');
        $this->assertPageCount($combined, $pageCursor - 1, 'final concat');
        $this->assertPdf($combined, 'final concat');
        log_message('debug', "[print:{id}] DOCX complete final={path} bytes={bytes}", ['id' => $this->requestId, 'path' => basename($combined), 'bytes' => filesize($combined)]);

        return ['path' => $combined, 'pages' => $pages];
    }

    protected function mergeToDocx(array $fieldValues, string $outName): string
    {
        $outPath = $this->workDir . '/' . $outName;
        copy($this->templatePath, $outPath);

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException("Gagal membuka docx sementara: {$outPath}");
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('word/document.xml tidak ditemukan di dalam template.');
        }

        $xml = $this->mergeSimpleSplitRuns($xml);
        $xml = preg_replace('/(<w:pgSz\b[^>]*?)\s+w:code="\d+"/', '$1', $xml);
        foreach ($fieldValues as $placeholder => $value) {
            $needle = '<<' . $placeholder . '>>';
            $escapedNeedle = htmlspecialchars($needle, ENT_XML1);
            $safeValue     = htmlspecialchars((string) $value, ENT_XML1);

            // Glyph angka 1 pada font dekoratif template memiliki serif atas
            // yang menjorok jauh ke kanan. Normalisasi font hanya untuk angka
            // besar satu digit agar bentuknya simetris.
            // Template tanggung lama memiliki titik literal sebelum
            // placeholder Ratusan. Untuk harga < 1.000 titik tersebut harus
            // dihapus; untuk harga >= 1.000 formatter memang mengembalikan
            // bagian kecil dengan titik dari template.
            if ($placeholder === 'Ratusan') {
                // Titik pemisah disuplai oleh formatter untuk nominal >= 1.000.
                // Hapus titik literal dari DOCX agar tidak menjadi dua titik.
                $xml = str_replace('.' . $escapedNeedle, $escapedNeedle, $xml);
                // Penyesuaian posisi untuk nominal ratusan pada template
                // tanggung tanpa alokasi.
                if (!str_starts_with((string) $value, '.')) {
                    $xml = str_replace('margin-left:292pt', 'margin-left:276pt', $xml);
                    $xml = str_replace('margin-left:135pt', 'margin-left:130pt', $xml);
                }
            }

            $xml = str_replace($escapedNeedle, $safeValue, $xml);
            $xml = str_replace($needle, $safeValue, $xml);
        }

        $zip->addFromString('word/document.xml', $xml);
        $zip->close();

        return $outPath;
    }

    protected function mergeSimpleSplitRuns(string $xml): string
    {
        $pattern = '/<w:r>(<w:rPr>.*?<\/w:rPr>)?<w:t(?: xml:space="preserve")?>(.*?)<\/w:t><\/w:r><w:r>\1<w:t(?: xml:space="preserve")?>(.*?)<\/w:t><\/w:r>/s';

        $prev = null;
        while ($prev !== $xml) {
            $prev = $xml;
            $xml  = preg_replace_callback($pattern, function ($m) {
                $rpr = $m[1] ?? '';
                return '<w:r>' . $rpr . '<w:t xml:space="preserve">' . $m[2] . $m[3] . '</w:t></w:r>';
            }, $xml);
        }

        return $xml;
    }

    protected function convertBatchToPdf(array $docxPaths): array
    {
        $profileDir = $this->workDir . '/lo_profile';
        $profileUri = 'file:///' . ltrim(str_replace('\\', '/', $profileDir), '/');

        if (! is_dir($profileDir) && ! mkdir($profileDir, 0775, true) && ! is_dir($profileDir)) {
            throw new RuntimeException("Gagal membuat profil LibreOffice: {$profileDir}");
        }

        $files = array_map('escapeshellarg', $docxPaths);
        $cmd = sprintf(
            'soffice --headless --norestore -env:UserInstallation=%s --convert-to pdf --outdir %s %s 2>&1',
            escapeshellarg($profileUri),
            escapeshellarg($this->workDir),
            implode(' ', $files)
        );

        exec($cmd, $output, $returnCode);
        log_message('debug', "[print:{id}] LibreOffice rc={rc} output={output}", ['id' => $this->requestId, 'rc' => $returnCode, 'output' => implode("\n", $output)]);

        if ($returnCode !== 0) {
            throw new RuntimeException('Konversi ke PDF dengan LibreOffice gagal: ' . implode("\n", $output));
        }

        $pdfPaths = [];
        foreach ($docxPaths as $i => $docxPath) {
            $pdfPath = $this->workDir . '/' . pathinfo($docxPath, PATHINFO_FILENAME) . '.pdf';
            if (! is_file($pdfPath)) {
                throw new RuntimeException("Hasil PDF tidak ditemukan untuk: {$docxPath}");
            }
            $this->assertPdf($pdfPath, 'LibreOffice output');
            log_message('debug', "[print:{id}] PDF converted file={file} bytes={bytes}", ['id' => $this->requestId, 'file' => basename($pdfPath), 'bytes' => filesize($pdfPath)]);
            $pdfPaths[$i] = $pdfPath;
        }

        return $pdfPaths;
    }

    protected function duplicatePages(string $pdfPath, int $qty, string $outName): string
    {
        if ($qty <= 1) {
            return $pdfPath;
        }

        $outPath   = $this->workDir . '/' . $outName;
        $pageSpec  = implode(' ', array_fill(0, $qty, '1'));
        $cmd       = sprintf(
            '"%s" %s cat %s output %s 2>&1',
            'C:\\Program Files (x86)\\PDFtk Server\\bin\\pdftk.exe',
            escapeshellarg($pdfPath),
            $pageSpec,
            escapeshellarg($outPath)
        );

        exec($cmd, $output, $returnCode);
        log_message('debug', "[print:{id}] PDFtk duplicate rc={rc} output={output}", ['id' => $this->requestId, 'rc' => $returnCode, 'output' => implode("\n", $output)]);

        if ($returnCode !== 0) {
            throw new RuntimeException('Gagal menduplikasi halaman PDF: ' . implode("\n", $output));
        }

        $this->assertPdf($outPath, 'PDFtk duplicate');
        return $outPath;
    }

    protected function concatPdfs(array $pdfPaths, string $outName): string
    {
        $outPath = $this->workDir . '/' . $outName;

        if (count($pdfPaths) === 1) {
            copy($pdfPaths[0], $outPath);
            $this->assertPdf($outPath, 'single PDF copy');
            return $outPath;
        }

        $files = array_map('escapeshellarg', $pdfPaths);
        $cmd   = sprintf(
            '"%s" %s cat output %s 2>&1',
            'C:\\Program Files (x86)\\PDFtk Server\\bin\\pdftk.exe',
            implode(' ', $files),
            escapeshellarg($outPath)
        );

        exec($cmd, $output, $returnCode);
        log_message('debug', "[print:{id}] PDFtk concat rc={rc} output={output}", ['id' => $this->requestId, 'rc' => $returnCode, 'output' => implode("\n", $output)]);

        if ($returnCode !== 0) {
            throw new RuntimeException('Gagal menggabungkan PDF: ' . implode("\n", $output));
        }

        $this->assertPdf($outPath, 'PDFtk concat');
        return $outPath;
    }

    protected function assertPdf(string $path, string $stage): void
    {
        if (! is_file($path) || filesize($path) <= 0) {
            log_message('error', "[print:{id}] PDF validation failed stage={stage} path={path} exists={exists} bytes={bytes}", ['id' => $this->requestId, 'stage' => $stage, 'path' => basename($path), 'exists' => is_file($path) ? 'yes' : 'no', 'bytes' => is_file($path) ? filesize($path) : 0]);
            throw new RuntimeException("Output PDF tidak valid pada tahap {$stage}");
        }
    }

    protected function assertPageCount(string $path, int $expected, string $stage): void
    {
        $cmd = sprintf(
            '"%s" %s dump_data 2>&1',
            'C:\\Program Files (x86)\\PDFtk Server\\bin\\pdftk.exe',
            escapeshellarg($path)
        );
        exec($cmd, $output, $returnCode);
        $actual = null;
        foreach ($output as $line) {
            if (str_starts_with(trim($line), 'NumberOfPages:')) {
                $actual = (int) trim(substr($line, strlen('NumberOfPages:')));
                break;
            }
        }
        if ($returnCode !== 0 || $actual !== $expected) {
            throw new RuntimeException("Jumlah halaman PDF tidak sesuai pada tahap {$stage}.");
        }
    }

    public function cleanup(): void
    {
        $this->deleteDir($this->workDir);
    }

    protected function deleteDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = array_diff(scandir($dir), ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->deleteDir($path) : unlink($path);
        }
        rmdir($dir);
    }

    public static function buildFieldValues(array $product, array $fieldMap): array
    {
        foreach (['name', 'variant'] as $column) {
            $product[$column] = mb_strtoupper((string) ($product[$column] ?? ''), 'UTF-8');
        }

        $product['name_variant'] = trim(
            trim($product['name'] ?? '') . ' ' . trim($product['variant'] ?? '')
        );

        $parts = array_filter([
            $product['name'] ?? '',
            $product['variant'] ?? '',
        ], fn ($v) => trim((string) $v) !== '');
        $product['full_label'] = trim(implode(' - ', $parts));

        $result = [];
        foreach ($fieldMap as $placeholder => $spec) {
            [$column, $formatter] = array_pad(explode(':', $spec, 2), 2, null);
            $rawValue = $product[$column] ?? '';
            $result[$placeholder] = self::format($rawValue, $formatter);
        }

        return $result;
    }

    protected static function format($value, ?string $formatter): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        switch ($formatter) {
            case 'currency_id':
                return number_format((float) $value, 0, ',', '.');

            case 'thousands_id':
                $amount = (int) $value;
                // Bagian harga besar bukan nominal utuh yang perlu separator
                // ribuan. Separator hanya dipakai pada bagian kecil untuk
                // harga >= 1.000 (contoh: 14 + .360).
                return (string) ($amount >= 1000 ? intdiv($amount, 1000) : intdiv($amount, 100));

            case 'hundreds_id':
                $amount = (int) $value;
                return $amount >= 1000
                    // Placeholder template menyediakan bagian harga kecil,
                    // tetapi titik harus ikut dikirim agar tidak bergantung
                    // pada karakter literal DOCX yang sering hilang saat
                    // LibreOffice merendernya.
                    ? '.' . str_pad((string) ($amount % 1000), 3, '0', STR_PAD_LEFT)
                    : str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);

            case 'date_id_short':
                try {
                    $dt = new \DateTime($value);
                } catch (\Exception $e) {
                    return (string) $value;
                }
                $bulanIndo = [
                    'Jan' => 'JAN', 'Feb' => 'FEB', 'Mar' => 'MAR', 'Apr' => 'APR',
                    'May' => 'MEI', 'Jun' => 'JUN', 'Jul' => 'JUL', 'Aug' => 'AGU',
                    'Sep' => 'SEP', 'Oct' => 'OKT', 'Nov' => 'NOV', 'Dec' => 'DES',
                ];
                $bulan = $bulanIndo[$dt->format('M')] ?? strtoupper($dt->format('M'));
                return $dt->format('d') . ' ' . $bulan . " '" . $dt->format('y');

            case 'percent':
                return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');

            default:
                return (string) $value;
        }
    }
}
