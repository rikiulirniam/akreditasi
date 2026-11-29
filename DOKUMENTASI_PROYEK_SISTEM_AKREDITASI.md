# Dokumentasi Proyek Sistem Akreditasi LAM-INFOKOM 2.1 Sarjana

**Status dokumen:** Analisis dan spesifikasi selesai; implementasi sedang berjalan.  
**Tanggal penyusunan:** 29 November 2026.  
**Pembaca:** Tim teknis (backend, frontend, QA) dan dosen/pengelola program studi.  
**Lingkup:** Aplikasi fullstack Laravel untuk akreditasi program Sarjana berdasarkan instrumen LAM-INFOKOM 2.1.

> Dokumen ini menyatukan hasil analisis matriks penilaian, verifikasi API, keputusan desain, dan rencana implementasi yang dibuat tim. Angka yang tercantum berasal dari dokumen resmi dan hasil verifikasi yang tercatat di channel; contoh kalimat dan payload diberi label sebagai contoh, bukan data riil.

---

## 1. Ringkasan eksekutif

- Instrumen yang dipakai adalah **LAM-INFOKOM 2.1 untuk Program Sarjana**, bukan instrumen D4/Sarjana Terapan kustom (`active-static`).
- Instrumen terdiri atas **82 butir** dengan **total bobot 400**.
- Dari 82 butir, **17 butir memiliki sumber data API** dan **65 butir diisi manual** melalui unggahan bukti atau penilaian.
- Kalimat otomatis hasil API **dibekukan (snapshot) saat project dibuat** dan tidak dapat diubah oleh PIC; narasi PIC ditulis terpisah setelah kalimat tersebut.
- Seluruh endpoint memakai prefiks **`/api/v1`** secara konsisten.
- Data tanpa dukungan API tidak dijadikan angka resmi; sistem tidak memaksakan data atau menampilkan angka simulasi sebagai data akhir.

---

## 2. Tujuan dan ruang lingkup

Sistem ini membantu program studi menyiapkan lembar kerja akreditasi dengan cara:

1. Menarik data yang memang tersedia dari tiga API eksternal: Akademik, Tridharma, dan Akreditasi.
2. Mengubah data tersebut menjadi kalimat narasi otomatis yang tetap.
3. Menyediakan tempat bagi PIC/Kaprodi untuk menambah narasi dan bukti pendukung.
4. Menyajikan progres kelengkapan tiap indikator dan simulasi penilaian tanpa menulis skor secara otomatis ke project.

Yang **tidak** termasuk dalam ruang lingkup keputusan ini:

- Halaman *my assignment* untuk dosen PIC menjadi tanggung jawab Kelompok 2; tim hanya menyiapkan kontrak API dan datanya.
- Modul Kriteria 5 (tata pamong, keuangan, sarana dan prasarana) disajikan sebagai placeholder read-only karena tidak dikelola mitra.
- Data tracer study belum tersedia di API Akademik, sehingga diisi manual.

---

## 3. Sumber dan artefak kerja

| Sumber | Keterangan |
|---|---|
| `SARJANA_MATRIKS_PENILAIAN_LAM_INFOKOM.md` | Matriks penilaian resmi LAM-INFOKOM 2.1 Sarjana; sumber teks butir, deskriptor, dan syarat unggul. |
| `ANALISIS_MATRIKS_LAM_INFOKOM_DAN_API.csv` | Matriks kerja 82 butir hasil analisis dan verifikasi API; sudah diperbarui dengan koreksi field hasil pengecekan langsung. |
| `ANALISIS_MATRIKS_LAM_INFOKOM_DAN_API.md` | Dokumen analisis awal keterpenuhan data dan inventaris endpoint. |
| Dokumentasi API Akademik, Tridharma, Akreditasi | Sumber path dan skema field. Akreditasi memakai `/api/v1`; docs diambil dari `/docs?api-docs.json`. |
| `SPESIFIKASI_IMPLEMENTASI.md` | Spesifikasi terkonsolidasi hasil Researcher, Developer, QA Reviewer, dan Orchestrator. |
| `backend_plan.md`, `frontend_plan.md`, `qa_checklist.md` | Rencana teknis, audit frontend, dan kriteria penerimaan. |
| `indikator_matrix.csv`, `descriptor_aspek_recommendation.json` | Data mesin 82 butir dan rekomendasi struktur aspek/deskriptor. |

