# PANDUAN RESMI PEMBAGIAN TUGAS PENGEMBANGAN REST API (3 PENGEMBANG)
## Sistem Penjaminan Mutu & Akreditasi Program Studi (LAM-INFOKOM 2.1)
### Format Tabel Bergaris Penuh (Border Solid) — Siap Copy-Paste ke Google Docs

> **Panduan Copy ke Docs/Word:** Seluruh tabel di dalam dokumen ini telah distandardisasi dengan garis tepi tegas (`border="1"` dan `border: 1px solid #000`). Ketika di-copy dan di-paste ke **Google Docs** atau **Microsoft Word**, seluruh garis pemisah kolom dan baris akan langsung tampil jelas secara otomatis.

---

## 1. Ringkasan Eksekutif Pembagian Tanggung Jawab (3 Orang)

Tiga pilar utama proyek akreditasi dibagi secara merata kepada 3 orang pengembang backend:
1. **Pilar 1:** Narasi Template & Pengisian oleh Role Dosen (PIC Butir).
2. **Pilar 2:** Agregasi Metrik Kaprodi (*Count* Dosen, Mahasiswa, Hibah, Kerjasama) & Rumus di Setiap Narasi.
3. **Pilar 3:** Rumus Kuantitatif Indikator LAM-INFOKOM, Scoring Engine, & Arsitektur Bersih MVC.

<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Pengembang</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 30%;">Domain Tanggung Jawab</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Fokus Modul &amp; Fitur</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Target Deliverables Kunci</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>ORANG 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Tata Kelola Proyek, Penugasan Dosen, Otorisasi &amp; Pipeline Evidence</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">
        • Seeder Versi Instrumen (Aktif vs Arsip)<br>
        • Modul Kriteria Statis (Placeholder Sidebar)<br>
        • Filter <em>My Assignments</em> Dosen<br>
        • Otorisasi Kaprodi (Peleburan Reviewer)<br>
        • Klarifikasi Tanggapan Prodi<br>
        • Pipeline Dokumen Evidence SPMI Buka New Tab<br>
        • Rekapitulasi Kelengkapan Bukti Mutu 4 Pilar<br>
        • Status Proyek Selesai Tanpa Syarat SK
      </td>
      <td style="border: 1px solid #000; padding: 8px;">
        • <code>LamInfokomSeeder.php</code><br>
        • <code>MappingTimAkreditasiController.php</code><br>
        • <code>SelfAssessmentPolicy.php</code><br>
        • <code>EvidenceSpmiController.php</code><br>
        • <code>EvidenceOverviewResource.php</code>
      </td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>ORANG 2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Integrasi Multi-API Eksternal, Engine Template Narasi &amp; Data Kosong</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">
        • Integrasi Data Mhs &amp; Jalur Masuk (API K1)<br>
        • Integrasi Prestasi Mahasiswa (API K1)<br>
        • Integrasi Kurikulum OBE &amp; CPL (API K1)<br>
        • Integrasi DTPS &amp; Kualifikasi S3 (API K2)<br>
        • Integrasi Riset &amp; PkM Dosen-Mhs (API K2)<br>
        • Integrasi Publikasi Scopus/SINTA &amp; HKI (API K2)<br>
        • Klasifikasi Sumber Hibah Lokal &amp; Nasional<br>
        • Pustaka Template Narasi Lengkap Borang<br>
        • Injeksi Angka Pakem ke Teks Narasi<br>
        • Penanganan Status "Data Tidak Tersedia"<br>
        • Endpoint Draf &amp; Update Narasi Subkriteria<br>
        • Caching &amp; Resilience Adapter API
      </td>
      <td style="border: 1px solid #000; padding: 8px;">
        • <code>AkademikApiService.php</code><br>
        • <code>DosenApiService.php</code><br>
        • <code>NarasiTemplateService.php</code><br>
        • <code>SubkriteriaNarasiController.php</code>
      </td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>ORANG 3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Scoring Engine LAM-INFOKOM, Dashboard Terpadu &amp; Refactoring MVC</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">
        • Rumus Dosen &amp; Rasio Mahasiswa (Butir 2.2.A)<br>
        • Rumus Penelitian Dosen-Mhs (Butir 3.2.A &amp; B)<br>
        • Rumus Publikasi &amp; HKI (Butir 3.2.C)<br>
        • Rumus PkM &amp; Luaran Tepat Guna (Butir 4.2)<br>
        • Rumus Suplemen Sarjana Infokom (Suplemen 1–5)<br>
        • Mesin Agregasi Skor Terbobot (0–400)<br>
        • Simulasi Predikat (Unggul, Baik Sekali, Baik)<br>
        • Validasi Syarat Perlu (<em>Threshold</em> Kriteria D)<br>
        • Endpoint Terpadu (<em>Composite Overview</em>)<br>
        • Endpoint Review Summary Penilaian<br>
        • Refactoring Query Controller ke Model Scopes<br>
        • Pembaruan Swagger OpenAPI 3.0
      </td>
      <td style="border: 1px solid #000; padding: 8px;">
        • <code>ScoringCalculationService.php</code><br>
        • <code>ProjectAkreditasiController.php</code><br>
        • Local Scopes di <code>app/Models/</code><br>
        • <code>AkreditasiDocs.php</code><br>
        • <code>api-docs.json</code>
      </td>
    </tr>
  </tbody>
