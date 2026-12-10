# Design Doc: JSON Print Payload & Data Integrity

## Intent

Memigrasikan payload pencetakan POP One dari FormData ke raw JSON dan menambahkan shared parser, validator, serta normalizer untuk dua endpoint aktif: `print-pdf` dan `print-mpdf`.

Tujuannya adalah mencegah pencetakan parsial akibat request kosong, terpotong, tidak lengkap, duplikat, atau berisi produk yang tidak dapat diakses, sambil mempertahankan renderer dan perilaku bisnis existing.

## Scope dan batasan

Termasuk:

- Form `formCetak` pada `app/Views/pricetag/index.php`.
- `PrintPdf` dan `PrintMpdf`.
- Shared parser/validator baru.
- Normalisasi JSON ke struktur internal existing.
- Error response untuk kegagalan struktur dan integritas request.
- Regression testing seluruh ukuran dan variasi aktif.

Tidak termasuk:

- Standardisasi aturan bisnis template dan notifikasi detail Kelompok 2.
- Perubahan renderer, layout, font, background, database, route, dependency, token PDF, scheduled cleanup, atau konfigurasi server.
- Perubahan FormData pada update produk, update ukuran template, dan status cetak.
- Implementasi DOCX.

## Kontrak JSON

Request pencetakan menggunakan `Content-Type: application/json`:

```json
{
  "import_id": 53,
  "expected_product_count": 1,
  "products": [
    {
      "id": 101,
      "size": "tgg",
      "qty": 2,
      "discount_mode": "auto",
      "allvar": false
    }
  ],
  "vegetable_pairs": []
}
```

Tipe dan batas struktur:

- `import_id`: integer positif atau `null`, mengikuti konteks existing.
- `expected_product_count`: integer positif.
- Nilai `expected_product_count` menghitung jumlah produk terpilih, bukan jumlah POP; nilainya diambil dari state final popup preview sebelum array `products` disusun dan tidak dihitung ulang dari array hasil serialisasi.
- `products`: array tidak kosong dan terurut sesuai popup preview.
- `products[].id`: integer positif, unik, dan aman terhadap overflow ID database.
- `products[].size`: string kode ukuran existing.
- `products[].qty`: integer positif.
- `products[].discount_mode`: hanya `auto` atau `show`.
- `products[].allvar`: boolean eksplisit, selalu dikirim frontend.
- `vegetable_pairs`: array, termasuk array kosong jika tidak ada pasangan.
- `vegetable_pairs[].top_id` dan `bottom_id`: integer positif.
- `vegetable_pairs[].qty`: integer positif.

Harga, nama, SKU, promo, diskon, periode, alokasi, ownership, dan scope akses tidak dipercaya dari request; data tersebut tetap berasal dari database dan validasi server existing.

## Parser, validator, dan normalisasi

Shared library, misalnya `app/Libraries/PrintRequestValidator.php`, menangani tiga tahap:

1. Parser membaca body melalui mekanisme JSON CodeIgniter 4. Body kosong, malformed, root array, dan root non-object ditolak.
2. Validator memeriksa tipe, field wajib, count, duplicate ID, ukuran, qty, mode, boolean All Varian, pairing, dan integritas daftar produk.
3. Normalizer menghasilkan struktur yang dipakai controller existing:

   - `tag_ids`
   - `qty[id]`
   - `size[id]`
   - `discount_mode[id]`
   - `allvar[id]`
   - `vegetable_pairs`
   - `import_id`

Validator tidak mengambil alih aturan bisnis template. Setelah normalisasi, controller tetap menjalankan validasi akses produk, promo, diskon, periode, alokasi, renderer selection, dan aturan khusus yang sudah ada.

## Pemisahan validasi

Validasi struktur request bersifat umum untuk kedua endpoint. Validasi bisnis tetap berada pada jalur controller/library existing.

Validasi umum mencakup:

- Content-Type dan JSON valid.
- Root object, body tidak kosong, dan struktur array/object.
- Required fields dan tipe tanpa coercion longgar.
- Expected count terhadap jumlah produk aktif yang dikirim.
- Duplicate ID, ID invalid, produk kosong, dan produk hilang.
- Ukuran campuran serta konsistensi endpoint.
- Kelengkapan field kondisional.

Aturan yang berbeda antar-template tetap dipertahankan. Design ini tidak mewajibkan kolom database yang hanya relevan untuk template tertentu dan tidak mengubah nilai `null`, kosong, atau opsional menjadi nilai lain.

## All Varian dan Vegetable Tanggung