Dokumen perencanaan dan spesifikasi berada di folder kerja Orchestrator, `_delegation/`. CSV matriks yang menjadi acuan implementasi berada di folder `akreditasi`.

---

## 4. Fakta instrumen dan koreksi data

### 4.1 Rekap bobot

| Kategori | Jumlah butir | Bobot |
|---|---:|---:|
| Skor otomatis | 13 | 97 |
| Data/bukti otomatis, skor manual | 4 | 22 |
| Manual / unggah bukti | 65 | 281 |
| **Total** | **82** | **400** |

Jadi, **17 butir ber-API mencakup bobot 119**. Laporan lama yang menyebut "17 butir skor otomatis = 97 bobot" tidak tepat dan sudah dikoreksi.

### 4.2 Koreksi bobot

- `3.1.C = 3,0` (bukan 4,0).
- `4.5.C = 3,0` (bukan 2,5).

Sumber yang dipakai adalah **Tabel Bobot II/III** pada matriks resmi. Ringkasan detail yang totalnya 399,5 tidak dipakai.

### 4.3 Contoh pemetaan butir

Contoh yang diberikan user tentang prestasi mahasiswa, kompetensi lulusan, dan sebaran kerja lulusan dengan syarat unggul "memenuhi aspek 1 dan sebagian aspek 2" dipetakan ke butir resmi **`2.5.D`**, bobot **4**, kategori manual.

Pada dokumen resmi terdapat inkonsistensi: kolom elemen menulis `D`, kolom deskriptor menulis `B`. Kunci yang dipakai adalah `kode_butir = 2.5.D`.

Pemetaan aspeknya:

| Nomor aspek | Aspek | Mode | Untuk ung |
|---:|---|---|---|
| 1 | Prestasi mahasiswa | wajib | harus terpenuhi |
| 2 | Kompetensi lulusan (rekognisi dan apresiasi DUDIKA) | sebagian | cukup sebagian |
| 3 | Sebaran kerja lulusan (lokal, nasional, internasional) | opsional | tidak disyaratkan, tetap dihitung dalam kelengkapan |

---

## 5. Pemetaan butir ber-API

Koreksi field berikut berasal dari pengecekan GET langsung pada 29 November 2026.

| Butir | Bobot | Sumber | Catatan verifikasi |
|---|---:|---|---|
| `B` | 4 | Akademik | Visi/misi ada di `perguruan_tinggi.visi` dan `.misi`, bukan `upps.visi_misi_pt`. |
| `2.1.B` | 4 | Akademik | Kurikulum memakai `dokumen_url`, `sk_kurikulum`, `profil_lulusan`; CPL memakai `kode_cpl`, `deskripsi_cpl`, `kategori`. |
| `2.2.A` | 9 | Tridharma + Akademik | Field dosen tersedia, tetapi `status_homebase` tidak ada; rasio memakai `total_mahasiswa_k1`, `total_dtps`, `rasio_dosen_mahasiswa`, `status_rasio`, `sebaran_jabatan`. |
| `2.2.B` | 7 | Akademik + Tridharma | `kode_mata_kuliah` tersedia; `rps_url` dan `metode_pembelajaran` tidak eksplisit di mata kuliah. |
| `2.2.C` | 7 | Akademik | Relasi kelas–mata kuliah–dosen dan evidence RPS ada di `/api/kelas/{id}/mata-kuliah`. |
| `3.2.A` | 8 | Tridharma | `id_jenis_kegiatan` terkonfirmasi: `1 = Penelitian`. |
| `3.2.B` | 6 | Tridharma | Pelibatan mahasiswa lewat `anggota[].id_mahasiswa`, `jenis_anggota`, `peran`. |
| `3.2.C` | 18 | Tridharma | Taksonomi 15 jenis luaran terverifikasi; tidak ada flag adopsi mitra eksplisit. |
| `4.2.A` | 7 | Tridharma | `id_jenis_kegiatan = 2 = PkM` terkonfirmasi. |
| `4.2.B` | 6 | Tridharma | Pelibatan mahasiswa lewat relasi `anggota[]`. |
| `4.2.C` | 15 | Tridharma | Luaran PkM tersedia; adopsi mitra belum eksplisit. |
| `6.2` | 8 | Tridharma | `/api/v1/kerjasama/aktif` tersedia; `/api/aktivitas-kerja-sama` aktif tetapi datanya kosong. |
| `Suplemen 1` | 4 | Akademik | Endpoint mata kuliah aktif; tidak ada kategori mata kuliah resmi. |
| `Suplemen 2` | 3 | Akademik | Sama seperti Suplemen 1. |
| `Suplemen 3` | 3 | Akademik | Sama seperti Suplemen 1. |
| `Suplemen 4` | 5 | Akademik | Tidak ada flag *capstone*. |
| `Suplemen 5` | 5 | Tridharma | Tidak ada flag adopsi/pemanfaatan eksplisit. |

