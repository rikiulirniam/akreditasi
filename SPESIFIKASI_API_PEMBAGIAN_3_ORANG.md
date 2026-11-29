# SPESIFIKASI TEKNIS REST API & PEMBAGIAN TUGAS (3 PENGEMBANG)
## Sistem Penjaminan Mutu & Akreditasi Program Studi (LAM-INFOKOM 2.1)
### Format Standar Kisi-Kisi LKS Web Technologies 2025 (Tabel Bergaris Penuh)

> **Panduan Copy ke Docs:** Seluruh tabel di dalam dokumen ini telah dilengkapi dengan garis tepi tegas (`border="1"` dan `border: 1px solid #000`). Ketika di-copy dan di-paste ke **Google Docs** atau **Microsoft Word**, seluruh garis kolom dan baris akan langsung tampil jelas secara otomatis.

---

# BAGIAN 1: PENGEMBANG 1 (ORANG 1)
### Domain: Tata Kelola Proyek, Penugasan Dosen, Otorisasi Kaprodi & Pipeline Evidence Mutu

---

### A1: Ambil Daftar Versi Instrumen (Aktif & Arsip)
**`GET /api/v1/master/versi-instrumen`**

Menampilkan seluruh versi instrumen akreditasi yang tersimpan di sistem, membedakan antara instrumen yang sedang aktif digunakan (`status_aktif: true`) dan instrumen lama sebagai contoh arsip komparasi (`status_aktif: false`).

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Token JWT semua pengguna terotentikasi</td>
    </tr>
  </tbody>
</table>

#### A1a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Daftar versi instrumen berhasil diambil",
  "data": [
    {
      "id": 1,
      "nomor_versi": "2.1",
      "nama_lembaga": "LAM-INFOKOM",
      "status_aktif": true,
      "keterangan": "Instrumen Akreditasi Program Studi Sarjana Terapan TRK (Aktif)",
      "tanggal_berlaku": "2026-01-25"
    },
    {
      "id": 2,
      "nomor_versi": "2.0",
      "nama_lembaga": "LAM-INFOKOM",
      "status_aktif": false,
      "keterangan": "Instrumen Akreditasi Versi Lama (Contoh Arsip Komparasi)",
      "tanggal_berlaku": "2022-06-01"
    }
  ]
}
```

---

### A2: Ambil Modul Statis Non-Handle (Placeholder Kriteria 5)
**`GET /api/v1/projects/{id}/placeholder-modules`**

Menyajikan data statis display Kriteria 5 (Tata Pamong, Keuangan, Sarpras: 10 butir, 40 poin) yang tidak dikelola oleh mitra, sehingga sidebar dan navigasi frontend tetap menampilkan 9 kriteria utuh tanpa form input transaksi yang rumit.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### A2a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Data placeholder kriteria non-handle berhasil diambil",
  "data": {
    "project_id": 1,
    "kriteria": [
      {
        "kode_kriteria": "K5",
        "nama_kriteria": "Akuntabilitas (Tata Pamong, Keuangan, Sarpras)",
        "total_bobot": 40,
        "is_placeholder": true,
        "catatan_sistem": "Komponen Read-Only LAM-INFOKOM (Data dikelola oleh SPMI Pusat Polines)",
        "subkriteria": [
          {
            "kode_subkriteria": "5.1",
            "nama_subkriteria": "Standar Tata Kelola Otonom & Transparan",
            "is_editable": false,
            "status": "Statis / Read-Only"
          },
          {
            "kode_subkriteria": "5.2",
            "nama_subkriteria": "Sarana, Prasarana, dan Keuangan",
            "is_editable": false,
            "status": "Statis / Read-Only"
          }
        ]
      }
    ]
  }
}
```

---

### A3: Batch Penugasan Dosen (Plotting PJ & PIC)
**`POST /api/v1/projects/{id}/mapping-tim`**

Menugaskan satu atau banyak dosen sekaligus sebagai Penanggung Jawab (PJ) atau Pelaksana (PIC) untuk butir-butir indikator akreditasi aktif. Role yang diizinkan untuk di-assign hanya `PJ` dan `PIC`.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Khusus role Administrator dan Kaprodi</td>
    </tr>
  </tbody>
