# Kelompok 2A — Spesifikasi Final Validasi dan Notifikasi POP One

## Status dan ruang lingkup

Dokumen ini memfinalkan aturan bisnis, urutan validasi, kontrak respons, notifikasi, dan rencana pengujian untuk Kelompok 2A. Implementasi belum termasuk dalam tahap ini.

Tetap dipertahankan: request integrity Kelompok 1, authorization scope, urutan produk, qty, All Varian, pairing Vegetable Tanggung, token download, scheduled cleanup, renderer, layout, font, background, route, serta fitur FormData selain pencetakan.

VAL-01 (Segitiga Diskon Only), VAL-02 (A4 Diskon Only), dan VAL-03 (Vegetable menerima persentase diskon) diselesaikan dalam scope ini. Capacity testing dan kesiapan production tetap di luar scope.

## Matriks final 27 variasi

Kode field: `W` wajib, `O` opsional, `N` tidak digunakan/diabaikan, `D` dilarang aktif. `P` berarti perhitungan/klasifikasi mengikuti aturan pada kolom program.

| Ukuran | Variasi | Program dan klasifikasi | SKU/PLU | Nama | Varian | Normal | Promo | Diskon | Awal | Akhir | Alokasi |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Tanggung | Turun Harga Reguler | promo nominal atau hasil diskon | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | O |
| Tanggung | Turun Harga Allocation | promo nominal atau hasil diskon | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | O+ |
| Tanggung | Turun Harga All Varian | promo nominal atau hasil diskon | O | W | O | W+ | W+ | O/aktif | N | W | D |
| Tanggung | Diskon Reguler | diskon | W jika ditampilkan | W | O | W+ | D | W | N | W | O |
| Tanggung | Diskon Allocation | diskon | W jika ditampilkan | W | O | W+ | D | W | N | W | O+ |
| Tanggung | Diskon All Varian | diskon | O | W | O | W+ | D | W | N | W | D |
| Kecil | Turun Harga Reguler | promo nominal atau hasil diskon | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | O |
| Kecil | Turun Harga Allocation | promo nominal atau hasil diskon | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | O+ |
| Kecil | Diskon Reguler | diskon | W jika ditampilkan | W | O | W+ | D | W | N | W | O |
| Kecil | Diskon Allocation | diskon | W jika ditampilkan | W | O | W+ | D | W | N | W | O+ |
| A4 | Turun Harga Reguler | nominal promo | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | O |
| A4 | Turun Harga Allocation | nominal promo | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | O+ |
| A4 | Diskon Reguler | diskon | W jika ditampilkan | W | O | W+ | D | W | O+ | W | O |
| A4 | Diskon Allocation | diskon | W jika ditampilkan | W | O | W+ | D | W | O+ | W | O+ |
| A5 | Turun Harga | nominal atau hasil diskon | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | D |
| A5 | Diskon | diskon, alokasi opsional | O | W | O | W+ | D | W | N | W | O/O+ |
| A5 | Diskon Only | diskon only | O | W | O | O (kosong/nol) | O (kosong/nol) | W | N | N | D |
| Segitiga | Turun Harga | nominal atau hasil diskon | W jika ditampilkan | W | O | W+ | W+ | O/aktif | N | W | O |
| Segitiga | Diskon | diskon | W jika ditampilkan | W | O | W+ | D | W | N | W | O |
| Segitiga | Special Price | normal positif, tanpa promo/diskon | W jika ditampilkan | W | O | W+ | O (kosong/nol) | O (kosong/nol) | N | N | D |
| Segitiga Kecil | Turun Harga | nominal promo | W jika ditampilkan | W | O | W+ | W+ | D | N | W | O |
| Segitiga Kecil | Diskon | diskon | W jika ditampilkan | W | O | W+ | D | W | N | W | O |
| Butcher | Reguler | harga normal | W jika ditampilkan | W | O | W+ | D | D | N | N | D |
| Vegetable | Reguler | promo nominal langsung | W jika ditampilkan | W | O | W+ | W+ | D | N | N | D |
| Vegetable Tanggung | Single | harga normal | W | W | O | W+ | D | D | N | N | D |
| Vegetable Tanggung | Paired | harga normal dua produk | W | W | O | W+ | D | D | N | N | D |
| Pricetag | Reguler | harga existing | W jika ditampilkan | W | O | W+ | D | D | N | N | D |

Catatan: `W+` berarti wajib positif; `O+` berarti opsional tetapi jika aktif wajib bilangan bulat positif. Matriks mengikuti 27 variasi aktif yang disepakati; Allocation pada Segitiga Kecil bukan variasi terpisah dalam scope ini.

## Aturan field