Catatan: butir `3.2.A`, `3.2.B`, `3.2.C`, `4.2.A`, `4.2.B`, `4.2.C`, `6.2`, dan `Suplemen 1–5` termasuk skor otomatis; `B`, `2.1.B`, `2.2.B`, dan `2.2.C` termasuk data otomatis dengan skor manual.

---

## 6. Hasil verifikasi API

Verifikasi dilakukan dengan mengambil token dari Akademik, memakai token Bearer yang sama untuk ketiga API, lalu mengambil semua endpoint bertanda GET.

| API | Jumlah path | GET di-fetch | Ringkasan |
|---|---:|---:|---|
| Akademik | 82 | 71 | 68 sukses, 2 not found karena ID placeholder, 1 butuh parameter. |
| Tridharma | 61 | 48 | 41 sukses, 6 not found karena ID placeholder, 1 error pada endpoint unduhan. |
| Akreditasi | 63 | 53 | 50 sukses, beberapa not found/error karena ID placeholder, duplikat docs, dan parameter wajib. |

Temuan yang memengaruhi implementasi:

1. **Prefiks wajib:** Akreditasi memakai `/api/v1`; tanpa prefiks hasilnya 404.
2. **Sumber docs:** `/docs?api-docs.json`; `/openapi.json` tidak dipakai.
3. **Array polos:** beberapa endpoint mengabaikan `per_page` dan mengembalikan seluruh data, antara lain `/api/mahasiswa`, `/api/mata-kuliah`, `/api/cpl`, `/api/kurikulum`, dan `/api/enrollment-kelas`.
4. **ID nyata:** endpoint detail perlu UUID atau ID asli; angka `1` sebagai placeholder menghasilkan 404.
5. **Field yang tidak ada:** `status_homebase`, `rps_url`, `metode_pembelajaran`, dan flag adopsi produk tidak tersedia, sehingga tidak boleh dianggap benar secara default.
6. **Kandidat pengaya data:** `/projects/{id}/data-summary`, `/external/prodi`, `/external/dosen`, dan `/external/tridharma-summary` dapat dipakai untuk butir manual yang membutuhkan ringkasan lintas API.

---

## 7. Keputusan desain

### 7.1 Keputusan pengguna

| Kode | Keputusan | Konsekuensi |
|---|---|---|
| D1 | Kalimat otomatis di-snapshot saat quick project | Disimpan sekali, read-only untuk PIC/Kaprodi; tidak ikut berubah saat API berubah. |
| D2 | Rumus deskriptor dipakai untuk semua 82 butir | Setiap indikator memiliki aspek bernomor dan syarat unggul. |
| D3 | Template narasi pindah dari subkriteria ke indikator | Instrumen Sarjana memakai template per indikator; tabel lama dipertahankan untuk D4. |
| D4 | Halaman *my assignment* milik Kelompok 2 | Tim menyiapkan kontrak API dan data, bukan UI PIC. |

