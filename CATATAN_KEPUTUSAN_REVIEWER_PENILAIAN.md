# Catatan Keputusan — Halaman Reviewer Penilaian Dinamis

**Tanggal:** 30 November 2026  
**Sumber:** permintaan user dan penugasan QA Reviewer di channel `Sistem Akreditasi`.  
**Status:** keputusan dicatat; pengerjaan backend dan frontend berjalan sesuai delegasi.

## Keputusan

Halaman `reviewer/penilaian/{projectId}` tidak memakai daftar indikator dummy. Daftar indikator diambil dari API berdasarkan `project_id` melalui endpoint:

`GET /api/v1/projects/{projectId}/indicators`

Frontend merender halaman secara dinamis dari respons endpoint tersebut, termasuk kondisi loading, error, dan empty state.

## Delegasi QA Reviewer

- **Backend Developer:** menyiapkan endpoint indikator per project beserta test kontrak; tidak mengubah frontend.
- **Frontend Developer:** membuat halaman dinamis memakai endpoint tersebut; tidak mengubah API.
- **Documenter:** mencatat keputusan dan delegasi ini.

## Kontrak endpoint (dari laporan Backend Developer)

- Method dan path: `GET /api/v1/projects/{projectId}/indicators`, memakai Bearer token.
- Role yang diizinkan: administrator, kaprodi, reviewer, dan dosen.
- Respons `200` memuat `data.id_project`, `data.id_instrumen` (boleh null), `data.total`, dan `data.indikator[]`.
- Tiap indikator memuat `id`, `id_indikator`, `kode_indikator`, `kode_butir`, `deskripsi_indikator`, `elemen_penilaian`, `label`, `bobot`, `urutan_butir`, `kategori_automasi`, `mode_skoring`, `syarat_unggul`, `sumber_data[]`, `endpoint[]`, informasi subkriteria dan kriteria, `jumlah_aspek`, serta `jumlah_rubrik`.
- Urutan indikator: `urutan_butir`, lalu `kode_butir`, lalu `kode_indikator`.
- Tanpa instrumen atau indikator: `200` dengan `total=0` dan array kosong. Project tidak ada: `404`. Role tanpa akses: `403`.

## Status akhir

- Backend: endpoint indikator per project dan kontrak perhitungan per indikator selesai; test API penuh lulus.
- Frontend: halaman reviewer dan Pengaturan Narasi memakai endpoint tersebut; tidak ada rumus generik atau data rekaan.
- Perubahan API telah di-commit dan di-push ke `origin/main` agar CI/CD dan frontend dapat memakainya.
- Catatan ini hanya dokumentasi keputusan dan tidak mengubah kode project.