</table>

#### Body (JSON)
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 30%;">Field</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Tipe Data</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 50%;">Aturan Validasi & Deskripsi</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>assignments</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>array</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, array berisi daftar objek penugasan dosen (minimal 1)</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>assignments.*.id_user</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>integer</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, ID user/dosen penerima tugas penelaahan butir</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>assignments.*.id_indikator</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>integer</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, ID butir indikator akreditasi yang ditugaskan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>assignments.*.role</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, harus bernilai <code>PJ</code> (Penanggung Jawab) atau <code>PIC</code> (Pelaksana)</td>
    </tr>
  </tbody>
</table>

#### A3a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">201 Created</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Penugasan tim akreditasi berhasil disimpan",
  "data": {
    "total_assigned": 2,
    "assignments": [
      {
        "id": 15,
        "id_project": 1,
        "id_user": 10,
        "id_indikator": 4,
        "role": "PJ",
        "created_at": "2026-11-24T10:00:00Z"
      },
      {
        "id": 16,
        "id_project": 1,
        "id_user": 12,
        "id_indikator": 4,
        "role": "PIC",
        "created_at": "2026-11-24T10:00:00Z"
      }
    ]
  }
}
```

#### A3b: Respons Validasi Gagal (Role Selain PJ/PIC)
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #b30000;">422 Unprocessable Entity</td>
  </tr>
</table>

```json
{
  "success": false,
  "message": "Validasi gagal: Role penugasan tidak valid",
  "errors": {
    "assignments.0.role": ["Field role harus bernilai PJ atau PIC."]
  }
}
```

---

### A4: Ambil Penugasan Dosen Login (My Assignments)
**`GET /api/v1/dosen/my-assignments`**

Menampilkan daftar butir indikator yang ditugaskan kepada dosen yang sedang login. **Endpoint ini secara otomatis menyaring dan mengecualikan seluruh indikator dari Kriteria Statis (Tata Pamong, Keuangan, Sarpras)** sehingga dosen hanya melihat butir aktif yang relevan untuk diisi narasi/evidence.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Dosen, Kaprodi, Administrator</td>
    </tr>
  </tbody>
</table>

#### A4a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Daftar penugasan indikator aktif berhasil diambil",
  "data": {
    "total_tugas": 2,
    "assignments": [
      {
        "id_mapping": 16,
        "id_project": 1,
        "nama_project": "Akreditasi TRK 2026",
        "role_penugasan": "PIC",
        "indikator": {
          "id": 4,
          "kode_indikator": "2.1.B",
          "nomor_urut": "14",
          "bobot": 4,
          "deskripsi": "Standar isi pembelajaran & kurikulum OBE KKNI Level 6 dan rumusan CPL",
          "kriteria": "Kriteria 2: Relevansi Pendidikan",
          "status_narasi": "Belum Terisi",
          "status_evidence": "Belum Terunggah"
        }
      },
      {
        "id_mapping": 18,
        "id_project": 1,
        "nama_project": "Akreditasi TRK 2026",
        "role_penugasan": "PJ",
        "indikator": {
          "id": 8,
          "kode_indikator": "3.2.C",
          "nomor_urut": "38",
          "bobot": 18,
          "deskripsi": "Produktivitas Publikasi Ilmiah Scopus/SINTA & HKI Dosen-Mahasiswa",
          "kriteria": "Kriteria 3: Relevansi Penelitian",
          "status_narasi": "Tersedia Otomatis",
          "status_evidence": "Terisi"
        }
      }
    ]
  }
}
```

---

### A5: Tanggapan & Klarifikasi Resmi Kaprodi atas Review
**`PUT /api/v1/self-assessment/{id}/penjelasan-prodi`**

Menyimpan tanggapan atau sanggahan resmi dari Kaprodi terhadap catatan review butir penilaian mandiri.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Khusus role Kaprodi dan Administrator</td>
    </tr>
  </tbody>
</table>

