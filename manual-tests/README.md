# Manual Tests Folder

## Tujuan Folder Ini

Folder ini berisi file-file test manual yang digunakan selama proses pengembangan dan debugging API Receipt. File-file ini dipindahkan dari root directory untuk menjaga struktur proyek Laravel tetap bersih dan terorganisir.

## Daftar File

- `test_receipt_api.php` - Script test manual untuk API Receipt yang lengkap
- `test_receipt_api_simple.php` - Script test manual yang lebih sederhana
- `test-receipt.pdf` - File PDF contoh untuk test download
- `test-upload.pdf` - File PDF contoh untuk test upload
- `test_download.pdf` - File PDF hasil test download
- `receipt_api_test_results_*.json` - Hasil test manual dalam format JSON

## Cara Menjalankan Test Manual (Jika Masih Diperlukan)

1. Pastikan server Laravel sudah berjalan:
   ```bash
   cd pos-be
   php artisan serve --host=0.0.0.0 --port=8000
   ```

2. Jalankan script test manual dari root directory pos-be:
   ```bash
   php manual-tests/test_receipt_api.php
   ```

   atau
   
   ```bash
   php manual-tests/test_receipt_api_simple.php
   ```

## Catatan Penting

- **Test yang direkomendasikan**: Gunakan PHPUnit test yang terletak di `tests/Feature/Api/ReceiptApiTest.php`
- Test manual ini hanya untuk referensi dan debugging jika diperlukan
- Test otomatis dengan PHPUnit lebih reliable dan maintainable
- Hasil test otomatis lebih konsisten dan dapat diintegrasikan dengan CI/CD

## Alasan Pemindahan File

1. **Kebersihan Struktur**: Mengikuti best practice Laravel dengan tidak mencemari root directory
2. **Organisasi**: Semua file test manual terpusat di satu lokasi
3. **Pemeliharaan**: Memudahkan dalam mengelola dan membersihkan file test yang tidak lagi diperlukan
4. **Kolaborasi**: Tim developer dapat dengan mudah menemukan dan memahami tujuan file-file ini

## Kriteria untuk File di Folder Ini

- File test manual yang tidak termasuk dalam suite test otomatis
- File sementara untuk debugging
- File hasil test yang perlu disimpan untuk dokumentasi
- File contoh untuk keperluan test manual

---
*Folder ini dibuat pada 5 Desember 2025 untuk mengorganisir file-file test manual.*