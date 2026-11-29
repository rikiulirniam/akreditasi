# Perbaikan yang Dibutuhkan API Tridharma

Dokumen ini menjadi daftar pekerjaan untuk API Tridharma agar dapat digunakan oleh API Akreditasi.

## Prioritas wajib

### 1. Sediakan endpoint ringkasan

```text
GET /api/tridharma-summary?id_prodi={id}&tahun={tahun}
```

Ringkasan minimal berisi dosen, penelitian, PkM, publikasi, HKI, hibah, dan kerja sama.

### 2. Lengkapi relasi pendanaan

Setiap kegiatan perlu memiliki data pendanaan dengan field:

```text
id_kegiatan
sumber_dana
tingkat_dana
jenis_kegiatan
jumlah_dana
tahun
bukti_dokumen
```

Nilai `tingkat_dana` minimal: `internal`, `lokal`, `nasional`, dan `internasional`.

### 3. Bedakan jenis kegiatan

Pastikan kegiatan dapat dibedakan secara konsisten antara penelitian dan PkM melalui `id_jenis_kegiatan` serta nama jenis kegiatan.

## Publikasi dan HKI

- Bedakan publikasi internasional bereputasi, internasional, nasional terakreditasi, nasional, dan prosiding.
- Bedakan paten, hak cipta, desain industri, dan produk teknologi.
- Sediakan status terdaftar/tersertifikasi dan tautan evidence.

## Kerja sama

- Bedakan kerja sama pendidikan, penelitian, dan PkM.
- Sertakan tingkat kerja sama: lokal, nasional, atau internasional.
- Sertakan status aktif dan tanggal berlaku.
- Sertakan tautan dokumen kerja sama.

## Konsistensi teknis

- Semua endpoint menerima `id_prodi`, `tahun`, `page`, dan `per_page`.
- Semua response menggunakan format standar dengan `meta` pagination.
- Jangan mengembalikan data simulasi tanpa flag `is_simulation`.
- Pastikan data dapat diambil seluruh halaman, bukan hanya halaman pertama.