#### Body (JSON)
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 30%;">Field</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Tipe Data</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 50%;">Aturan Validasi & Deskripsi</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>tanggapan_kaprodi</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, minimal 5 karakter kalimat tanggapan/klarifikasi prodi</td>
    </tr>
  </tbody>
</table>

#### A5a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Tanggapan Kaprodi berhasil disimpan",
  "data": {
    "id": 12,
    "id_project": 1,
    "id_indikator": 4,
    "catatan_reviewer": "Perlu tambahan berkas SK Kurikulum OBE terbaru.",
    "tanggapan_kaprodi": "SK Kurikulum OBE 2024 dan Berita Acara DUDIKA telah disematkan pada tautan bukti pilar 2.",
    "updated_at": "2026-11-24T10:15:00Z"
  }
}
```

#### A5b: Respons Ditolak (Bukan Kaprodi/Admin)
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #b30000;">403 Forbidden</td>
  </tr>
</table>

```json
{
  "success": false,
  "message": "Akses ditolak: Hanya Kaprodi atau Administrator yang berhak mengisi tanggapan prodi"
}
```

---

### A6: Simpan / Upload Tautan Dokumen Evidence SPMI
**`POST /api/v1/evidence-spmi`**

Menyimpan atau memperbarui tautan dokumen bukti mutu institusi (Google Drive / tautan dokumen PDF). **Tautan URL divalidasi dengan aman agar frontend dapat langsung membukanya di tab baru (`target="_blank"`)**.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### Body (JSON)
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 30%;">Field</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Tipe Data</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 50%;">Aturan Validasi & Deskripsi</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>project_id</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>integer</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, ID Project Akreditasi yang sah</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>link_bukti_evaluasi</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string (url)</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, format URL Google Drive / dokumen evaluasi valid</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>deskripsi_bukti_evaluasi</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Opsional, keterangan berkas evaluasi</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>link_dokumen_kebijakan</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string (url)</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Opsional, format URL Google Drive berkas kebijakan/standar</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>link_dokumen_manual</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string (url)</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Opsional, format URL Google Drive berkas SOP/manual mutu</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>link_dokumen_formulir</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string (url)</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Opsional, format URL Google Drive formulir monitoring</td>
    </tr>
  </tbody>
</table>

#### A6a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">201 Created</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Data evidence SPMI berhasil disimpan",
  "data": {
    "id": 1,
    "project_id": 1,
    "link_bukti_evaluasi": "https://drive.google.com/file/d/1abc.../view",
    "deskripsi_bukti_evaluasi": "Laporan Hasil Audit Mutu Internal Prodi TRK 2024",
    "link_dokumen_kebijakan": "https://drive.google.com/file/d/2def.../view",
    "updated_at": "2026-11-24T10:30:00Z"
  }
}
```

---

### A7: Rekapitulasi Dokumen Evidence Overview 4 Pilar
**`GET /api/v1/projects/{id}/evidence-overview`**

