# ANALISIS MATRIKS PENILAIAN LAM-INFOKOM 2.1 & CEKLIS INTEGRASI API EKSTERNAL
## Audit Kejujuran Keterpenuhan 82 Butir Penilaian Program Sarjana terhadap Endpoint GET API Akademik (K1) & Tridharma (K2)

> **Dasar Regulasi Dokumen:**  
> Lampiran 4 Peraturan Lembaga Akreditasi Mandiri Informatika dan Komputer Nomor `11/PERLAM/MA/LAM-INFOKOM/X/2025` tentang **Instrumen Akreditasi Program Studi 2.1 Lingkup Informatika dan Komputer — Matriks Penilaian Kinerja Program Studi dan Suplemen (Program Sarjana)**.

---

## 1. Prinsip Audit Keterpenuhan Data
Berdasarkan arahan klien dan instruksi teknis:
1. **Tidak Memaksakan Data:** Jika sebuah butir penilaian membutuhkan data yang tidak disediakan oleh endpoint `GET` API Kelompok 1 maupun Kelompok 2, maka butir tersebut **TIDAK DIBERI CENTANG `[ ]`**.
2. **Kriteria Centang `[x]`:** Hanya diberikan pada butir penilaian yang **benar-benar memiliki endpoint `GET` aktif** dengan field data riil yang dapat dikonsumsi langsung oleh sistem akreditasi.
3. **Data Non-API:** Butir yang tidak ada di API dikelompokkan secara jujur sebagai:
   * **Dokumen SPMI/Manual:** Membutuhkan berkas SK, SOP, Renstra, Laporan Monev internal (diunggah via Google Drive / PDF).
   * **Placeholder Kriteria 5:** Tata Pamong, Keuangan, dan Sarpras yang memang tidak dikelola oleh kelompok mitra manapun (disajikan read-only).
   * **Data Belum Tersedia:** Data tracer study (waktu tunggu, gaji pertama, kesesuaian kerja) yang belum disediakan oleh endpoint API Akademik.

---

## 2. Inventaris Endpoint GET Riil yang Aktif

### A. API Kelompok 1 (Akademik & Institusi) — `https://akademik.fayra.my.id/api`
Endpoint `GET` yang benar-benar tersedia dan aktif:
* `GET /api/prodi` & `/api/prodi/{id}` → Profil resmi program studi (nama prodi, jenjang, status akreditasi, SK pendirian).
* `GET /api/upps` & `/api/anggota-upps` → Identitas UPPS, pimpinan, visi & misi perguruan tinggi.
* `GET /api/kurikulum` & `/api/kurikulum/{id}` → Kurikulum resmi, SK kurikulum, profil lulusan.
* `GET /api/cpl` & `/api/cpl/{id}` → Daftar Capaian Pembelajaran Lulusan (Sikap, Pengetahuan, Keterampilan).
* `GET /api/mata-kuliah` & `/api/kurikulum/{id}/mata-kuliah` → Daftar mata kuliah, kode, nama, SKS, semester, jenis.
* `GET /api/mata-kuliah/{id}/cpl` → Pemetaan CPL per mata kuliah.
* `GET /api/mahasiswa` & `/api/mahasiswa/{id}` → Data mahasiswa aktif, angkatan, status, jalur masuk (SNBP/SNBT).
* `GET /api/nilai-mahasiswa`, `/api/mahasiswa/{id}/khs`, `/api/mahasiswa/{id}/transkrip` → Nilai dan IPK mahasiswa.
* `GET /api/prestasi-mahasiswa` & `/api/evidence-prestasi-mahasiswa` → Prestasi lomba mahasiswa (nama lomba, tingkat, juara).
* `GET /api/angkatan`, `/api/kelas`, `/api/tahun-akademik` → Rombongan belajar dan tahun ajaran.

*(Catatan Kejujuran Data: Di API Akademik **TIDAK ADA** endpoint Tracer Study, data masa tunggu kerja lulusan, tempat kerja DUDIKA, maupun sarana/keuangan).*

---