### 7.2 Pemisahan tiga hal yang sering tertukar

- **Template narasi tetap:** pola teks per indikator dari deskriptor dan syarat unggul.
- **Kalimat otomatis:** template yang sudah diisi angka dari API saat project dibuat, lalu dibekukan.
- **Narasi PIC:** teks tambahan dari PIC, ditulis setelah kalimat otomatis, dan merupakan satu-satunya field narasi yang boleh diedit PIC.

Contoh kalimat otomatis (contoh, bukan data riil):

> Terpenuhi. Jumlah Dosen 23 dan Jumlah Mahasiswa 230, rasionya 1:10.

### 7.3 Keputusan teknis yang dikunci saat eksekusi

1. Skor terbobot dihitung sebagai `bobot × (skorRubrik / 4)` dengan nilai maksimal 400; ambang predikat tetap 361/301/200.
2. `status_homebase` tidak di-default `true` karena field tersebut tidak tersedia di API.
3. `id_jenis_kegiatan` memakai `1 = Penelitian` dan `2 = PkM`, sudah diverifikasi.
4. Adopsi mitra tetap diisi manual karena tidak ada field eksplisit.
5. Suplemen memakai `kode_butir` sebagai sumber utama, bukan regex nama mata kuliah.
6. Data kosong tidak dijadikan angka resmi.
7. Quick-create tidak menulis `self_assessment`.
8. Pelanggaran immutable menghasilkan `409`, role tidak berhak `403`, payload tidak valid `422`.
9. Semua route baru memakai `/api/v1`.

---

## 8. Desain teknis

### 8.1 Model data

Tabel baru bersifat **additive**; tabel lama tidak dihapus.

| Tabel | Isi utama |
|---|---|
| `template_narasi_indikator` | Template tersedia/tidak tersedia, template kalimat otomatis, pemetaan field dan aspek, sumber data, endpoint. Unik per (`id_indikator`, `kategori_data`). |
| `indikator_aspek` | Nomor aspek, teks aspek, mode `wajib`/`sebagian`/`opsional`, bobot aspek, field API. |
| `narasi_indikator` | `kalimat_otomatis` (read-only), `narasi_pic` (bisa diedit), `data_snapshot`, `generated_at`, status kalimat, jejak revisi. |
| `project_indicator_evidence` | Dimodifikasi dengan `sumber = api|pic`, `api_snapshot`, `idempotency_key`, `is_immutable`. Kunci unik diubah menjadi (`id_project`, `id_indikator`, `sumber`) agar bukti API tidak menimpa bukti PIC. |
| `auto_attach_log` | Catatan status, error, dan jumlah percobaan pengambilan data otomatis. |

Kolom metadata ditambahkan pada `indikator`, antara lain `kode_butir`, `urutan_butir`, `syarat_unggul`, deskripsi skor 4 sampai 1, `kategori_automasi`, `sumber_data`, `endpoint`, dan `mode_skoring`.

Seeder harus idempoten dengan kunci `kode_butir` dan memvalidasi 82 butir, total 400, `3.1.C = 3`, `4.5.C = 3`, serta rekap 13/97 + 4/22 + 65/281.

### 8.2 Alur quick project

1. Project Sarjana dibuat di dalam transaksi database.
2. Untuk 17 butir ber-API, data diambil dari layanan yang sudah ada, kelengkapan aspek dihitung, kalimat otomatis dirender, lalu disimpan bersama `data_snapshot` dan evidence `sumber='api'`.
3. Untuk 65 butir manual, template narasi tetap ditulis tanpa angka; status menunggu PIC/Kaprodi.
4. Jika API gagal, quick-create tetap berhasil, kegagalan dicatat di `auto_attach_log`, dan kalimat memakai template tidak tersedia.
5. Quick-create tidak menulis skor rubrik.

### 8.3 Alur PIC