Menampilkan rekapitulasi kelengkapan 4 pilar bukti mutu (Kebijakan, Manual, Standar, Formulir) per project akreditasi, memetakan indikator mana yang sudah terunggah buktinya dan mana yang masih kosong.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### A7a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Rekapitulasi evidence overview berhasil diambil",
  "data": {
    "project": {
      "id": 1,
      "nama_project": "Akreditasi TRK 2026",
      "status_project": "Pengisian"
    },
    "kelengkapan_pilar": {
      "total_pilar": 4,
      "terisi": 3,
      "persentase": "75.0%"
    },
    "evidence_pilar": {
      "pilar_1_evaluasi": {
        "status": "Terisi",
        "url": "https://drive.google.com/file/d/1abc.../view",
        "deskripsi": "Laporan Hasil AMI 2024"
      },
      "pilar_2_kebijakan": {
        "status": "Terisi",
        "url": "https://drive.google.com/file/d/2def.../view",
        "deskripsi": "SK Standar Mutu Pendidikan Polines"
      },
      "pilar_3_manual": {
        "status": "Terisi",
        "url": "https://drive.google.com/file/d/3ghi.../view",
        "deskripsi": "Manual Penjaminan Mutu Internal"
      },
      "pilar_4_formulir": {
        "status": "Belum Terisi",
        "url": null,
        "deskripsi": null
      }
    }
  }
}
```

---

### A8: Perbarui Status Proyek (Selesai Tanpa Syarat SK)
**`PUT /api/v1/projects/{id}/status`**

Memperbarui status proyek akreditasi. Sesuai arahan klien, proyek dapat ditandai *"Selesai"* untuk kebutuhan simulasi borang internal tanpa kewajiban menginput nomor SK akreditasi terlebih dahulu.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator dan Kaprodi</td>
    </tr>
  </tbody>
</table>

#### Body (JSON)
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 30%;">Field</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Tipe Data</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 50%;">Aturan Validasi & Deskripsi</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>status_project</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, harus bernilai <code>Draft</code>, <code>Pengisian</code>, <code>Review</code>, atau <code>Selesai</code></td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>nomor_sk</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Opsional / Nullable</strong>, nomor SK resmi (jika ada)</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>tanggal_kedaluwarsa</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string (date)</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Opsional / Nullable</strong>, format tanggal <code>YYYY-MM-DD</code></td>
    </tr>
  </tbody>
</table>

#### A8a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Status proyek akreditasi berhasil diperbarui menjadi Selesai",
  "data": {
    "id": 1,
    "nama_project": "Akreditasi TRK 2026",
    "status_project": "Selesai",
    "nomor_sk": null,
    "updated_at": "2026-11-24T11:00:00Z"
  }
}
```

---
---

# BAGIAN 2: PENGEMBANG 2 (ORANG 2)
### Domain: Integrasi Multi-API Eksternal, Engine Template Narasi & Manajemen Data Kosong

---

### B1: Ambil Data Profil Dosen & DTPS (API Kelompok 2)
**`GET /api/v1/external/dosen`**

Menarik dan mengagregasikan 23 data Dosen Tetap Program Studi (DTPS) dari server live `https://tridharma.fayra.my.id/api/dosen`, mengelompokkan kualifikasi S2/S3, jabatan fungsional, dan sertifikasi.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### B1a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Data dosen DTPS berhasil diambil dari API Tridharma",
  "data": {
    "total_dosen": 23,
    "total_s3_doktor": 5,
    "persentase_s3": "21.74%",
    "jabatan_fungsional": {
      "guru_besar": 1,
      "lektor_kepala": 6,
      "lektor": 11,
      "asisten_ahli": 5
    },
    "dosen_tersertifikasi": 19,
    "daftar_dosen": [
      {
        "nidn": "0012058001",
        "nama": "Dr. Eng. Riki Ulir, M.T.",
        "pendidikan_terakhir": "S3",
        "jabatan_akademik": "Lektor Kepala",
        "status_dosen": "DTPS"
      }
    ]
  }
}
```

---

### B2: Ambil Data Agregat Riset, PkM, Publikasi & Hibah (API Kelompok 2)
**`GET /api/v1/external/tridharma-summary`**

Mengambil data 175 publikasi (Scopus/SINTA), prosiding IEEE, perolehan HKI, kerjasama kemitraan, serta klasifikasi sumber dana hibah (lokal mandiri, internal institusi, dan hibah nasional).

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### B2a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Ringkasan Tridharma berhasil diambil dari API Kelompok 2",
  "data": {
    "penelitian": {
      "total_kegiatan": 42,
      "melibatkan_mahasiswa": 35,
      "hibah_nasional_bima": 8,
      "hibah_internal_polines": 26,
      "mandiri": 8
    },
    "pkm": {
      "total_kegiatan": 28,
      "melibatkan_mahasiswa": 24,
      "hibah_pkm_nasional": 4,
      "hibah_internal": 24
    },
    "publikasi": {
      "jurnal_internasional_scopus": 18,
      "jurnal_nasional_sinta": 64,
      "prosiding_seminar_ieee": 32,
      "buku_isbn": 12
    },
    "hki": {
      "paten_terdaftar": 3,
      "hak_cipta_program_komputer": 22
    },
    "kerjasama_dudika_aktif": 15
  }
}
```

---