</table>

---

## 2. Rincian Lengkap Tugas: ORANG 1
### Tata Kelola Proyek, Penugasan Dosen, Otorisasi Kaprodi & Pipeline Evidence Mutu

<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 8%;">No</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 22%;">Modul / Fitur</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Rincian Tugas Teknis</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Endpoint &amp; File Target</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 15%;">Kriteria Selesai (DoD)</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Master Versi Instrumen</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menambahkan data versi instrumen arsip non-aktif (<code>status_aktif: false</code>) di database mendampingi versi 2.1 TRK yang bernilai aktif (<code>status_aktif: true</code>).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>LamInfokomSeeder.php</code><br>• <code>VersiInstrumen.php</code><br>• <code>GET /master/versi-instrumen</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Database memuat contoh versi aktif dan tidak aktif; respons menampilkan flag <code>status_aktif</code>.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Kriteria Statis (Placeholder Sidebar)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Memastikan Kriteria 5 (Tata Pamong, Keuangan, Sarpras: 10 butir, 40 poin) disajikan statis melalui endpoint khusus dengan metadata <code>is_placeholder: true</code>.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ProjectAkreditasiController.php</code><br>• <code>GET /projects/{id}/placeholder-modules</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Sidebar frontend menampilkan 9 kriteria utuh; Kriteria 5 berstatus display tanpa form transaksi rumit.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Plotting Penugasan Tim</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Mengembangkan dan merapikan mekanisme penugasan dosen sebagai PJ dan PIC per butir indikator akreditasi dengan validasi role penugasan yang ketat.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>MappingTimAkreditasiController.php</code><br>• <code>StoreMappingTimRequest.php</code><br>• <code>POST /projects/{id}/mapping-tim</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Penugasan dosen batch dan single tersimpan valid; menolak role selain PJ dan PIC.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.4</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Pembersihan My Assignments Dosen</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Memodifikasi query penugasan dosen agar secara otomatis mengecualikan indikator dari kriteria statis (Tata Pamong, Keuangan, Sarpras).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>MappingTimAkreditasi.php</code><br>• <code>GET /dosen/my-assignments</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Dosen login hanya melihat daftar butir penugasan yang aktif dan relevan untuk diisi narasi/evidence.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.5</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Peleburan Otorisasi ke Kaprodi</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menghapus role <code>reviewer</code> terpisah dari seluruh route middleware dan policy; mengalihkan seluruh hak asesmen dan review ke role <code>KAPRODI</code> dan <code>ADMINISTRATOR</code>.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>routes/api.php</code><br>• <code>SelfAssessmentPolicy.php</code><br>• <code>CheckRole.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Kaprodi dapat menugaskan diri sendiri sebagai PIC sekaligus memvalidasi nilai mandiri seluruh butir tim.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.6</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Tanggapan &amp; Klarifikasi Prodi</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Mengembangkan endpoint bagi Kaprodi untuk memberikan tanggapan resmi atas catatan review butir penilaian.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>SelfAssessmentController.php</code><br>• <code>PUT /self-assessment/{id}/penjelasan-prodi</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Tanggapan Kaprodi tersimpan di tabel <code>self_assessment</code> pada field <code>tanggapan_kaprodi</code>.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.7</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Pipeline Evidence SPMI Buka Tab Baru</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Memastikan modul SPMI berfungsi sebagai media penyimpanan link bukti mutu. Memformat tautan Google Drive agar siap dibuka langsung di tab baru.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>EvidenceSpmiController.php</code><br>• <code>POST /evidence-spmi</code><br>• <code>PUT /evidence-spmi/{id}</code></td>
      <td style="border: 1px solid #000; padding: 8px;">URL dokumen fisik/Google Drive tervalidasi dengan aman dan siap diakses via atribut <code>target="_blank"</code>.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.8</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Rekapitulasi Evidence Overview 4 Pilar</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menyajikan rekapitulasi kelengkapan berkas bukti mutu (Kebijakan, Manual, Standar, Formulir) per butir indikator akreditasi.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>EvidenceOverviewResource.php</code><br>• <code>GET /projects/{id}/evidence-overview</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Respons JSON menampilkan persentase bukti terisi dan memetakan butir mana yang belum ada dokumennya.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>1.9</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Status Proyek Tanpa Syarat SK</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Memperbarui alur perubahan status proyek akreditasi agar dapat ditandai "Selesai" tanpa kewajiban menginput nomor SK akreditasi dan tanggal verifikasi.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>UpdateProjectStatusRequest.php</code><br>• <code>PUT /projects/{id}/status</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Status proyek dapat berubah menjadi "Selesai" untuk kebutuhan simulasi borang internal prodi.</td>
    </tr>
  </tbody>