`allvar` selalu dikirim sebagai boolean eksplisit. Pemeriksaan yang hanya membutuhkan struktur request dilakukan oleh shared validator. Pemeriksaan yang membutuhkan data produk, termasuk konflik All Varian dan allocation, dilakukan setelah produk ditemukan dan scope aksesnya tervalidasi. Aturan existing tetap dipertahankan.

Setiap pairing Vegetable Tanggung harus:

- Memiliki top ID, bottom ID, dan qty.
- Menggunakan dua ID berbeda.
- Menggunakan ID yang terdapat dalam `products`.
- Tidak menggunakan ID lebih dari satu kali.
- Memenuhi ukuran dan persyaratan pairing existing.
- Mempertahankan urutan top/bottom serta qty pasangan dari popup.

Pairing invalid menolak seluruh batch; produk pasangan tidak diubah menjadi cetakan single secara otomatis.

## Atomic rejection

Semua validasi request dan validasi keberadaan/scope produk harus selesai sebelum rendering, penulisan PDF, metadata, atau penerbitan token.

Jika satu produk atau satu field tidak valid, seluruh batch ditolak. Tidak ada default backend untuk menggantikan field request wajib yang hilang.

## Error response dan frontend

Error baru menggunakan JSON konsisten:

```json
{
  "success": false,
  "code": "incomplete_print_payload",
  "message": "Data pencetakan tidak lengkap.",
  "details": []
}
```

Kode dan status:

- `415 unsupported_print_payload`
- `400 invalid_print_payload`
- `422 empty_selection`
- `422 incomplete_print_payload`
- `422 invalid_print_field`
- `422 duplicate_print_product`
- `422 missing_print_product`
- `422 invalid_template_selection`
- `422 invalid_allvar_selection`
- `422 invalid_vegetable_pair`

`invalid_print_discount` dan `conflicting_print_promotion` dipertahankan beserta prioritas validasinya.

Frontend hanya mengubah payload `formCetak` menjadi `JSON.stringify()`, menambahkan `Content-Type`, dan menangani status 400/415/422. Loading overlay, pencegahan submit ganda, redirect token, pembukaan PDF, dan reset state tetap dipertahankan.

Tidak ada fallback FormData pada endpoint pencetakan. Backend mengembalikan HTTP 415 dengan pesan yang meminta reload untuk request FormData lama. Frontend versi lama belum tentu dapat menampilkan pesan tersebut; kompatibilitas notifikasinya hanya dapat dinyatakan setelah runtime testing.

## Regression testing

Automated dan runtime test mencakup kedua endpoint untuk:

- JSON valid, kosong, malformed, terpotong, root salah, dan Content-Type salah.
- Count mismatch, duplicate/invalid/missing/out-of-scope ID.
- Field wajib hilang, qty invalid/overflow, mode invalid, dan `allvar` non-boolean.
- Ukuran campuran, endpoint mismatch, All Varian invalid, dan seluruh variasi pairing.
- Konflik promo/diskon serta diskon invalid melalui validator existing.
- Jaminan renderer, file PDF, dan token tidak dibuat saat validasi gagal.

Regression valid mencakup sepuluh ukuran aktif: Tanggung, Kecil, A4, A5, Segitiga, Segitiga Kecil, Butcher, Vegetable, Vegetable Tanggung, dan Pricetag, termasuk variasi Turun Harga, Diskon, Diskon Only, Special Price, Reguler, Allocation, All Varian, Vegetable single/pairing, null/opsional, diskon 1–9% auto/show, qty lebih dari satu, urutan produk, dan SKU/PLU yang sama.

Pengujian akan membedakan hasil static inspection, automated test, HTTP/runtime test, dan browser test. Batas operasional jumlah produk, total qty POP, dan perlindungan resource server masih memerlukan capacity testing sebelum production. Tidak ditetapkan batas bisnis baru secara arbitrer; nilai numerik harus tetap ditolak bila tipe/rentang integer tidak aman. Pengujian yang tidak dapat dijalankan karena keterbatasan environment akan dilaporkan sebagai blocker, bukan dianggap lulus.

## Keputusan implementasi

Pendekatan yang dipilih adalah:

`raw JSON → shared parser/validator → normalisasi struktur internal → controller existing → renderer existing`

Pendekatan ini meminimalkan perubahan pada jalur pencetakan, mengurangi ketergantungan pada `max_input_vars`, dan menyediakan kontrak payload yang dapat digunakan kembali oleh fitur DOCX di masa depan tanpa mengimplementasikan fitur tersebut sekarang.