### B3: Ambil Draf Template Narasi Terinjeksi Nilai Pakem
**`GET /api/v1/projects/{id}/subkriteria/{id}/narasi-template`**

Menghasilkan draf teks narasi akademik baku untuk subkriteria akreditasi tertentu yang secara otomatis **menyisipkan angka-angka riil pakem** dari API K1 & K2. **Jika suatu data belum tersedia di API (seperti tracer study), endpoint menyajikannya secara elegan dengan status *"Data tidak tersedia"* tanpa error.**

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### B3a: Respons Sukses (Contoh Subkriteria 2.2: Dosen & Rasio)
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Template narasi subkriteria berhasil di-generate",
  "data": {
    "subkriteria_id": 4,
    "kode_subkriteria": "2.2",
    "nama_subkriteria": "Dosen Tetap & Pelaksanaan Pembelajaran",
    "status_ketersediaan_data": "Tersedia Lengkap",
    "variabel_pakem": {
      "count_dtps": 23,
      "count_mahasiswa": 345,
      "rasio_rmd": "1:15.0",
      "count_s3": 5,
      "persen_s3": "21.7%"
    },
    "draf_narasi": "Program Studi Teknologi Rekayasa Komputer didukung oleh 23 Dosen Tetap Program Studi (DTPS) yang memenuhi kualifikasi standar keilmuan informatika dan komputer. Dari total tersebut, sebanyak 5 dosen (21.7%) telah berkualifikasi Doktor (S3), dan 19 dosen telah memiliki Sertifikat Pendidik Profesional. Rasio Dosen terhadap Mahasiswa aktif tercatat sebesar 1:15.0, yang memenuhi ambang batas ideal kecukupan beban kerja Tri Dharma Perguruan Tinggi sesuai regulasi LAM-INFOKOM."
  }
}
```

#### B3b: Respons Sukses (Contoh Data Kosong: Tracer Study)
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Template narasi dihasilkan dengan catatan data parsial",
  "data": {
    "subkriteria_id": 6,
    "kode_subkriteria": "2.4",
    "nama_subkriteria": "Keluaran dan Capaian Lulusan (Tracer Study)",
    "status_ketersediaan_data": "Data tidak tersedia di API Akademik",
    "variabel_pakem": {
      "masa_tunggu_bulan": "Data tidak tersedia",
      "kesesuaian_bidang": "Data tidak tersedia"
    },
    "draf_narasi": "Data pelacakan masa tunggu lulusan dan kesesuaian bidang kerja alumni saat ini berstatus [Data tidak tersedia] pada sinkronisasi API Akademik. Unit Pengelola Program Studi sedang melaksanakan survei tracer study mandiri untuk periode kelulusan tahun berjalan, dan dokumen analisis survei manual akan disematkan pada lampiran berkas prodi."
  }
}
```

---

### B4: Simpan Penyesuaian Kalimat Narasi Subkriteria
**`PUT /api/v1/projects/{id}/subkriteria/{id}/narasi`**

Menyimpan draf narasi yang telah disunting atau diperkaya dengan kalimat penjelasan tambahan oleh Dosen PIC atau Kaprodi.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen PIC</td>
    </tr>
  </tbody>
</table>

#### Body (JSON)
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 30%;">Field</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 20%;">Tipe Data</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 50%;">Aturan Validasi & Deskripsi</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>narasi_disunting</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Wajib, minimal 20 karakter teks narasi hasil kustomisasi pengguna</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>catatan_revisi</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>string</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Opsional, catatan pendukung dari PIC penyunting</td>
    </tr>
  </tbody>
</table>