</table>

---

## 3. Rincian Lengkap Tugas: ORANG 2
### Integrasi Multi-API Eksternal, Engine Template Narasi & Manajemen Data Kosong

<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 8%;">No</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 22%;">Modul / Fitur</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Rincian Tugas Teknis</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Endpoint &amp; File Target</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 15%;">Kriteria Selesai (DoD)</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Integrasi Mahasiswa (API K1)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menarik data mahasiswa aktif, distribusi angkatan, dan jalur masuk (SNBP, SNBT, Mandiri) dari API Kelompok 1.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>AkademikApiService.php</code><br>• <code>GET /api/mahasiswa</code> (K1)</td>
      <td style="border: 1px solid #000; padding: 8px;">Data jumlah mahasiswa aktif per angkatan berhasil ditarik dan dihitung agregatnya.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Integrasi Prestasi Mahasiswa (API K1)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menarik data kejuaraan mahasiswa (lomba akademik/non-akademik, tingkat lokal/nasional/internasional, peringkat juara).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>AkademikApiService.php</code><br>• <code>GET /api/prestasi-mahasiswa</code> (K1)</td>
      <td style="border: 1px solid #000; padding: 8px;">Rekapitulasi prestasi mahasiswa per tingkat wilayah tersaji dalam data agregasi.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Integrasi Kurikulum &amp; CPL (API K1)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menarik kurikulum resmi, SK kurikulum, 8 CPL prodi, pemetaan CPL per matakuliah, dan struktur SKS praktikum/PBL.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>AkademikApiService.php</code><br>• <code>GET /api/cpl</code>, <code>GET /api/kurikulum</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Data CPL dan sebaran SKS mata kuliah siap diinjeksi ke narasi Kriteria 2 dan Suplemen 1–4.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.4</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Integrasi DTPS &amp; Dosen S3 (API K2)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menarik data 23 Dosen Tetap Program Studi (DTPS), kualifikasi S2/S3, sertifikasi dosen, dan jabatan akademik dari API Kelompok 2.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>DosenApiService.php</code><br>• <code>GET /api/dosen</code> (K2)</td>
      <td style="border: 1px solid #000; padding: 8px;">Data profil dosen tetap dan persentase dosen bergelar Doktor (S3) terhitung otomatis.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.5</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Integrasi Riset &amp; PkM Kolaboratif (API K2)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menarik data kegiatan penelitian (<code>id=1</code>) dan PkM (<code>id=2</code>), membedah relasi anggota untuk kolaborasi dosen-mahasiswa.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>DosenApiService.php</code><br>• <code>GET /api/kegiatan</code> (K2)</td>
      <td style="border: 1px solid #000; padding: 8px;">Terhitung jumlah riset dan PkM yang melibatkan mahasiswa secara aktif per tahun.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.6</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Integrasi Publikasi &amp; HKI (API K2)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Mengambil 175 publikasi jurnal (Scopus/SINTA), prosiding IEEE, paten/hak cipta DJKI, buku ISBN, dan kerjasama DUDIKA aktif.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>DosenApiService.php</code><br>• <code>GET /api/luaran</code>, <code>GET /api/kerja-sama</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Jumlah publikasi internasional bereputasi, nasional, dan perolehan HKI terhitung valid.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.7</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Klasifikasi Sumber Dana Hibah</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Mengelompokkan pendanaan riset &amp; PkM: dana mandiri, dana internal perguruan tinggi, dana hibah nasional, dan kemitraan internasional.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>DosenApiService.php</code><br>• <code>GET /api/kegiatan</code> (K2)</td>
      <td style="border: 1px solid #000; padding: 8px;">Data jumlah hibah lokal dan nasional terklasifikasi rapi untuk disuntikkan ke teks narasi.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.8</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Pustaka Template Narasi Borang</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menyusun draf template teks formal narasi akademik untuk seluruh subkriteria yang relevan (Kriteria 2, 3, 4, 6, dan Suplemen 1–5).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>NarasiTemplateService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Tersedia pustaka kalimat baku akademik siap pakai untuk penyusunan Laporan Evaluasi Diri (LED).</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.9</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Injeksi Angka Pakem ke Narasi</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Mengganti placeholder angka secara otomatis dengan data riil (misal: <code>{count_dtps}</code>, <code>{count_mahasiswa}</code>, <code>{rasio_rmd}</code>, <code>{total_scopus}</code>).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>NarasiTemplateService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Teks template narasi otomatis terisi angka agregasi riil dari API Kelompok 1 dan Kelompok 2.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.10</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Penanganan Status "Data Tidak Tersedia"</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Untuk indikator yang datanya belum ada di API (seperti tracer study/waktu tunggu): data tidak di-skip, melainkan berstatus *"Data tidak tersedia"* + penjelasan.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>NarasiTemplateService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Laporan borang tetap informatif; indikator kosong memiliki label dan teks narasi penjelasan standar.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.11</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Endpoint Narasi Subkriteria Fleksibel</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menyediakan endpoint untuk mengambil draf narasi awal terinjeksi data dan endpoint untuk menyimpan editan teks narasi oleh tim prodi.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>SubkriteriaNarasiController.php</code><br>• <code>GET /subkriteria/{id}/narasi-template</code><br>• <code>PUT /subkriteria/{id}/narasi</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Tim prodi/PIC dapat membaca narasi draf awal dan menyimpan kustomisasi kalimat penjelasan tambahan.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>2.12</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Caching &amp; Ketahanan Adapter API</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menerapkan caching (durasi 10–15 menit) menggunakan Laravel Cache untuk seluruh request ke API Kelompok 1 dan Kelompok 2 dengan fallback graceful.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>DosenApiService.php</code><br>• <code>AkademikApiService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Sistem tetap cepat dan tidak error saat server eksternal sedang mengalami gangguan/down.</td>
    </tr>
  </tbody>