- Endpoint tulis hanya menerima `narasi_pic`, tautan bukti PIC, dan catatan revisi.
- Jika `kalimat_otomatis` ikut dikirim, permintaan ditolak dengan `409`.
- Urutan tampil: `narasi_lengkap = kalimat_otomatis + baris baru + narasi_pic`. Backend yang mengirim kedua field.
- Dosen hanya boleh mengubah narasi dan bukti pada indikator yang menjadi PJ/PIC-nya. Kaprodi/Administrator juga tidak boleh mengubah kalimat otomatis lewat endpoint narasi biasa.

### 8.4 Rumus kelengkapan

Skor tiap aspek: `terpenuhi = 1`, `sebagian = 0,5`, `tidak terpenuhi = 0`, `belum dinilai = null`.

**Kelengkapan data**, dipakai untuk kalimat otomatis:

```
Σ(bobot_aspek × skor_aspek) untuk aspek berdata
------------------------------------------------ × 100
 Σ(bobot_aspek) untuk aspek berdata
```

Aspek belum dinilai tidak masuk pembilang maupun penyebut.

**Kelengkapan indikator**, dipakai untuk progres UI:

```
Σ(bobot_aspek × skor_aspek) untuk aspek wajib dan sebagian
----------------------------------------------------------- × 100
 Σ(bobot_aspek) untuk aspek wajib dan sebagian
```

**Syarat unggul** dievaluasi terpisah: semua aspek wajib terpenuhi, setiap aspek sebagian minimal berstatus sebagian, dan data bukan hasil simulasi. Status "sebagian" tidak memenuhi klausa "Memenuhi aspek X", tetapi memenuhi klausa "sebagian aspek Y".

### 8.5 Kontrak API

| Method | Path | Fungsi |
|---|---|---|
| `GET` | `/api/v1/dosen/my-assignments` | Daftar penugasan dengan `kode_butir`, `kalimat_otomatis`, `narasi_pic`, `narasi_lengkap`, `kelengkapan_aspek`, `evidence`, dan `can_edit`. |
| `GET` | `/api/v1/projects/{id}/indicators/{indicatorId}/narasi-template` | Template, aspek, syarat unggul, dan status kalimat. |
| `PUT` | `/api/v1/projects/{id}/indicators/{indicatorId}/narasi` | Menyimpan hanya `narasi_pic` dan bukti PIC. |
| `GET` | `/api/v1/projects/{id}/indicators/{indicatorId}/auto-evidence` | Melihat bukti API dan PIC. |
| `POST` | `/api/v1/projects/{id}/auto-evidence/attach` | Mengambil ulang bukti API secara idempoten. |
| `POST` | `/api/v1/projects/{id}/auto-evidence/refresh` | Menyegarkan snapshot dengan audit, tanpa menyentuh narasi PIC. |
| `POST` | `/api/v1/projects/quick-create` | Membuat project beserta ringkasan snapshot kalimat, evidence otomatis, dan progres. |

---

## 9. Status pekerjaan dan pembagian tugas

Pemeriksaan terakhir terhadap folder proyek menunjukkan matriks CSV sudah diperbarui, matriks MD resmi sudah hadir di folder `akreditasi`, dan belum ada perubahan kode project yang tercatat pada kedua repositori. Implementasi penuh sedang dikerjakan, dengan QA melakukan peninjauan.

| Agen | Hasil | Artefak |
|---|---|---|
| Researcher | Selesai | `indikator_matrix.csv`, `descriptor_aspek_recommendation.json`, pembaruan CSV matriks. |
| Developer | Analisis selesai, implementasi berjalan | `backend_plan.md` dan perubahan kode sesuai spesifikasi. |
| QA Reviewer | Analisis selesai, peninjauan berjalan | `frontend_plan.md`, `qa_checklist.md`. |
| Orchestrator | Spesifikasi selesai | `brief.md`, `SPESIFIKASI_IMPLEMENTASI.md`, breakdown dan koordinasi eksekusi. |
| Documenter | Dokumen ini | `DOKUMENTASI_PROYEK_SISTEM_AKREDITASI.md`. |

Urutan kerja yang disepakati: kunci keputusan teknis, migrasi dan seeder, layanan narasi serta evidence otomatis, perubahan quick-create, controller dan route narasi, kontrak untuk Kelompok 2, penyesuaian scoring, lalu pengujian.