#### B4a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Narasi subkriteria berhasil disimpan",
  "data": {
    "subkriteria_id": 4,
    "project_id": 1,
    "narasi_final": "Program Studi Teknologi Rekayasa Komputer didukung oleh 23 Dosen Tetap Program Studi (DTPS)... [Teks tambahan penjelasan laboratorium IoT telah dimasukkan]",
    "disunting_oleh": "Dr. Eng. Riki Ulir, M.T.",
    "updated_at": "2026-11-24T11:20:00Z"
  }
}
```

---
---

# BAGIAN 3: PENGEMBANG 3 (ORANG 3)
### Domain: Scoring Engine Kuantitatif LAM-INFOKOM, Dashboard Terpadu & Refactoring Arsitektur Bersih MVC

---

### C1: Simulasi Perhitungan Skor Kuantitatif LAM-INFOKOM
**`GET /api/v1/projects/{id}/scoring-simulation`**

Menghitung skor kuantitatif skala 0–4 secara otomatis berdasarkan formula baku matriks LAM-INFOKOM 2.1 untuk butir-butir kuantitatif yang datanya tersedia dari API K1 & K2 (RMD, DTPS S3, Publikasi, HKI, PkM, dan Suplemen).

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### C1a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Simulasi scoring kuantitatif berhasil dikalkulasi",
  "data": {
    "project_id": 1,
    "total_skor_terbobot": 368.50,
    "skor_maksimal": 400.00,
    "predikat_proyeksi": "Terakreditasi Unggul",
    "threshold_syarat_unggul": {
      "terpenuhi": true,
      "kriteria_d_dtps_ge_3_5": true,
      "kriteria_d_publikasi_ge_3_5": true,
      "catatan": "Seluruh batas ambang syarat perlu terakreditasi unggul telah terpenuhi"
    },
    "rincian_butir_kuantitatif": [
      {
        "kode_butir": "2.2.A",
        "elemen": "Dosen Tetap (DTPR) & Rasio RMD",
        "bobot": 9,
        "nilai_mentah": 4.00,
        "skor_terbobot": 36.00,
        "formula": "RMD = 15.0 (Skor 4.0 karena 12 <= RMD <= 20); Persen S3 = 21.7%"
      },
      {
        "kode_butir": "3.2.C",
        "elemen": "Produktivitas Publikasi & HKI",
        "bobot": 18,
        "nilai_mentah": 3.75,
        "skor_terbobot": 67.50,
        "formula": "Publikasi Scopus = 18; SINTA = 64; HKI = 25 (Skor 3.75)"
      },
      {
        "kode_butir": "4.2.C",
        "elemen": "Dampak & Luaran PkM Ber-HKI",
        "bobot": 15,
        "nilai_mentah": 3.50,
        "skor_terbobot": 52.50,
        "formula": "Luaran PkM diadopsi mitra = 12 kegiatan"
      },
      {
        "kode_butir": "Suplemen 1-5",
        "elemen": "Suplemen Program Sarjana Infokom",
        "bobot": 20,
        "nilai_mentah": 4.00,
        "skor_terbobot": 80.00,
        "formula": "MK Inti, Domain TRK, Capstone, dan Produk Terapan terpenuhi lengkap"
      }
    ]
  }
}
```

---

### C2: Composite Overview (1 Endpoint untuk Dashboard Utama)
**`GET /api/v1/projects/{id}/composite-overview`**