</table>

---

## 4. Rincian Lengkap Tugas: ORANG 3
### Scoring Engine LAM-INFOKOM, Dashboard Terpadu & Refactoring Arsitektur Bersih MVC

<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 8%;">No</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 22%;">Modul / Fitur</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Rincian Tugas Teknis</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Endpoint &amp; File Target</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 15%;">Kriteria Selesai (DoD)</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Rumus Kuantitatif DTPR &amp; Rasio (2.2.A)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menerapkan formula matematis Rasio Dosen-Mahasiswa (RMD), persentase dosen S3, dan jabatan akademik lektor/guru besar (Bobot = 9).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ScoringCalculationService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Skor kuantitatif Butir 2.2.A terhitung otomatis skala 0–4 sesuai rumus LAM-INFOKOM.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Rumus Penelitian Dosen-Mhs (3.2.A &amp; B)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menerapkan rumus perhitungan keterlaksanaan riset sesuai roadmap (Bobot = 8) dan rasio pelibatan mahasiswa dalam riset (Bobot = 6).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ScoringCalculationService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Skor butir riset dosen dan mahasiswa terhitung otomatis berbasis data kegiatan live.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Rumus Publikasi &amp; HKI (3.2.C)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menerapkan formula produktivitas publikasi per dosen: pembobotan Scopus, SINTA, prosiding IEEE, paten, dan hak cipta DJKI (Bobot = 18).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ScoringCalculationService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Skor butir publikasi terhitung otomatis skala 0–4; menjadi penentu syarat perlu Unggul.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.4</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Rumus PkM &amp; Luaran Terapan (4.2.A-C)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menerapkan formula keterlaksanaan PkM (Bobot = 7), pelibatan mahasiswa (Bobot = 6), dan produk tepat guna ber-HKI (Bobot = 15).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ScoringCalculationService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Skor seluruh rangkaian kegiatan PkM terhitung otomatis skala 0–4.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.5</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Rumus Suplemen Sarjana (Suplemen 1–5)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menerapkan evaluasi otomatis MK inti komputasi, domain spesifik TRK, matematika diskrit, capstone project, dan adopsi produk industri (Bobot = 20).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ScoringCalculationService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Nilai 5 butir suplemen sarjana terhitung otomatis skala 0–4.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.6</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Agregasi Skor &amp; Predikat Kelulusan</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Mengagregasikan total skor terbobot (0–400 poin) dan memproyeksikan predikat resmi (Unggul ≥ 361, Baik Sekali 301 - 360, Baik 200 - 300).</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ScoringCalculationService.php</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Menghasilkan total skor capaian akreditasi dan predikat kelulusan prodi secara otomatis.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.7</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Validasi Syarat Perlu (Threshold Kriteria D)</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Memvalidasi threshold: jika skor total ≥ 361 namun butir wajib DTPR dan Publikasi &lt; 3.5, predikat otomatis turun ke *Baik Sekali*.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ScoringCalculationService.php</code><br>• <code>GET /projects/{id}/scoring-simulation</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Pengecekan aturan threshold LAM-INFOKOM berjalan akurat sesuai aturan akreditasi.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.8</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Endpoint Composite Overview</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Mengembangkan endpoint efisien yang merangkum identitas proyek, progres 9 kriteria, rekapitulasi bukti, dan estimasi skor dalam 1 request.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ProjectAkreditasiController.php</code><br>• <code>GET /projects/{id}/composite-overview</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Frontend dapat memuat seluruh dashboard utama hanya dengan 1 kali pemanggilan API.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.9</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Endpoint Review Summary Penilaian</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Menyediakan endpoint rekapitulasi skor per kriteria, catatan masukan Kaprodi, dan daftar tanggapan prodi untuk evaluasi berkala.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>ProjectAkreditasiController.php</code><br>• <code>GET /projects/{id}/review-summary</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Tersedia ringkasan skor dan feedback evaluasi sebelum borang difinalisasi.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.10</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Refactoring Query Controller ke Model</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Memindahkan seluruh query builder (<code>where</code>, <code>with</code>, <code>withCount</code>, agregasi) dari Controller ke <strong>Local Scopes pada Model Eloquent</strong>.</td>
      <td style="border: 1px solid #000; padding: 8px;">• Seluruh file di <code>app/Models/</code><br>• Controller di <code>app/Http/Controllers/Api/</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Controller bersih dari query database langsung; query terpusat di Model Scopes.</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.11</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Standardisasi Thin Controller &amp; Enkapsulasi</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Merampingkan Controller agar murni bertugas mengatur alur HTTP (validasi request, panggil service/model, return API Resource JSON).</td>
      <td style="border: 1px solid #000; padding: 8px;">• Seluruh Controller di <code>app/Http/Controllers/Api/</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Memenuhi kaidah Clean Code MVC dan prinsip enkapsulasi OOP (<em>access modifiers</em> rapi).</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><strong>3.12</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Update Spesifikasi Swagger OpenAPI 3.0</strong></td>
      <td style="border: 1px solid #000; padding: 8px;">Memperbarui anotasi Swagger pada <code>app/Docs/AkreditasiDocs.php</code> untuk seluruh endpoint baru dan meregenerasi dokumentasi L5-Swagger.</td>
      <td style="border: 1px solid #000; padding: 8px;">• <code>AkreditasiDocs.php</code><br>• <code>api-docs.json</code><br>• <code>php artisan l5-swagger:generate</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Dokumentasi Swagger interaktif terbarui 100% dan siap dipakai oleh frontend developer.</td>
    </tr>
  </tbody>
</table>