- Nama produk wajib pada semua variasi; kosong atau whitespace ditolak.
- Varian selalu opsional. Peringatan nonblocking berlaku pada 15 variasi: empat Kecil, empat A4, A5 Diskon dan Diskon Only, tiga Segitiga, serta dua Segitiga Kecil.
- SKU/PLU wajib hanya ketika renderer menampilkannya. Pada Tanggung TH All Varian, Tanggung Diskon All Varian, A5 Diskon Only, dan A5 Diskon biasa, SKU/PLU opsional. Nilai pada variasi yang tidak menggunakannya diabaikan. Validasi numerik Segitiga Kecil dipertahankan.
- Awal periode opsional. Hanya A4 Diskon Reguler dan A4 Diskon Allocation yang menggunakannya. Pada A4 Turun Harga Reguler/Allocation dan Kecil Diskon Allocation awal periode diabaikan. Jika kosong, hanya akhir periode ditampilkan; jika terisi harus valid dan tidak boleh melebihi akhir periode. Nilai awal yang sama dengan akhir diperbolehkan.
- Akhir periode wajib dan valid pada 20 variasi: seluruh Tanggung, Kecil, A4, Segitiga Kecil, A5 Turun Harga/Diskon, serta Segitiga Turun Harga/Diskon. Pada tujuh variasi lain, field tidak digunakan dan boleh kosong/terisi.
- Akhir periode yang sudah lewat menghasilkan peringatan nonblocking; tanggal operasional hari ini masih berlaku.
- Harga normal positif wajib pada 26 variasi, kecuali A5 Diskon Only yang menerima kosong/nol. Nilai negatif selalu ditolak. Vegetable Tanggung Paired memerlukan harga normal positif pada kedua produk.
- Harga promo negatif ditolak. Promo aktif harus lebih rendah dari normal. Promo dan diskon aktif bersamaan ditolak. Vegetable hanya menerima promo nominal langsung; tidak ada perhitungan diskon otomatis untuk Vegetable. A4 Turun Harga selalu menggunakan promo nominal langsung; diskon aktif pada A4 diklasifikasikan sebagai variasi Diskon. Segitiga Special Price menerima promo kosong/nol. Segitiga Kecil Turun Harga memakai promo nominal positif dan diskon tidak aktif.
- Diskon kosong/nol tidak aktif. Diskon aktif harus integer 1–99 dan tetap menggunakan `DiscountValidator` existing. Diskon aktif dilarang pada Butcher, Vegetable, Vegetable Tanggung, dan Pricetag. Persentase aktif pada Segitiga Kecil memilih variasi Diskon; tidak mengubahnya menjadi Turun Harga.
- Tanggung, Kecil, A5, dan Segitiga mempertahankan pilihan `auto`/`show` untuk diskon 1–9% bila template mendukung dan harga normal positif. A4 dan Segitiga Kecil tetap memakai variasi Diskon untuk 1–99%. A5 Diskon Only tidak menawarkan Turun Harga.
- Alokasi kosong/nol tidak aktif; aktif harus integer positif. Pecahan, negatif, dan alokasi pada variasi yang tidak menampilkannya ditolak. Pada Tanggung, Kecil, dan A4, alokasi kosong/nol mengklasifikasikan Reguler dan alokasi positif mengklasifikasikan Allocation; tidak ada Reguler dengan alokasi aktif. A5 Diskon biasa menerima alokasi opsional. All Varian dan alokasi aktif tidak boleh bersamaan.

### Nilai harga

Validasi membedakan tiga nilai: `raw_promo_price` dari database, `raw_discount_percent` dari database, dan `effective_promo_price` yang diteruskan ke renderer. Konflik antara raw promo aktif dan raw discount aktif diperiksa lebih dahulu. Program Diskon melarang raw promo aktif, tetapi tetap dapat membutuhkan effective promo hasil perhitungan apabila desain menampilkan harga promo. Konversi diskon 1–9% menjadi harga promo hanya berlaku pada template yang mendukung Turun Harga. Hasil perhitungan divalidasi sebelum diteruskan ke renderer dan tidak ditulis balik ke database.

## Urutan pemrosesan

1. Parse dan validasi request JSON Kelompok 1.
2. Validasi content-type, struktur, count, tipe, duplikasi, endpoint, dan atomicity.
3. Ambil produk berdasarkan ID/import dan validasi scope akses. Jangan membocorkan produk di luar scope.
4. Jalankan pemeriksaan yang membutuhkan data produk: field database, promo/diskon, All Varian vs allocation, pairing, dan akses.
5. Klasifikasikan variasi hanya setelah data cukup. Jangan mengarang klasifikasi jika data belum lengkap.
6. Jalankan perhitungan harga yang diizinkan, validasi hasilnya, lalu teruskan nilai final ke renderer. Jangan mengubah database.
7. Kumpulkan seluruh error bisnis yang aman untuk ditampilkan. Jika ada error, tolak batch sebelum renderer/token/file.
8. Jika hanya ada warning, tampilkan popup gabungan dengan Periksa Kembali dan Tetap Cetak.
9. Pada konfirmasi Tetap Cetak, validasi backend diulang sebelum rendering.

