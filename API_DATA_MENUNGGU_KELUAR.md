# Data API yang Masih Menunggu API Kelompok Lain

Dokumen ini mencatat data yang belum boleh dianggap final oleh API Akreditasi.
Data boleh menggunakan simulasi untuk demo, tetapi response wajib memiliki penanda `is_simulation: true`.

## API Akademik

- Endpoint tracer study belum tersedia.
- Ringkasan lulusan tersedia melalui `GET /api/lulusan/ringkasan`; API Akreditasi memakai endpoint ini dan hanya menandai pending bila respons gagal atau kosong.
- Ringkasan prestasi mahasiswa belum tersedia.
- Filter program studi dan tahun perlu dipastikan konsisten.
- Pagination perlu dipastikan dapat diambil sampai halaman terakhir.

## API Tridharma

- Endpoint `/api/tridharma-summary` belum tersedia.
- Relasi `pendanaan` pada kegiatan masih kosong.
- Data hibah lokal, nasional, dan internasional belum dapat dihitung secara resmi.
- Data kerja sama penelitian belum dibedakan dari kerja sama umum.
- Klasifikasi publikasi dan HKI perlu dikonfirmasi berdasarkan jenis luaran resmi.

## Dampak pada API Akreditasi

- Narasi menggunakan data simulasi bila data asli belum tersedia.
- Skor yang memakai data simulasi tidak boleh dianggap sebagai skor final.
- Evidence tetap wajib diunggah oleh PIC/Kaprodi ketika data resmi sudah tersedia.
- Data yang belum tersedia tetap ditampilkan dengan status `unavailable`.

## Kriteria penggantian simulasi

Data simulasi harus diganti ketika API sumber telah menyediakan:

1. endpoint resmi;
2. response terstandar;
3. filter prodi dan tahun;
4. pagination lengkap;
5. evidence atau tautan dokumen pendukung.