Menggabungkan profil proyek, ringkasan progres 9 kriteria, status bukti mutu 4 pilar, dan skor simulasi sementara dalam **1 kali pemanggilan API efisien untuk meminimalkan beban waterfall request pada frontend**.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### C2a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Composite overview berhasil diambil",
  "data": {
    "project": {
      "id": 1,
      "nama_project": "Akreditasi TRK 2026",
      "program_studi": "Teknologi Rekayasa Komputer",
      "jenjang": "Sarjana Terapan",
      "status_project": "Pengisian"
    },
    "ringkasan_kriteria": {
      "total_kriteria": 9,
      "kriteria_aktif": 8,
      "kriteria_placeholder": 1,
      "total_butir": 82,
      "butir_terisi_narasi": 64,
      "persentase_pengisian": "78.0%"
    },
    "ringkasan_evidence": {
      "total_pilar": 4,
      "pilar_terisi": 3,
      "status_kelengkapan": "75.0%"
    },
    "estimasi_skor": {
      "skor_sementara": 368.50,
      "predikat_sementara": "Terakreditasi Unggul"
    }
  }
}
```

---

### C3: Ringkasan Catatan Evaluasi & Review Summary
**`GET /api/v1/projects/{id}/review-summary`**

Menampilkan rekapitulasi nilai mandiri, catatan masukan Kaprodi, dan tanggapan prodi per butir indikator sebelum borang difinalisasi.

#### Request Headers
<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Header</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 25%;">Nilai / Tipe</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 15%;">Wajib</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 35%;">Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Accept</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>application/json</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Tipe konten respons yang diharapkan</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px;"><code>Authorization</code></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Bearer &lt;TOKEN&gt;</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">Ya</td>
      <td style="border: 1px solid #000; padding: 8px;">Role: Administrator, Kaprodi, Dosen</td>
    </tr>
  </tbody>
</table>

#### C3a: Respons Sukses
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000; margin-bottom: 6px;">
  <tr>
    <td style="border: 1px solid #000; width: 20%; font-weight: bold; background-color: #f2f2f2;">Status Code</td>
    <td style="border: 1px solid #000; font-weight: bold; color: #0b6623;">200 OK</td>
  </tr>
</table>

```json
{
  "success": true,
  "message": "Review summary berhasil diambil",
  "data": {
    "project_id": 1,
    "total_butir_dinilai": 72,
    "total_skor_terbobot": 368.50,
    "predikat": "Terakreditasi Unggul",
    "catatan_evaluasi": [
      {
        "kode_indikator": "2.1.B",
        "catatan_kaprodi": "Pastikan SK Kurikulum OBE 2024 terlampir di Google Drive pilar 2",
        "tanggapan_pic": "Telah dilampirkan tautan SK pada pilar kebijakan",
        "status": "Selesai"
      }
    ]
  }
}
```

---

## 4. Matriks Ringkas Pembagian Endpoint (3 Orang)

<table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; border: 1px solid #000;">
  <thead>
    <tr style="background-color: #f2f2f2;">
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 8%;">No</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 18%;">Pengembang</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 40%;">Modul / Rute Utama</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: center; width: 12%;">Method</th>
      <th style="border: 1px solid #000; padding: 8px; text-align: left; width: 22%;">Fungsi Kunci</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">1</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/master/versi-instrumen</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Status aktif vs arsip instrumen</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">2</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/placeholder-modules</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Kriteria statis Tata Pamong/Sarpras</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">3</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/mapping-tim</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>POST</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Penugasan dosen PJ &amp; PIC</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">4</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/dosen/my-assignments</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Filter tugas dosen non-statis</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">5</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/self-assessment/{id}/penjelasan-prodi</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>PUT</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Tanggapan &amp; klarifikasi Kaprodi</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">6</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/evidence-spmi</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>POST</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Simpan link bukti Google Drive</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">7</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/evidence-overview</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Rekapitulasi 4 pilar bukti mutu</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">8</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 1</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/status</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>PUT</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Status proyek selesai tanpa SK</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">9</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/external/dosen</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Adapter data 23 DTPS &amp; S3 K2</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">10</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/external/tridharma-summary</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Agregasi riset, PkM, publikasi, hibah</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">11</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/subkriteria/{id}/narasi-template</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Draf narasi terinjeksi angka pakem</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">12</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 2</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/subkriteria/{id}/narasi</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>PUT</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Simpan editan narasi subkriteria</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">13</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/scoring-simulation</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Hitung skor kuantitatif LAM-INFOKOM</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">14</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/composite-overview</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">1 endpoint komposit dashboard frontend</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">15</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>/api/v1/projects/{id}/review-summary</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>GET</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Ringkasan nilai &amp; review Kaprodi</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">16</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Local Scopes &amp; Clean Code Refactoring</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>PHP</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Pindahkan query Controller ke Model</td>
    </tr>
    <tr>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;">17</td>
      <td style="border: 1px solid #000; padding: 8px;"><strong>Orang 3</strong></td>
      <td style="border: 1px solid #000; padding: 8px;"><code>Regenerasi Swagger OpenAPI 3.0</code></td>
      <td style="border: 1px solid #000; padding: 8px; text-align: center;"><code>ARTISAN</code></td>
      <td style="border: 1px solid #000; padding: 8px;">Update dokumentasi interaktif API</td>
    </tr>
  </tbody>
</table>