## Kontrak respons

Penolakan mempertahankan bentuk JSON Kelompok 1:

```json
{
  "success": false,
  "code": "invalid_print_business_rules",
  "message": "Periksa data produk sebelum mencetak.",
  "products": [
    {
      "id": 101,
      "name": "Nama Produk",
      "plu": "12345",
      "template": "Kecil Turun Harga",
      "problems": ["Akhir periode wajib diisi dan harus berupa tanggal valid."],
      "solutions": ["Isi akhir periode sebelum mencetak."]
    }
  ],
  "summary": {"selected": 2, "valid": 1, "invalid": 1}
}
```

Kode lama dan prioritasnya tetap dipertahankan untuk request integrity, akses produk, `invalid_print_discount`, dan `conflicting_print_promotion`. Kode bisnis baru harus spesifik tanpa menggantikan error yang lebih awal. Respons tidak boleh memuat stack trace, query, path server, atau data produk di luar scope.

Warning menggunakan HTTP `409 Conflict` dan code `print_warning_confirmation_required`. Respons ini dikirim sebelum renderer, file, metadata, atau token dan tidak dianggap sebagai keberhasilan PDF:

```json
{
  "success": false,
  "code": "print_warning_confirmation_required",
  "message": "Beberapa peringatan perlu dikonfirmasi sebelum mencetak.",
  "warnings": [
    {"id": 101, "name": "Nama Produk", "template": "A4 Diskon", "code": "empty_variant", "message": "Varian kosong."}
  ],
  "warning_confirmation": {"token": "opaque-server-issued-token", "expires_at": "2026-12-11T12:00:00Z", "fingerprint": "opaque-payload-fingerprint"}
}
```

Frontend mengirim ulang request yang sama dengan root field `warning_confirmation_token`. Backend memverifikasi token melalui signature/server-side state yang terikat pada user, scope, import, ID dan urutan, qty, ukuran, discount mode, All Varian, pairing, kondisi warning, fingerprint payload, dan masa berlaku. Boolean frontend saja tidak cukup. Perubahan data atau pilihan menghasilkan fingerprint berbeda; token ditolak dan warning baru harus dikonfirmasi.

## Notifikasi frontend

Frontend mempertahankan preview, produk, qty, urutan, All Varian, mode diskon, pairing, dan fitur hapus ketika ditolak atau memilih Periksa Kembali. Loading dikembalikan normal. Penolakan diprioritaskan atas warning. Warning digabung dalam satu popup dengan tombol Periksa Kembali dan Tetap Cetak. Perubahan data setelah pemeriksaan membatalkan konfirmasi dan memicu validasi ulang.

Pesan teknis membedakan request, akses, koneksi, renderer, download, dan token kedaluwarsa; detail teknis dicatat di log, bukan dikirim ke user.

## Pengujian dan acceptance criteria

Acceptance minimum:

1. Semua 27 variasi memiliki test positif untuk field valid dan test negatif untuk field wajib/dilarang yang relevan.
2. Batch valid + invalid ditolak atomic sebelum renderer, file, metadata, atau token.
3. Cakupan mencakup empty/whitespace, null, nol, negatif, pecahan, overflow integer, diskon 1/9/10/99, promo+diskon konflik, periode terbalik/kedaluwarsa, alokasi, All Varian, pairing, scope akses, dan endpoint kedua.
4. Warning varian/periode tampil gabungan, dapat dibatalkan, dan konfirmasi stale tidak dapat digunakan setelah data berubah.
5. Regression Kelompok 1, VAL-01/02/03, download/token, scheduled cleanup, FormData fitur lain, dan seluruh template yang sudah lulus tetap lulus.
6. Hasil automated, isolated, HTTP, browser, dan static inspection dilaporkan terpisah.

## Keputusan yang masih perlu dikunci sebelum implementasi

- Tidak ada blocker bisnis dari koreksi F01–F18. Implementasi harus menggunakan HTTP 409, code `print_warning_confirmation_required`, dan `warning_confirmation_token` seperti di atas.
- Detail penyimpanan token konfirmasi (signed stateless atau server-side state) dapat mengikuti mekanisme aman existing selama seluruh binding dan expiry tetap dapat diverifikasi backend.

