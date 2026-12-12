<?php

namespace App\Controllers;

use App\Libraries\PdfDownloadCleanup;
use App\Libraries\DocxLabelMerger;
use App\Libraries\MpdfLibreTemplate;
use App\Libraries\PriceTagTemplates;
use App\Models\PriceTagModel;
use App\Models\ImportHistoryModel;

class PrintPdf extends BaseController
{
    public function index()
    {
        $requestId = bin2hex(random_bytes(8));
        $payload = $this->parsePrintPayload('print-pdf');
        if ($payload === null) {
            return $this->response;
        }

        $selectedIds  = $payload['tag_ids'];
        log_message('debug', '[print:{id}] PrintPdf start products={count}', ['id' => $requestId, 'count' => count($selectedIds)]);
        $qtyMap       = $payload['qty'];
        $sizeMap      = $payload['size'];
        $allvarMap    = $payload['allvar'];
        $discountMode = $payload['discount_mode'];
        $warningConfirmationToken = $payload['warning_confirmation_token'] ?? null;
        $importId     = $payload['import_id'] === null ? 0 : $payload['import_id'];

        if (empty($selectedIds)) {
            return redirect()->to('/import-history')->with('error', 'Pilih minimal 1 produk untuk dicetak.');
        }

        // Renderer lama tetap boleh dikirim oleh frontend lama, tetapi tidak
        // lagi menentukan jalur aktif. Tanggung/Kecil selalu dirender mPDF.
        $useMpdf = true;

        $validateSizes = static function (array $selectedIds) use ($sizeMap, $requestId) {
            $matchedSizes = array_intersect_key($sizeMap, array_flip($selectedIds));
            log_message('debug', '[print:{id}] size payload tag_ids={ids} size_keys={keys} size_values={values} matched={matched}', [
                'id' => $requestId,
                'ids' => json_encode(array_values($selectedIds)),
                'keys' => json_encode(array_keys($sizeMap)),
                'values' => json_encode($sizeMap),
                'matched' => json_encode($matchedSizes),
            ]);

            $missingSizeIds = array_values(array_filter($selectedIds, static fn ($id): bool => ! array_key_exists($id, $sizeMap) || trim((string) $sizeMap[$id]) === ''));
            if ($missingSizeIds !== []) {
                log_message('debug', '[print:{id}] validation rejected missing size ids={ids}', ['id' => $requestId, 'ids' => json_encode($missingSizeIds)]);
                return redirect()->back()->with('error', 'Pastikan produk sudah memilih ukuran template.');
            }
            $selectedSizes = array_values(array_unique(array_map(static fn ($size): string => strtolower(trim((string) $size)), $matchedSizes)));
            if (count($selectedSizes) > 1) {
                log_message('debug', '[print:{id}] validation rejected mixed sizes={sizes}', ['id' => $requestId, 'sizes' => json_encode($selectedSizes)]);
                return redirect()->back()->with('error', 'Tidak dapat mencetak beberapa ukuran template sekaligus. Silakan pilih produk dengan ukuran template yang sama.');
            }
            log_message('debug', '[print:{id}] size validation passed sizes={sizes}', ['id' => $requestId, 'sizes' => json_encode($selectedSizes)]);
            return null;
        };
        if (! $useMpdf && ($rejection = $validateSizes($selectedIds))) {
            return $rejection;
        }

        $model      = new PriceTagModel();
        $userId     = (int) session()->get('id');
        $importDate = date('Y-m-d'); // sesuai data yang sedang tampil di halaman list
        if ($importId > 0) {
            $history = (new ImportHistoryModel())->findVisibleImport(
                $importId,
                (string) session()->get('role'),
                session()->get('outlet_id') === null ? null : (int) session()->get('outlet_id')
            );
            if (! $history) {
                return redirect()->to('/import-history')->with('error', 'Data impor tidak ditemukan.');
            }
        }

        // Ambil seluruh produk terpilih dalam satu query, bukan satu query
        // untuk setiap produk. Setelah itu proses tetap mengikuti urutan ID
        // yang dikirim oleh form agar hasil cetak tidak berubah.
        $hasInvalidProductId = false;
        if ($useMpdf) {
            $validIds = [];
            foreach ($selectedIds as $id) {
                // price_tags.id is INT UNSIGNED and must also fit in a PHP integer.
                if ((! is_int($id) && (! is_string($id) || ! preg_match('/\A[1-9][0-9]*\z/', $id)))
                    || filter_var($id, FILTER_VALIDATE_INT, ['options' => [
                        'min_range' => 1,
                        'max_range' => min(PHP_INT_MAX, 4294967295),
                    ]]) === false) {
                    $hasInvalidProductId = true;
                    continue;
                }
                $validIds[] = (int) $id;
            }
            $selectedIds = array_values(array_unique($validIds));
        } else {
            $selectedIds = array_values(array_unique(array_filter(
                array_map('intval', $selectedIds),
                static fn (int $id): bool => $id > 0
            )));
        }

        $productsById = [];
        if ($selectedIds !== [] || ! $useMpdf) {
            $productQuery = $model->whereIn('id', $selectedIds);
            if ($importId > 0) {
                $productQuery->where('import_id', $importId);
            } else {
                $productQuery->where('uploaded_by', $userId)
                             ->where('import_date', $importDate);
            }
            foreach ($productQuery->findAll() as $product) {
                $productsById[(int) $product['id']] = $product;
            }
        }
        if ($rejection = $this->rejectInvalidPrintDiscounts($productsById)) {
            return $rejection;
        }
        $missingProductIds = array_values(array_diff($selectedIds, array_keys($productsById)));
        if ($useMpdf && ($hasInvalidProductId || $missingProductIds !== [])) {
            $message = $hasInvalidProductId
                ? 'Pencetakan dibatalkan karena terdapat ID produk yang tidak valid. Silakan muat ulang halaman dan pilih kembali produk yang akan dicetak.'
                : 'Satu atau beberapa produk yang dipilih sudah tidak tersedia. Silakan muat ulang halaman dan pilih kembali produk yang akan dicetak.';
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'code' => 'missing_print_product',
                    'message' => $message,
                ]);
            }
            return redirect()->back()->with('error', $message);
        }

        $business = $this->validatePrintBusiness($productsById, $sizeMap, $discountMode, $allvarMap, 'print-pdf', $warningConfirmationToken);
        if ($business instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $business;
        }
        $productsById = $business['effective_products'];

        if ($useMpdf && ($rejection = $validateSizes($selectedIds))) {
            return $rejection;
        }

        // Kelompokkan produk berdasarkan template yang sesuai dengan datanya.
        $groups = [];
        $mpdfGroups = [];
        $processedTemplateKeys = [];
        $processedProductIds = [];
        foreach ($selectedIds as $selectionOrder => $tagId) {
            $product = $productsById[$tagId] ?? null;
            if ($product === null) continue;

            $sku = (string) $product['sku_plu'];

            $size = (string) ($sizeMap[$tagId] ?? '');
            $allvar = isset($allvarMap[$tagId]) && $allvarMap[$tagId] === true;
            if (! in_array($size, ['kcl', 'tgg'], true)) {
                return redirect()->back()->with('error', 'Pastikan produk sudah memilih ukuran template.');
            }
            if ($size === 'tgg' && $allvar && (int) ($product['allocation_pcs'] ?? 0) > 0) {
                return redirect()->to('/import-history')->with(
                    'error',
                    'Produk dengan alokasi tidak dapat menggunakan template Tanggung - All Varian. '
                    . 'Silakan nonaktifkan All Varian atau pilih template Tanggung biasa.'
                );
            }

            // Untuk promo diskon tanpa harga promo dari Excel, hitung harga
            // promo otomatis agar tetap tercetak pada POP.
            $product['promo_price'] = $this->calculatePromoPrice($product);

            $templateKey = $this->templateKeyForProduct($product, $size, $allvar, (string) ($discountMode[$tagId] ?? 'auto'));
            $template = PriceTagTemplates::find($templateKey);
            if ($template === null) {
                if ($useMpdf) {
                    return redirect()->back()->with('error', 'Template produk tidak ditemukan untuk renderer mPDF.');
                }
                continue;
            }

            if ($useMpdf && ! in_array($templateKey, [
                'disc-reg-kcl',
                'disc-reg-kcl-allocation',
                'turun-harga-kcl',
                'turun-harga-kcl-allocation',
                'turun-harga-tgg',
                'turun-harga-tgg-allocation',
                'turun-harga-tgg-allvar',
                'disc-reg-tgg',
                'disc-reg-tgg-allocation',
                'disc-reg-tgg-allvar',
            ], true)) {
                return redirect()->back()->with('error', 'Template tersebut belum tersedia pada renderer mPDF.');
            }
            if ($useMpdf && (float) ($product['promo_price'] ?? 0) <= 0) {
                return redirect()->back()->with('error', 'Harga promo hasil perhitungan tidak valid untuk renderer mPDF.');
            }

            if ($useMpdf) {
                $mpdfGroups[$templateKey][] = [
                    'row' => $product,
                    'qty' => max(1, (int) ($qtyMap[$tagId] ?? 1)),
                    'order' => $selectionOrder,
                ];
                continue;
            }

            $groups[$templateKey][] = [
                'product_id'   => (int) $tagId,
                'sku'          => $sku,
                'qty'          => max(1, (int) ($qtyMap[$tagId] ?? 1)),
                'field_values' => DocxLabelMerger::buildFieldValues($product, $template['fields']),
            ];
            $processedTemplateKeys[] = $templateKey;
            $processedProductIds[] = (int) $tagId;
        }

        if ($useMpdf && empty($mpdfGroups)) {
            return redirect()->back()->with('error', 'Tidak ada produk yang memenuhi syarat renderer mPDF.');
        }
        if (! $useMpdf && empty($groups)) {
            return redirect()->to('/import-history')->with('error', 'Produk yang dipilih tidak ditemukan di database.');
        }

        $mergers = [];

        try {
            if ($useMpdf) {
                $contents = (new MpdfLibreTemplate())->render($mpdfGroups);
                $downloadDir = WRITEPATH . 'pricetag_downloads/';
                if (! is_dir($downloadDir) && ! mkdir($downloadDir, 0775, true) && ! is_dir($downloadDir)) {
                    throw new \RuntimeException('Folder penyimpanan PDF tidak dapat dibuat.');
                }

                $downloadToken = (new PdfDownloadCleanup())->withLock($downloadDir, function () use ($downloadDir, $contents, $userId): string {
                    $downloadToken = bin2hex(random_bytes(16));
                    $storedPdfPath = $downloadDir . $downloadToken . '.pdf';
                    if (file_put_contents($storedPdfPath, $contents, LOCK_EX) === false
                        || ! is_file($storedPdfPath)
                        || filesize($storedPdfPath) <= 0) {
                        throw new \RuntimeException('PDF mPDF tidak valid setelah penyimpanan.');
                    }

                    $metadata = json_encode([
                        'user_id' => $userId,
                        'expires_at' => time() + 3600,
                    ]);
                    if ($metadata === false || file_put_contents($downloadDir . $downloadToken . '.json', $metadata, LOCK_EX) !== strlen($metadata)) {
                        @unlink($storedPdfPath);
                        throw new \RuntimeException('Informasi PDF sementara tidak dapat disimpan.');
                    }
                    return $downloadToken;
                });

                return redirect()->to(site_url('print-pdf/' . $downloadToken));
            }

            $groupPdfs = [];
            $groupManifests = [];
            foreach ($groups as $templateKey => $items) {
                log_message('debug', '[print:{id}] DOCX group template={template} items={count}', ['id' => $requestId, 'template' => $templateKey, 'count' => count($items)]);
                $template = PriceTagTemplates::find($templateKey);
                $mergers[$templateKey] = new DocxLabelMerger($template['docx']);
                $groupResult = $mergers[$templateKey]->generateWithManifest($items);
                $groupPdfs[] = $groupResult['path'];
                $groupManifests[$templateKey] = $groupResult;
            }
            $groupedTemplateKeys = [];
            foreach ($groups as $templateKey => $items) {
                foreach ($items as $_item) {
                    $groupedTemplateKeys[] = $templateKey;
                }
            }
            $pdfPath = count($groupPdfs) > 1 && $processedTemplateKeys !== $groupedTemplateKeys
                ? $this->combinePdfsInOriginalOrder($groupManifests, $processedProductIds)
                : $this->combinePdfs($groupPdfs);
            log_message('debug', '[print:{id}] controller combine output={path} bytes={bytes}', ['id' => $requestId, 'path' => basename($pdfPath), 'bytes' => is_file($pdfPath) ? filesize($pdfPath) : 0]);

            // Simpan PDF di luar web root agar Chrome dapat mengambil ulang
            // file melalui GET saat pengguna menekan tombol unduh.
            $downloadDir = WRITEPATH . 'pricetag_downloads/';
            if (! is_dir($downloadDir) && ! mkdir($downloadDir, 0775, true) && ! is_dir($downloadDir)) {
                throw new \RuntimeException('Folder penyimpanan PDF tidak dapat dibuat.');
            }

            $downloadToken = bin2hex(random_bytes(16));
            $storedPdfPath = $downloadDir . $downloadToken . '.pdf';
            if (! copy($pdfPath, $storedPdfPath)) {
                throw new \RuntimeException('PDF sementara tidak dapat disimpan.');
            }
            if (! is_file($storedPdfPath) || filesize($storedPdfPath) <= 0) throw new \RuntimeException('PDF final tidak valid setelah penyimpanan.');

            $expiresAt = time() + 3600;
            foreach (glob($downloadDir . '*.json') ?: [] as $metadataPath) {
                $metadata = json_decode((string) @file_get_contents($metadataPath), true);
                if (! is_array($metadata) || ($metadata['expires_at'] ?? 0) < time()) {
                    @unlink($metadataPath);
                    @unlink($downloadDir . basename($metadataPath, '.json') . '.pdf');
                }
            }

            $metadataPath = $downloadDir . $downloadToken . '.json';
            if (file_put_contents($metadataPath, json_encode([
                'user_id' => $userId,
                'expires_at' => $expiresAt,
            ]), LOCK_EX) === false) {
                @unlink($storedPdfPath);
                throw new \RuntimeException('Informasi PDF sementara tidak dapat disimpan.');
            }

            return redirect()->to(site_url('print-pdf/' . $downloadToken));
        } catch (\Throwable $e) {
            log_message('error', '[print:{id}] PrintPdf failed: {message} at {file}:{line}', ['id' => $requestId, 'message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
            return redirect()->to('/import-history')->with('error', 'Gagal membuat PDF. Silakan periksa pilihan template dan coba lagi.');
        } finally {
            foreach ($mergers as $merger) {
                $merger->cleanup();
            }
        }
    }

    private function templateKeyForProduct(array $product, string $size, bool $allvar, string $discountMode = 'auto'): string
    {
        $discount = (float) ($product['discount_percent'] ?? 0);
        $program = ($discount > 0 && ($discount >= 10 || $discountMode === 'show'))
            ? 'disc-reg'
            : 'turun-harga';
        $allocation = (int) ($product['allocation_pcs'] ?? 0) > 0;

        if ($size === 'tgg') {
            if ($allvar && ! $allocation) {
                return $program . '-tgg-allvar';
            }

            return $program . '-tgg' . ($allocation ? '-allocation' : '');
        }

        return $program . '-kcl' . ($allocation ? '-allocation' : '');
    }

    private function calculatePromoPrice(array $product): ?int
    {
        $normalPrice = (float) ($product['normal_price'] ?? 0);
        $discount    = (float) ($product['discount_percent'] ?? 0);
        $promoPrice  = (float) ($product['promo_price'] ?? 0);

        if ($promoPrice > 0 || $normalPrice <= 0 || $discount <= 0) {
            return $promoPrice > 0 ? (int) round($promoPrice) : null;
        }

        return (int) round($normalPrice * (1 - ($discount / 100)));
    }

    private function combinePdfs(array $pdfPaths): string
    {
        if (count($pdfPaths) === 1) {
            return $pdfPaths[0];
        }

        $outputPath = WRITEPATH . 'pricetag_tmp/combined_' . bin2hex(random_bytes(8)) . '.pdf';
        $files = array_map('escapeshellarg', $pdfPaths);
        $command = sprintf(
            '"%s" %s cat output %s 2>&1',
            'C:\\Program Files (x86)\\PDFtk Server\\bin\\pdftk.exe',
            implode(' ', $files),
            escapeshellarg($outputPath)
        );

        exec($command, $output, $returnCode);
        if ($returnCode !== 0 || ! is_file($outputPath)) {
            throw new \RuntimeException('Gagal menggabungkan hasil PDF.');
        }

        return $outputPath;
    }

    private function combinePdfsInOriginalOrder(array $groupManifests, array $processedProductIds): string
    {
        $handles = [];
        $handleByTemplate = [];
        foreach (array_keys($groupManifests) as $index => $templateKey) {
            $handle = chr(ord('A') + $index);
            $handleByTemplate[$templateKey] = $handle;
            $handles[] = $handle . '=' . escapeshellarg($groupManifests[$templateKey]['path']);
        }

        $ranges = [];
        $positions = [];
        foreach ($groupManifests as $templateKey => $groupResult) {
            foreach ($groupResult['pages'] as $page) {
                $positions[(int) $page['product_id']] = [
                    'handle' => $handleByTemplate[$templateKey],
                    'start' => (int) $page['start'],
                    'end' => (int) $page['end'],
                ];
            }
        }
        foreach ($processedProductIds as $productId) {
            $page = $positions[(int) $productId] ?? null;
            if ($page === null) {
                throw new \RuntimeException('Pemetaan halaman PDF tidak lengkap.');
            }
            $ranges[] = $page['handle'] . $page['start'] . ($page['end'] > $page['start'] ? '-' . $page['end'] : '');
        }

        $outputPath = WRITEPATH . 'pricetag_tmp/reordered_' . bin2hex(random_bytes(8)) . '.pdf';
        $command = sprintf(
            '"%s" %s cat %s output %s 2>&1',
            'C:\\Program Files (x86)\\PDFtk Server\\bin\\pdftk.exe',
            implode(' ', $handles),
            implode(' ', $ranges),
            escapeshellarg($outputPath)
        );
        exec($command, $output, $returnCode);
        if ($returnCode !== 0 || ! is_file($outputPath) || filesize($outputPath) <= 0) {
            throw new \RuntimeException('Gagal menyusun ulang halaman PDF.');
        }
        return $outputPath;
    }

    public function download(string $token)
    {
        if (! preg_match('/^[a-f0-9]{32}$/', $token)) {
            return $this->response->setStatusCode(404);
        }

        $downloadDir = WRITEPATH . 'pricetag_downloads/';
        $metadataPath = $downloadDir . $token . '.json';
        $pdfPath = $downloadDir . $token . '.pdf';
        $body = (new PdfDownloadCleanup())->withLock($downloadDir, function () use ($metadataPath, $pdfPath): ?string {
            $metadata = is_file($metadataPath)
                ? json_decode((string) file_get_contents($metadataPath), true)
                : null;
            if (! is_array($metadata)
                || (int) ($metadata['expires_at'] ?? 0) < time()
                || (int) ($metadata['user_id'] ?? 0) !== (int) session()->get('id')
                || ! is_file($pdfPath)) {
                return null;
            }
            return (string) file_get_contents($pdfPath);
        });

        if ($body === null) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="pop-price-tag.pdf"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($body);
    }
}