### B. API Kelompok 2 (Tridharma & SDM) — `https://tridharma.fayra.my.id/api`
Endpoint `GET` yang benar-benar tersedia dan aktif:
* `GET /api/dosen` & `/api/dosen/{id}` → Data Dosen Tetap Program Studi (DTPS), NIDN, pendidikan S2/S3, jabatan fungsional, sertifikasi dosen.
* `GET /api/tendik` & `/api/tendik/{id}` → Data tenaga kependidikan (laboran, teknisi, admin).
* `GET /api/kegiatan` & `/api/kegiatan/{id}` → Kegiatan Penelitian (`id_jenis_kegiatan = 1`) dan PkM (`id_jenis_kegiatan = 2`), judul, skim, tahun, sumber dana, serta relasi anggota (dosen & mahasiswa).
* `GET /api/luaran` & `/api/luaran/{id}` → 175 Publikasi Jurnal Scopus/SINTA, Prosiding IEEE, HKI Paten/Hak Cipta DJKI, Buku Ber-ISBN.
* `GET /api/kerja-sama` & `/api/aktivitas-kerja-sama` → Dokumen kerjasama kemitraan DUDIKA (MoU/MoA), tingkat lokal/nasional/internasional, status aktif.
* `GET /api/sertifikasi` → Data sertifikasi kompetensi dosen/tendik.
* `GET /api/v1/dosen/rasio`, `/api/v1/dosen/produktivitas`, `/api/v1/tridharma/summary` → Agregat rasio dan produktivitas dosen.

*(Catatan Kejujuran Data: Di API Tridharma **TIDAK ADA** dokumen kebijakan tertulis, renstra formal LPPM, maupun kaji ulang SPMI).*

---

## 3. Rangkuman Eksekutif Keterpenuhan Data

Dari total **82 Butir Penilaian LAM-INFOKOM 2.1 (Total Bobot 400 Poin)**:

| Status Keterpenuhan | Jumlah Butir | Total Bobot | Persentase | Tindakan Sistem |
| :--- | :---: | :---: | :---: | :--- |
| **[x] BISA (Data Tersedia di API GET)** | **17 Butir** | **114 Poin** | **28,5%** | **Ditarik otomatis dari API K1 & K2**, dihitung rumus matematisnya, dan disuntikkan ke template laporan. |
| **[ ] TIDAK BISA (Dokumen Kebijakan & SPMI)** | **45 Butir** | **198 Poin** | **49,5%** | **Tidak dipaksakan ke API.** Dilengkapi melalui form upload dokumen bukti (SK, SOP, Renstra, Laporan Monev/AMI). |
| **[ ] TIDAK BISA (Data K1 Belum Tersedia)** | **10 Butir** | **48 Poin** | **12,0%** | **Tracer Study & Sarpras.** Diisi mandiri / manual karena API Akademik belum menyediakan endpoint tracer study. |
| **[ ] TIDAK BISA (Placeholder Kriteria 5)** | **10 Butir** | **40 Poin** | **10,0%** | **Tata Pamong, Keuangan, Sarpras.** Disajikan read-only placeholder tanpa form input (tidak dikerjakan mitra). |
| **TOTAL** | **82 Butir** | **400 Poin** | **100,0%** | **Pemetaan 100% Objektif & Transparan** |

---

## 4. Ceklis Rinci 82 Butir Penilaian LAM-INFOKOM 2.1

### Bagian A & B: Kondisi Eksternal dan Profil UPPS (2 Butir, 8 Poin)
| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Endpoint & Keterangan Riil |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [ ] | 1 | **A** | 4 | **Kondisi Eksternal:** Analisis makro & mikro, peluang & ancaman geografis, demografis, industri. | ❌ Tidak Ada di API | Narasi analisis kualitatif LED murni (diisi manual). |
| [x] | 2 | **B** | 4 | **Profil UPPS & PS:** Sejarah, visi, misi, tujuan, tata nilai, struktur organisasi, SK izin operasional. | ✅ Ada di API GET | **Akademik:** `GET /api/upps` (`nama_upps`, `pimpinan_upps`, `perguruan_tinggi.visi`, `misi`) & `GET /api/prodi` (`nama_prodi`, `jenjang`, `sk_pendirian`). |

---

### Kriteria 1: Budaya Mutu (10 Butir, 40 Poin)
*Siklus PPEPP Tata Kelola dan SPMI Internal.*
*Karakteristik Data: Seluruh butir Kriteria 1 membutuhkan dokumen legal, SK, SOP, dan berita acara audit yang tidak dikelola oleh API Akademik maupun Tridharma.*

| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Alasan & Kebutuhan Riil |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [ ] | 3 | **1.1.A** | 3 | Standar tata kelola internal & SOP UPPS. | ❌ Tidak Ada di API | Dokumen Standar & SOP (Upload Link Drive). |
| [ ] | 4 | **1.1.B** | 2.5 | Kebijakan SPMI & keberadaan unit penjaminan mutu. | ❌ Tidak Ada di API | SK Unit Penjaminan Mutu & Sertifikat Auditor. |
| [ ] | 5 | **1.2.A** | 5 | Pelaksanaan tata kelola internal UPPS (Laporan tahunan). | ❌ Tidak Ada di API | Dokumen Laporan Tahunan Direktur/Pimpinan UPPS. |
| [ ] | 6 | **1.2.B** | 5 | Pelaksanaan standar SPMI oleh SDM kompeten. | ❌ Tidak Ada di API | Laporan Keterlaksanaan SPMI Berkala. |
| [ ] | 7 | **1.3.A** | 5 | Evaluasi standar tata kelola (Rapat Tinjauan Manajemen). | ❌ Tidak Ada di API | Notulensi & Risalah Rapat Tinjauan Manajemen (RTM). |
| [ ] | 8 | **1.3.B** | 5 | Evaluasi SPMI berkala melalui Audit Mutu Internal (AMI). | ❌ Tidak Ada di API | Dokumen Laporan Hasil Audit Internal (AMI). |
| [ ] | 9 | **1.4.A** | 2 | Tindak lanjut evaluasi tata kelola internal. | ❌ Tidak Ada di API | Berita Acara Rencana Tindak Lanjut (RTL). |
| [ ] | 10 | **1.4.B** | 2 | Tindak lanjut hasil temuan AMI (Corrective Action). | ❌ Tidak Ada di API | Form Temuan & Status Tindak Lanjut Temuan Audit. |
| [ ] | 11 | **1.5.A** | 5 | Peningkatan standar tata kelola siklus berikutnya. | ❌ Tidak Ada di API | Dokumen Standar Mutu Baru Tata Pamong. |
| [ ] | 12 | **1.5.B** | 5 | Peningkatan standar SPMI dan kompetensi auditor. | ❌ Tidak Ada di API | Bukti Pelatihan Auditor Mutu & Standar Baru. |

---

### Kriteria 2: Relevansi Pendidikan (20 Butir, 120 Poin)
*Kurikulum OBE, Dosen Tetap (DTPR), Pembelajaran, dan Lulusan.*

| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Endpoint & Keterangan Riil |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [ ] | 13 | **2.1.A** | 5 | Kebijakan & standar sarpras, DTPR, pembiayaan, PMB. | ❌ Tidak Ada di API | Membutuhkan dokumen pedoman PMB & sarpras tertulis. |
| [x] | 14 | **2.1.B** | 4 | **Standar Isi & Kurikulum OBE (Outcome-Based Education):** KKNI Level 6 dan rumusan CPL. | ✅ Ada di API GET | **Akademik:** `GET /api/kurikulum` (`dokumen_url`, `sk_kurikulum`, `profil_lulusan`) & `GET /api/cpl` (8 CPL Sikap, Pengetahuan, Keterampilan). |
| [ ] | 15 | **2.1.C** | 4 | Standar fleksibilitas pembelajaran (PBL, CBL, MBKM). | ❌ Tidak Ada di API | Pedoman panduan pembelajaran PBL/MBKM (dokumen tertulis). |
| [ ] | 16 | **2.1.D** | 4 | Standar prestasi mahasiswa & kompetensi lulusan. | ❌ Tidak Ada di API | Dokumen standar kompetensi lulusan & tracer study. |
| [x] | 17 | **2.2.A** | **9** | **Dosen Tetap (DTPR) & Rasio Dosen-Mahasiswa (RMD):** Kecukupan dosen min 5, jabatan lektor, kualifikasi S3. *(Syarat Unggul)* | ✅ Ada di API GET | **Tridharma:** `GET /api/dosen` (23 dosen DTPS, S2/S3, Lektor/Guru Besar) + **Akademik:** `GET /api/mahasiswa` (Jumlah mhs aktif). Dihitung via `GET /api/v1/dosen/rasio`. |
| [x] | 18 | **2.2.B** | **7** | **Pelaksanaan Kurikulum OBE & Keterlibatan DUDIKA:** Pemutakhiran matakuliah & masukan industri. | ✅ Ada di API GET | **Akademik:** `GET /api/mata-kuliah` (Struktur MK), `GET /api/mata-kuliah/{id}/cpl` + **Tridharma:** `GET /api/kerja-sama` (MoU mitra industri). |
| [x] | 19 | **2.2.C** | **7** | **Metode Pembelajaran Aktif (PBL/Praktikum):** Bobot praktikum dan suasana akademik. | ✅ Ada di API GET | **Akademik:** `GET /api/mata-kuliah` (distribusi SKS teori/praktik) & `GET /api/kelas`. |
| [ ] | 20 | **2.2.D** | **30** | **Keluaran Lulusan & DUDIKA:** Waktu tunggu kerja, kesesuaian bidang kerja, gaji pertama, kepuasan pengguna. | ❌ Data API Kosong | **API Akademik TIDAK memiliki endpoint tracer study / waktu tunggu.** *(Hanya ada `GET /api/prestasi-mahasiswa`, data kelulusan alumni kosong).* Jangan dipaksakan. |
| [ ] | 21 | **2.3.A** | 5 | Evaluasi sarpras, DTPR, pembiayaan, PMB berkala. | ❌ Tidak Ada di API | Dokumen Laporan Monev SDM & PMB tahunan. |
| [ ] | 22 | **2.3.B** | 5 | Evaluasi ketercapaian CPL kurikulum OBE mahasiswa. | ❌ Tidak Ada di API | Dokumen Asesmen Portofolio Ketercapaian CPL. |
| [ ] | 23 | **2.3.C** | 4 | Evaluasi suasana akademik & survei kepuasan mahasiswa. | ❌ Tidak Ada di API | Hasil Rekapitulasi Kuesioner EDOM Mahasiswa. |
| [ ] | 24 | **2.3.D** | 4 | Evaluasi berkala tracer study & umpan balik DUDIKA. | ❌ Tidak Ada di API | Dokumen Laporan Analisis Tracer Study berkala. |
| [ ] | 25 | **2.4.A** | 4 | Tindak lanjut hasil evaluasi sarpras, DTPR, PMB. | ❌ Tidak Ada di API | Dokumen Rencana Aksi Pemenuhan SDM/Sarpras. |
| [ ] | 26 | **2.4.B** | 4 | Tindak lanjut rekonstruksi kurikulum hasil evaluasi CPL. | ❌ Tidak Ada di API | Berita Acara Rekonstruksi & Pemutakhiran Kurikulum. |
| [ ] | 27 | **2.4.C** | 3 | Tindak lanjut peningkatan metode pembelajaran PBL. | ❌ Tidak Ada di API | Dokumen Rencana Perbaikan Pembelajaran (RPS baru). |
| [ ] | 28 | **2.4.D** | 3 | Tindak lanjut serapan kerja lulusan & pembinaan karir. | ❌ Tidak Ada di API | Laporan Pelatihan Karir & Sertifikasi Lulusan. |
| [ ] | 29 | **2.5.A** | 5 | Peningkatan standar sarpras, kualifikasi DTPR, biaya. | ❌ Tidak Ada di API | Dokumen Rencana Pengembangan SDM & Lab Baru. |
| [ ] | 30 | **2.5.B** | 5 | Peningkatan mutu kurikulum OBE menuju standar global. | ❌ Tidak Ada di API | Dokumen Kurikulum Internasional (IEEE/ACM). |
| [ ] | 31 | **2.5.C** | 4 | Peningkatan inovasi modul digital & platform pembelajaran. | ❌ Tidak Ada di API | Bukti Pengembangan Platform Digital Pembelajaran. |
| [ ] | 32 | **2.5.D** | 4 | Peningkatan jejaring kemitraan DUDIKA internasional. | ❌ Tidak Ada di API | Perjanjian Kerjasama Internasional Baru. |

---

### Kriteria 3: Relevansi Penelitian (15 Butir, 72 Poin)
*Roadmap Riset, Hibah Penelitian, Kolaborasi Mahasiswa, Publikasi Ilmiah, & HKI.*

| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Endpoint & Keterangan Riil |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [ ] | 33 | **3.1.A** | 4 | Kebijakan roadmap riset keilmuan, sarpras, pembiayaan. | ❌ Tidak Ada di API | Dokumen Rencana Induk Riset (Renstra LPPM). |
| [ ] | 34 | **3.1.B** | 4 | Standar kolaborasi riset dosen-mahasiswa & DUDIKA. | ❌ Tidak Ada di API | Pedoman Operasional Riset Kolaboratif. |
| [ ] | 35 | **3.1.C** | 3 | Standar target publikasi internasional, sitasi, HKI. | ❌ Tidak Ada di API | Dokumen Standar Target Luaran Penelitian LPPM. |
| [x] | 36 | **3.2.A** | **8** | **Pelaksanaan Penelitian Dosen Sesuai Roadmap:** Keterlaksanaan riset, hibah internal/nasional. | ✅ Ada di API GET | **Tridharma:** `GET /api/kegiatan` (Filter `id_jenis_kegiatan = 1` untuk Penelitian: judul riset, tahun, sumber dana hibah). |
| [x] | 37 | **3.2.B** | **6** | **Pelibatan Mahasiswa dalam Penelitian Dosen:** Riset kolaborasi dosen dan mahasiswa. | ✅ Ada di API GET | **Tridharma:** `GET /api/kegiatan` & `GET /api/kegiatan/{id}` (Data relasi `anggota` mencatat `id_dosen` dan `id_mahasiswa`). |
| [x] | 38 | **3.2.C** | **18** | **Produktivitas Publikasi & HKI:** Jurnal Scopus/SINTA, prosiding IEEE, paten, hak cipta DJKI, buku ISBN. *(Syarat Unggul)* | ✅ Ada di API GET | **Tridharma:** `GET /api/luaran` (Tersedia 175 rekaman publikasi Scopus/SINTA, Prosiding, HKI, Buku) & `GET /api/v1/dosen/produktivitas`. |
| [ ] | 39 | **3.3.A** | 3 | Evaluasi berkala roadmap riset dan pembiayaan. | ❌ Tidak Ada di API | Laporan Monev Penelitian Tahunan LPPM. |
| [ ] | 40 | **3.3.B** | 3 | Evaluasi keterlibatan mahasiswa dalam proyek riset. | ❌ Tidak Ada di API | Laporan Evaluasi Keterlibatan Mahasiswa Riset. |
| [ ] | 41 | **3.3.C** | 3 | Evaluasi capaian publikasi, sitasi, dan perolehan HKI. | ❌ Tidak Ada di API | Rekapitulasi Capaian Luaran Riset Berkala. |
| [ ] | 42 | **3.4.A** | 3 | Tindak lanjut hasil evaluasi pendanaan & roadmap riset. | ❌ Tidak Ada di API | Dokumen Rencana Tindak Lanjut Penelitian. |
| [ ] | 43 | **3.4.B** | 3 | Tindak lanjut peningkatan partisipasi riset mahasiswa. | ❌ Tidak Ada di API | Kebijakan Insentif Riset Tugas Akhir Mahasiswa. |
| [ ] | 44 | **3.4.C** | 3 | Tindak lanjut percepatan publikasi bereputasi & HKI. | ❌ Tidak Ada di API | Program Klinik Manuskrip & Coaching Publikasi. |
| [ ] | 45 | **3.5.A** | 4 | Peningkatan fasilitas lab riset & dana penelitian. | ❌ Tidak Ada di API | Usulan Pengembangan Lab Riset Terapan. |
| [ ] | 46 | **3.5.B** | 3 | Peningkatan kolaborasi riset industri/internasional. | ❌ Tidak Ada di API | Perjanjian Kerjasama Riset Multinasional Baru. |
| [ ] | 47 | **3.5.C** | 3 | Peningkatan target indeksasi Q1/Q2 & komersialisasi paten. | ❌ Tidak Ada di API | Kebijakan Insentif Publikasi Bereputasi Tinggi. |

---

### Kriteria 4: Relevansi Pengabdian kepada Masyarakat / PkM (15 Butir, 60 Poin)
*Penerapan IPTEK, Kolaborasi Mahasiswa, Luaran PkM, & Produk Tepat Guna.*

| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Endpoint & Keterangan Riil |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [ ] | 48 | **4.1.A** | 3 | Standar sarpras PkM, DTPR, pembiayaan, roadmap PkM. | ❌ Tidak Ada di API | Dokumen Renstra PkM & Roadmap Penerapan IPTEK. |
| [ ] | 49 | **4.1.B** | 2.5 | Standar kolaborasi PkM dosen-mhs sesuai kebutuhan mitra. | ❌ Tidak Ada di API | Pedoman Operasional PkM Partisipatif. |
| [ ] | 50 | **4.1.C** | 2 | Standar hibah PkM, diseminasi, dan perolehan HKI. | ❌ Tidak Ada di API | Standar Mutu Pengabdian Masyarakat LPPM. |
| [x] | 51 | **4.2.A** | **7** | **Pelaksanaan PkM Menerapkan Kepakaran Teknologi:** Keterlaksanaan kegiatan PkM dosen berbasis kepakaran. | ✅ Ada di API GET | **Tridharma:** `GET /api/kegiatan` (Filter `id_jenis_kegiatan = 2` untuk PkM: judul pengabdian, kelompok mitra, dana). |
| [x] | 52 | **4.2.B** | **6** | **Pelibatan Mahasiswa dalam Kegiatan PkM:** Mahasiswa terjun langsung mendampingi dosen. | ✅ Ada di API GET | **Tridharma:** `GET /api/kegiatan` & `GET /api/kegiatan/{id}` (Data relasi `anggota` dosen dan mahasiswa PkM). |
| [x] | 53 | **4.2.C** | **15** | **Dampak & Luaran PkM:** Publikasi jurnal pengabdian, HKI teknologi tepat guna, adopsi oleh mitra masyarakat. | ✅ Ada di API GET | **Tridharma:** `GET /api/luaran` (Luaran kegiatan PkM: artikel jurnal PkM, hak cipta video/buku panduan, HKI). |
| [ ] | 54 | **4.3.A** | 3 | Evaluasi berkala ketercapaian roadmap PkM. | ❌ Tidak Ada di API | Laporan Monev PkM Tahunan LPPM. |
| [ ] | 55 | **4.3.B** | 3 | Evaluasi keterlibatan mahasiswa dalam kegiatan PkM. | ❌ Tidak Ada di API | Rekapitulasi Evaluasi Mahasiswa dalam PkM. |
| [ ] | 56 | **4.3.C** | 3 | Evaluasi kepuasan masyarakat mitra atas hasil PkM. | ❌ Tidak Ada di API | Kuesioner Kepuasan Masyarakat/Mitra Binaan. |
| [ ] | 57 | **4.4.A** | 3 | Tindak lanjut evaluasi pembiayaan & layanan PkM. | ❌ Tidak Ada di API | Rencana Tindak Lanjut Program Pengabdian. |
| [ ] | 58 | **4.4.B** | 2 | Tindak lanjut integrasi PkM ke dalam SKS/KKN/MBKM. | ❌ Tidak Ada di API | Berita Acara Rekognisi SKS Pengabdian. |
| [ ] | 59 | **4.4.C** | 2 | Tindak lanjut perlindungan HKI produk tepat guna PkM. | ❌ Tidak Ada di API | Fasilitasi Pendaftaran HKI Hasil PkM. |
| [ ] | 60 | **4.5.A** | 3 | Peningkatan pendanaan PkM & desa/UMKM binaan. | ❌ Tidak Ada di API | Rencana Program Desa Binaan Jangka Panjang. |
| [ ] | 61 | **4.5.B** | 2 | Peningkatan integrasi luaran PkM dalam bahan ajar. | ❌ Tidak Ada di API | Modul Pembelajaran Berbasis Kasus PkM. |
| [ ] | 62 | **4.5.C** | 2.5 | Peningkatan hilirisasi teknologi & komersialisasi produk. | ❌ Tidak Ada di API | Surat Keterangan Pemanfaatan Produk oleh Mitra. |

---

### Kriteria 5: Akuntabilitas (Tata Pamong, Keuangan, Sarpras) (10 Butir, 40 Poin)
*Status: Tidak Dikelola oleh Kelompok Mitra Manapun (Read-Only Placeholder)*  
*Arahan Notulensi Klien: Modul ini tidak ada transaksi dan disajikan sebagai display placeholder saja.*

| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Keterangan Penanganan |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [ ] | 63 | **5.1.A** | 3 | Standar tata kelola otonom, transparan, sarpras, SDM. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 64 | **5.1.B** | 2 | Standar audit mutu pemenuhan tupoksi tata pamong. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 65 | **5.2.A** | 5 | Pelaksanaan sistem tata kelola otonom dan transparan. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 66 | **5.2.B** | 4 | Pelaksanaan audit pemenuhan tupoksi & sarpras. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 67 | **5.3.A** | 6 | Evaluasi ketercapaian standar tata kelola otonom. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 68 | **5.3.B** | 5 | Evaluasi audit tupoksi tata pamong, sarpras, SDM. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 69 | **5.4.A** | 3 | Tindak lanjut hasil evaluasi sistem tata kelola. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 70 | **5.4.B** | 2 | Tindak lanjut audit pemenuhan tupoksi tata pamong. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 71 | **5.5.A** | 5 | Peningkatan standar tata kelola otonom siklus lanjut. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |
| [ ] | 72 | **5.5.B** | 5 | Peningkatan pemenuhan tupoksi, sarpras, profesional SDM. | 🔒 Placeholder | Read-Only Display (`/placeholder-modules`). |

---

### Kriteria 6: Diferensiasi Misi (5 Butir, 40 Poin)
*Keunikan Ciri Khas Keilmuan Infokom, VMTS, & Pengakuan DUDIKA.*

| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Endpoint & Keterangan Riil |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [ ] | 73 | **6.1** | 5 | Kebijakan tridarma yang mencerminkan ciri khas keilmuan PS (Teknologi Rekayasa Komputer). | ❌ Tidak Ada di API | Dokumen filosofis Renstra & Kurikulum keilmuan PS. |
| [x] | 74 | **6.2** | **8** | **Pelaksanaan Tridarma Sesuai Ciri Khas PS & Kemitraan DUDIKA:** Kerjasama industri di bidang infokom. | ✅ Ada di API GET | **Tridharma:** `GET /api/kerja-sama` & `GET /api/aktivitas-kerja-sama` (MoA DUDIKA aktif) + `GET /api/kegiatan`. |
| [ ] | 75 | **6.3** | 13 | Evaluasi ciri khas keilmuan & apresiasi DUDIKA skala nasional/internasional. | ❌ Tidak Ada di API | Dokumen laporan evaluasi apresiasi industri & benchmarking. |
| [ ] | 76 | **6.4** | 6 | Tindak lanjut evaluasi diferensiasi misi & penguatan PS. | ❌ Tidak Ada di API | Dokumen Penyelarasan Rencana Strategis Keilmuan. |
| [ ] | 77 | **6.5** | 10 | Peningkatan reputasi keilmuan spesifik prodi (PUI). | ❌ Tidak Ada di API | Rencana Pengembangan Pusat Unggulan Iptek (PUI). |

---

### Bagian D: Suplemen Program Studi Sarjana Infokom (5 Butir, 20 Poin)
*Kurikulum Komputasi Inti, Domain Terapan, Matematika, Capstone, & Produk Terapan.*

| Ceklis | No | Butir | Bobot | Deskripsi Indikator Penilaian | Status Data API GET | Endpoint & Keterangan Riil |
| :---: | :-: | :---: | :---: | :--- | :---: | :--- |
| [x] | 78 | **Suplemen 1** | **4** | **Mata Kuliah Inti Komputasi (Computing Core):** Kurikulum inti bidang algoritma, pemrograman, sistem operasi, basis data, arsitektur komputer. | ✅ Ada di API GET | **Akademik:** `GET /api/mata-kuliah` (Daftar mata kuliah wajib prodi bidang ilmu komputer). |
| [x] | 79 | **Suplemen 2** | **3** | **Mata Kuliah Domain Spesifik Prodi:** Mata kuliah terapan bidang rekayasa komputer (Embedded Systems, IoT, Network Security). | ✅ Ada di API GET | **Akademik:** `GET /api/mata-kuliah` (Filter mata kuliah bidang keahlian TRK). |
| [x] | 80 | **Suplemen 3** | **3** | **Matematika & Analisis Kuantitatif:** Mata kuliah kalkulus, matematika diskrit, probabilitas & statistik komputasi. | ✅ Ada di API GET | **Akademik:** `GET /api/mata-kuliah` (Mata kuliah Matematika Diskrit, Aljabar Linier, Statistik). |
| [x] | 81 | **Suplemen 4** | **5** | **Proyek Utama (Capstone Project):** Proyek integratif multi-semester yang menghasilkan artefak teknologi komputasi nyata. | ✅ Ada di API GET | **Akademik:** `GET /api/mata-kuliah` (Mata kuliah Proyek Terapan / Capstone Project / Tugas Akhir). |
| [x] | 82 | **Suplemen 5** | **5** | **Pengembangan Produk Infokom yang Diterapkan di Industri/Masyarakat:** Sistem software/hardware yang diadopsi mitra. | ✅ Ada di API GET | **Tridharma:** `GET /api/luaran` (Luaran HKI Paten/Hak Cipta program komputer dengan bukti adopsi mitra). |

