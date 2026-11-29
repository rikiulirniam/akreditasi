# Perbaikan yang Dibutuhkan API Akademik

Dokumen ini menjadi daftar pekerjaan untuk API Akademik agar dapat digunakan oleh API Akreditasi.

## Prioritas wajib

### 1. Tambahkan endpoint tracer study

```text
GET /api/tracer-study
```

Minimal menyediakan `id_mahasiswa`, `masa_tunggu_bulan`, `status_bekerja`, `kesesuaian_bidang`, `jenis_pekerjaan`, `tahun_lulus`, dan evidence.

### 2. Tambahkan endpoint ringkasan lulusan

```text
GET /api/lulusan/summary?id_prodi={id}&tahun={tahun}
```

Response minimal: total lulusan, rata-rata masa tunggu, persentase bekerja, persentase sesuai bidang, dan persentase lulus tepat waktu.

### 3. Tambahkan endpoint ringkasan prestasi

```text
GET /api/prestasi-mahasiswa/summary?id_prodi={id}&tahun={tahun}
```

Pisahkan prestasi lokal, nasional, dan internasional.

## Konsistensi teknis

- Semua endpoint menerima `id_prodi`, `tahun`, `page`, dan `per_page`.
- Semua response menggunakan format `success`, `code`, `message`, `data`, dan `meta`.
- `meta` berisi `total`, `current_page`, `last_page`, dan `source`.
- Field tanggal dan angka menggunakan format yang konsisten.
- Data tidak tersedia dikembalikan sebagai `null`, bukan angka buatan.
- Sertakan evidence apabila data berasal dari dokumen pendukung.

## Kebutuhan akreditasi

- Jumlah mahasiswa aktif per prodi.
- Jumlah lulusan per tahun.
- Masa tunggu kerja.
- Kesesuaian bidang kerja.
- Prestasi berdasarkan tingkat dan tahun.
- Mata kuliah berdasarkan prodi dan kurikulum aktif.