---

## 10. Kriteria penerimaan dan pengujian

1. Total bobot instrumen 400 dan koreksi `3.1.C = 3,0`, `4.5.C = 3,0`.
2. Kalimat otomatis tetap setelah data API berubah; percobaan mengubahnya ditolak `409`.
3. Urutan narasi: kalimat otomatis lebih dulu, narasi PIC setelahnya.
4. Pengambilan bukti otomatis aman diulang dan tidak menimpa bukti PIC.
5. Kunci unik evidence adalah (`project`, `indikator`, `sumber`).
6. Semua route baru memakai `/api/v1`; error role `403` dan payload `422` sesuai kontrak.
7. `id_jenis_kegiatan` 1/2 sesuai data live; `status_homebase` tidak di-default `true`.
8. Pendidikan dan jabatan akademik dosen dipetakan ke butir yang membutuhkannya.
9. Suplemen memakai `kode_butir`, bukan regex sebagai sumber utama.
10. Instrumen Sarjana tidak memakai `active-static` D4 apa adanya.
11. Role PJ, PIC, Kaprodi, dan Administrator diuji sesuai batas hak akses.
12. Simulasi penilaian tetap read-only dan tidak menulis `self_assessment`.

---

## 11. Risiko dan hal yang belum final

- Kebijakan refresh/audit administrator perlu dipastikan sebelum dipakai produksi.
- Taksonomi `jenis_luaran` dan adopsi mitra masih memerlukan aturan pemetaan eksplisit.
- Suplemen 1–4 masih bergantung pada klasifikasi mata kuliah; field kategori resmi belum tersedia.
- Data `/api/aktivitas-kerja-sama` kosong, sehingga bentuk fieldnya belum dapat diverifikasi penuh.
- Threshold predikat perlu diperiksa kembali terhadap rekomendasi 321/361 dan aturan rerata serta nilai minimum Kriteria 1–3.
- Kontrak halaman *my assignment* untuk Kelompok 2 perlu disepakati sebelum UI PIC dibangun.

---

## 12. Daftar istilah

| Istilah | Arti |
|---|---|
| Snapshot | Salinan data atau kalimat yang disimpan sekali pada saat project dibuat. |
| Immutable | Tidak boleh diubah; percobaan diubah ditolak sistem. |
| Idempoten | Aman dijalankan berulang tanpa membuat data ganda. |
| Seed | Pengisian data awal, misalnya 82 butir instrumen. |
| Aspek | Bagian kecil dari suatu indikator yang dinilai terpisah. |
| Deskriptor | Uraian penilaian pada matriks resmi. |
| Syarat unggul | Ketentuan yang harus dipenuhi agar suatu indikator mendukung predikat unggul. |
| Auto-evidence | Bukti yang diambil otomatis dari API eksternal. |
| Prefiks `/api/v1` | Bagian awal alamat endpoint API yang wajib dipakai. |

---

## 13. Lokasi file penting

- `C:\Users\HP OMEN\Documents\college\semester 3\pbl\akreditasi\DOKUMENTASI_PROYEK_SISTEM_AKREDITASI.md` — dokumen ini.
- `C:\Users\HP OMEN\Documents\college\semester 3\pbl\akreditasi\ANALISIS_MATRIKS_LAM_INFOKOM_DAN_API.csv` — matriks kerja 82 butir.
- `C:\Users\HP OMEN\Documents\college\semester 3\pbl\akreditasi\ANALISIS_MATRIKS_LAM_INFOKOM_DAN_API.md` — analisis awal keterpenuhan data.
- `C:\Users\HP OMEN\Documents\college\semester 3\pbl\akreditasi\SARJANA_MATRIKS_PENILAIAN_LAM_INFOKOM.md` — matriks resmi Sarjana.
- Folder `akreditasi` — backend/API Laravel.
- Folder `akreditasi-client` — frontend Laravel.
- Folder `_delegation` pada ruang kerja Orchestrator — dokumen perencanaan dan spesifikasi.