---

## 5. Ringkasan Butir yang Dicentang [x] BISA (17 Butir Penilaian)

Berikut adalah daftar ringkas **17 Butir** yang secara teknis **bisa langsung dipenuhi otomatis oleh endpoint GET API** beserta sumbernya:

```
[x] Butir B            (Bobot  4) -> GET /api/upps & GET /api/prodi (Akademik K1)
[x] Butir 2.1.B        (Bobot  4) -> GET /api/kurikulum & GET /api/cpl (Akademik K1)
[x] Butir 2.2.A        (Bobot  9) -> GET /api/dosen (Tridharma K2) & GET /api/mahasiswa (Akademik K1)
[x] Butir 2.2.B        (Bobot  7) -> GET /api/mata-kuliah (Akademik K1) & GET /api/kerja-sama (Tridharma K2)
[x] Butir 2.2.C        (Bobot  7) -> GET /api/mata-kuliah & GET /api/kelas (Akademik K1)
[x] Butir 3.2.A        (Bobot  8) -> GET /api/kegiatan (id_jenis_kegiatan = 1) (Tridharma K2)
[x] Butir 3.2.B        (Bobot  6) -> GET /api/kegiatan (relasi anggota dosen & mhs) (Tridharma K2)
[x] Butir 3.2.C        (Bobot 18) -> GET /api/luaran (175 rekaman publikasi Scopus/SINTA/HKI) (Tridharma K2)
[x] Butir 4.2.A        (Bobot  7) -> GET /api/kegiatan (id_jenis_kegiatan = 2) (Tridharma K2)
[x] Butir 4.2.B        (Bobot  6) -> GET /api/kegiatan (relasi anggota dosen & mhs) (Tridharma K2)
[x] Butir 4.2.C        (Bobot 15) -> GET /api/luaran (luaran PkM & HKI terapan) (Tridharma K2)
[x] Butir 6.2          (Bobot  8) -> GET /api/kerja-sama & GET /api/aktivitas-kerja-sama (Tridharma K2)
[x] Suplemen 1         (Bobot  4) -> GET /api/mata-kuliah (MK Inti Komputasi) (Akademik K1)
[x] Suplemen 2         (Bobot  3) -> GET /api/mata-kuliah (MK Domain Spesifik TRK) (Akademik K1)
[x] Suplemen 3         (Bobot  3) -> GET /api/mata-kuliah (Matematika & Kuantitatif) (Akademik K1)
[x] Suplemen 4         (Bobot  5) -> GET /api/mata-kuliah (Capstone Project) (Akademik K1)
[x] Suplemen 5         (Bobot  5) -> GET /api/luaran (Produk Infokom Diadopsi Industri/Masyarakat) (Tridharma K2)
------------------------------------------------------------------------------------------------------
TOTAL: 17 BUTIR TERPENUHI OTOMATIS DENGAN TOTAL BOBOT 114 POIN (28,5% DARI 400 POIN MAKSIMAL)
```

Semua 65 butir lainnya **`[ ]` tidak dicentang** karena:
* **45 Butir:** Membutuhkan berkas fisik dokumen legal/kebijakan/SPMI/SOP/Monev (tidak dikelola oleh sistem API transaksi perkuliahan/tridharma).
* **10 Butir:** Tata Pamong, Keuangan, Sarpras (Kriteria 5) yang merupakan *placeholder display*.
* **10 Butir:** Data spesifik yang belum tersedia di API (terutama data tracer study / lulusan bekerja).
