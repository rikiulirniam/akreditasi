# Panduan Lengkap Integrasi REST API (Frontend Developer Guide)
### Sistem Penjaminan Mutu Internal (SPMI) & Akreditasi Program Studi (LAM-INFOKOM 2.1)

Dokumentasi ini disusun khusus sebagai **panduan integrasi resmi bagi Pengembang / Agent Frontend (React, Vue, Next.js, Nuxt, atau Mobile)**. Seluruh endpoint, parameter, tipe data TypeScript, dan contoh JSON di bawah ini **100% akurat dan terverifikasi sesuai rute aktif pada backend Laravel**.

---

## ⚠️ RINGKASAN PERUBAHAN KRUSIAL (FRONTEND DEVELOPER & AGENT BRIEF)
Harap perhatikan perubahan bisnis dan arsitektur penting berikut sebelum menghubungkan UI:

1. **Peleburan Role Reviewer ke Kaprodi (Modul Abi & Rafael Selesai):**
   * Peran Reviewer independen ditiadakan; hak review, pemberian catatan, revisi, dan verifikasi butir kini dipegang oleh role **`KAPRODI`** (bersama `ADMINISTRATOR`).
   * Kaprodi dapat menugaskan dirinya sendiri sebagai PIC butir di plotting tim (`POST /projects/{id}/mapping-tim`) sekaligus menilai butir PIC lain (`POST /self-assessment`).
   * Klarifikasi/tanggapan atas catatan reviewer diisi lewat endpoint `PUT /self-assessment/{id}/penjelasan-prodi`.
   * Rekapitulasi nilai dan status penilaian dapat dipanggil melalui `GET /projects/{id}/review-summary`.
2. **Status "Selesai" Tanpa Syarat Nomor SK (Modul Sean Selesai):**
   * Endpoint `PATCH /projects/{id}/status` dapat mengubah status menjadi `Selesai` **tanpa** mewajibkan `nomor_sk_akreditasi` dan `tanggal_verifikasi_akreditasi` (kedua field bersifat opsional karena fokus pengumpulan data internal).
3. **Optimasi Frontend: Composite Overview Endpoint (Modul Kavindra Selesai):**
   * **Gunakan `GET /projects/{id}/composite-overview`** pada halaman utama / overview project. Endpoint ini menggabungkan profil project, progress keterisian 9 kriteria, ringkasan evidence, dan skor dalam **1 request** (tidak perlu lagi memanggil 4 endpoint terpisah).
4. **Template Narasi Dosen / Subkriteria dengan Angka Pakem (Modul Kavindra Selesai):**
   * Tersedia endpoint `GET /projects/{id}/subkriteria/{subkriteriaId}/narasi-template` untuk menarik draft narasi otomatis yang sudah disuntikkan data agregasi dari Kelompok 2 (jumlah dosen, kualifikasi S3, rasio).
   * Kaprodi / Dosen PIC dapat mengedit teks narasi via `PUT /projects/{id}/subkriteria/{subkriteriaId}/narasi`.
5. **Simulasi Skor SDM Dosen LAM-INFOKOM Otomatis (Modul Sean Selesai):**
   * Endpoint `GET /projects/{id}/scoring-simulation` menghitung rumus kuantitatif RMD (Rasio Mahasiswa:Dosen), PDS3 (Doktor), dan PJLK (Lektor Kepala/Guru Besar) dari data live Kelompok 2 (skala 0–4), lengkap dengan flag `minimum_not_met` jika dosen < 5.
6. **Modul Placeholder Non-Handle (Modul Abi Selesai):**
   * Endpoint `GET /projects/{id}/placeholder-modules` menyajikan metadata read-only untuk kriteria yang tidak dikelola mitra (C.2 Tata Pamong & C.5 Keuangan/Sarpras) agar 9 kriteria tetap tampil utuh di UI saat PBL Expo.
7. **Penyederhanaan SPMI (Modul Faqih Selesai):**
   * SPMI difokuskan sebagai repositori berkas/link evidence mutu per indikator (`/evidence-spmi`). Siklus audit internal (AMI/RTM) tetap dapat diakses via `/spmi-audit` jika diperlukan.
8. **Master Data Statis LAM-INFOKOM 2.1 TRK (Modul Aini Selesai):**
   * Gunakan `GET /instrumen/active-static` atau `GET /master/instrumen/active-static` untuk memuat struktur instrumen aktif langsung tanpa seleksi multi-jenjang. Lembar Prodi manual ditiadakan.

---

## 1. Konfigurasi Lingkungan (Environment Setup)

Frontend dapat menghubungkan aplikasi ke backend menggunakan konfigurasi berikut:

* **Production Base URL (`base_url`):** `https://akreditasi.fayra.my.id/api/v1`
* **Local Development Base URL (`base_url`):** `http://127.0.0.1:8000/api/v1`
* **Akademik API:** `https://akademik.fayra.my.id/api`
* **Tridharma API:** `https://tridharma.fayra.my.id/api`
* **SSO Auth Base URL:** `https://akademik.fayra.my.id/api/auth`
* **Format Data:** JSON (`Accept: application/json`, `Content-Type: application/json`)
* **Metode Autentikasi:** JWT Bearer Token (`Authorization: Bearer <access_token>`)
* **Masa Berlaku Token:** 3600 detik (1 Jam)

Semua route akreditasi menggunakan prefix `/api/v1` dan middleware JWT `jwt.auth`. Daftar project berikut mengikuti route aktif di `routes/api.php`.

### Route Project Akreditasi Aktif

| Method | Endpoint | Role pada route |
| :---: | :--- | :--- |
| `GET` | `/projects` | Administrator, Kaprodi, Dosen |
| `GET` | `/projects/{id}` | Administrator, Kaprodi, Dosen |
| `POST` | `/projects` | Administrator, Kaprodi |
| `POST` | `/projects/quick-create` | Administrator, Kaprodi |
| `PUT`, `PATCH`, `DELETE` | `/projects/{id}` | Administrator, Kaprodi |
| `GET` | `/projects/{id}/mapping-tim` | Administrator, Kaprodi, Dosen |
| `POST` | `/projects/{id}/mapping-tim` | Administrator, Kaprodi |
| `GET` | `/projects/{id}/placeholder-modules` | Administrator, Kaprodi, Dosen |
| `GET` | `/projects/{id}/review-summary` | Administrator, Kaprodi, Dosen |
| `GET` | `/projects/{id}/dashboard-progress` | Administrator, Kaprodi, Dosen |
| `GET` | `/projects/{id}/readiness` | Administrator, Kaprodi, Dosen |
| `GET` | `/projects/{id}/composite-overview` | Administrator, Kaprodi, Dosen |
| `GET` | `/projects/{id}/subkriteria/{subkriteriaId}/narasi-template` | Administrator, Kaprodi, Dosen |
| `PUT` | `/projects/{id}/subkriteria/{subkriteriaId}/narasi` | Administrator, Kaprodi, Dosen |
| `GET`, `PUT` | `/projects/{id}/indicators/{indicatorId}/evidence` | GET: Administrator, Kaprodi, Dosen; PUT: Administrator, Kaprodi |
| `GET` | `/projects/{id}/scoring-simulation` | Administrator, Kaprodi, Dosen |
| `GET` | `/projects/{id}/evidence-overview` | Administrator, Kaprodi, Dosen |
| `PATCH` | `/projects/{id}/status` | Kaprodi |

Route terkait lain yang juga aktif: `/mapping-tim`, `/dosen/my-assignments`, `/self-assessment`, `/evidence-spmi`, `/spmi-audit`, `/sarana-prodi`, dan `/sarpras-prodi`. Role reviewer tidak digunakan pada middleware route aktif; proses penilaian mandiri dan review ditangani Administrator/Kaprodi.

---

## 2. Alur Penggunaan Aplikasi di Frontend (User Flow)

Berikut adalah alur optimal interaksi aplikasi di sisi frontend:

```text
[1. LOGIN SSO] ──► Dapatkan JWT Token & Role Pengguna (Admin, Kaprodi, Dosen)
       │
       ▼
[2. PILIH / BUAT PROJECT] ──► Gunakan 'Quick Create' (1-klik otomatis TRK) atau Form Kustom
       │
       ▼
[3. HALAMAN OVERVIEW (COMPOSITE)] ──► Panggil GET /projects/{id}/composite-overview
       │                              (Langsung dapat profil, progress 9 kriteria, ringkasan evidence, & skor)
       ▼
[4. PLOTTING TIM] ──► Kaprodi menugaskan Dosen (atau dirinya sendiri) sebagai PJ & PIC per Indikator
       │              (Bisa cek modul placeholder via GET /projects/{id}/placeholder-modules)
       ├─────────────────────────────────┬─────────────────────────────────┐
       ▼                                 ▼                                 ▼
[5. INPUT BUKTI INDIKATOR]     [6. EVIDENCE SPMI]             [7. TEMPLATE NARASI & SIMULASI]
Administrator / Kaprodi       Kaprodi mengunggah bukti        - Tarik narasi draft berangka pakem
menyimpan link Google Drive   mutu SPMI institusi             - Hitung simulasi skor SDM LAM-INFOKOM
per indikator.                 (/evidence-spmi).               - Simpan editan narasi subkriteria.
       │                                 │                                 │
       └─────────────────────────────────┴─────────────────────────────────┘
       │
       ▼
[8. PENILAIAN MANDIRI & REVIEW] ──► Administrator / Kaprodi menginput skor rubrik (1-4).
       │                            Backend otomatis menghitung skor terbobot.
       │                            Kaprodi dapat memberi tanggapan/penjelasan klarifikasi prodi.
       ▼
[9. READINESS CHECK] ──► Validasi kelengkapan butir (PIC, bukti, penilaian) sebelum finalisasi
       │
       ▼
[10. FINALISASI STATUS] ──► Kaprodi menandai status 'Selesai' (Nomor SK & tgl verifikasi opsional)
```

---

## 3. Matriks Hak Akses Route (Role Middleware)

Semua endpoint API akreditasi mewajibkan JWT (`Authorization: Bearer <access_token>`). Tabel ini merangkum role pada middleware route aktif; aturan bisnis/policy tambahan dapat membatasi akses pada data tertentu.

| Modul / Operasi | Administrator | Kaprodi | Dosen |
| :--- | :---: | :---: | :---: |
| **Master data: baca** | Ya | Ya | Ya |
| **Master data: tulis** | Ya | Tidak | Tidak |
| **Project: baca, dashboard, ringkasan, dan simulasi** | Ya | Ya | Ya |
| **Project: buat, edit, dan hapus** | Ya | Ya | Tidak |
| **Perubahan status project** | Tidak | Ya | Tidak |
| **Plotting tim: baca** | Ya | Ya | Ya |
| **Plotting tim: buat/hapus** | Ya | Ya | Tidak |
| **Bukti indikator: baca** | Ya | Ya | Ya |
| **Bukti indikator: simpan/perbarui** | Ya | Ya | Tidak |
| **Self-assessment dan penjelasan prodi** | Ya | Ya | Tidak |
| **Evidence SPMI: baca** | Ya | Ya | Ya |
| **Evidence SPMI: simpan/hapus** | Ya | Ya | Tidak |
| **Audit SPMI: baca** | Ya | Ya | Tidak |
| **Audit SPMI: tulis** | Ya | Ya | Tidak |
| **Sarpras: baca** | Ya | Ya | Ya |
| **Sarpras: tulis** | Ya | Ya | Tidak |

---

## 4. Standar Format Respons JSON (Response Envelope)

Seluruh respons dari server dibungkus secara seragam dalam format standar:

### A. Respons Berhasil (HTTP 200 / 201)
```json
{
  "success": true,
  "message": "Deskripsi aksi berhasil dilakukan",
  "data": { ... } // Berupa objek atau array data
}
```

### B. Respons Validasi Form Gagal (HTTP 422)
Frontend dapat langsung memetakan objek `errors` ke form input error message:
```json
{
  "success": false,
  "message": "Validasi gagal",
  "data": null,
  "errors": {
    "status_project": [
      "Status project tidak dapat diperbarui dengan data yang dikirim."
    ],
    "link_evidence": [
      "Kolom link evidence wajib diisi."
    ]
  }
}
```

### C. Respons Tidak Ditemukan (HTTP 404)
```json
{
  "success": false,
  "message": "Project akreditasi tidak ditemukan",
  "data": null
}
```

### D. Respons Tidak Memiliki Hak Akses (HTTP 401 / 403)
```json
{
  "success": false,
  "message": "Akses ditolak. Anda tidak memiliki izin untuk mengakses resource ini.",
  "data": null
}
```

---

## 5. Rincian Endpoint REST API Lengkap

### MODUL 0: AUTENTIKASI (SSO AKADEMIK)

#### 0.1 Login SSO Pengguna
Mengirim email dan password untuk mendapatkan token JWT.
* **URL:** `POST https://akademik.fayra.my.id/api/auth/login`
* **Headers:** `Accept: application/json`, `Content-Type: application/json`
* **Request Body:**
  ```json
  {
    "email": "user@polines.ac.id",
    "password": "password_rahasia"
  }
  ```
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "code": 200,
    "message": "Login berhasil",
    "data": {
      "user": {
        "id": 1,
        "nama": "Dr. Dosen Penguji, M.Kom.",
        "email": "user@polines.ac.id",
        "role": "DOSEN"
      },
      "authorization": {
        "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOi...",
        "token_type": "Bearer",
        "expires_in": 3600
      }
    }
  }
  ```

#### 0.2 Verifikasi Profil Lokal Akreditasi API
Mengecek identitas user yang saat ini sedang login pada sistem akreditasi.
* **URL:** `GET {{base_url}}/auth/me`
* **Headers:** `Authorization: Bearer <access_token>`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Profil pengguna terautentikasi berhasil diambil.",
    "data": {
      "user": {
        "id": 1,
        "nama": "Dr. Dosen Penguji, M.Kom.",
        "email": "user@polines.ac.id",
        "role": "DOSEN"
      }
    }
  }
  ```

---

### MODUL 1: MASTER DATA INSTRUMEN & HIERARKI

Master data dapat diakses melalui dua cara:
1. Dengan prefix: `/api/v1/master/{endpoint}`
2. Direct alias tanpa prefix: `/api/v1/{endpoint}` (direkomendasikan untuk frontend)

#### 1.1 Ambil Hierarki Lengkap Instrumen (Full Tree)
**Endpoint paling penting untuk Frontend!** Mengembalikan seluruh struktur pohon akreditasi (Versi, Jenjang, Jenis, Kriteria, Subkriteria, Indikator, hingga Rubrik skor 1–4) dalam **satu kali pemanggilan** tanpa perlu request berulang.
* **URL:** `GET {{base_url}}/instrumen/{id_instrumen_uuid}/hierarchy`
* **Headers:** `Authorization: Bearer <access_token>`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Struktur hierarki lengkap instrumen berhasil diambil",
    "data": {
      "id": "68d8ff1b-028f-410a-8bf7-814cb2a781b2",
      "versi_instrumen": {
        "id": 1,
        "nomor_versi": "2.1",
        "lembaga": {
          "id": 1,
          "nama_lembaga": "LAM INFOKOM"
        }
      },
      "jenjang": {
        "id": 1,
        "nama_jenjang": "Sarjana Terapan"
      },
      "jenis_instrumen": {
        "id": 1,
        "nama_jenis": "Instrumen APS untuk Status Terakreditasi Unggul"
      },
      "kriterias": [
        {
          "id": 1,
          "kode_kriteria": "A",
          "nama_kriteria": "Kondisi Eksternal",
          "subkriteria": [
            {
              "id": 1,
              "kode_subkriteria": "A.1",
              "nama_subkriteria": "Tren Industri TIK",
              "indikator": [
                {
                  "id": 1,
                  "kode_indikator": "IND-A.1.1",
                  "deskripsi_indikator": "Kesesuaian kurikulum dengan perkembangan teknologi Cloud & AI",
                  "bobot": 2.50,
                  "rubriks": [
                    { "id": 1, "skor": 4, "deskripsi_rubrik": "Sangat Sesuai dan kurikulum direview tiap tahun bersama industri" },
                    { "id": 2, "skor": 3, "deskripsi_rubrik": "Sesuai standar asosiasi profesi" },
                    { "id": 3, "skor": 2, "deskripsi_rubrik": "Cukup sesuai namun review belum berkala" },
                    { "id": 4, "skor": 1, "deskripsi_rubrik": "Kurang sesuai dengan kebutuhan industri" }
                  ]
                }
              ]
            }
          ]
        }
      ]
    }
  }
  ```

#### 1.2 Ambil Daftar Versi Instrumen
* **URL:** `GET {{base_url}}/versi-instrumen` (atau `GET {{base_url}}/master/versi-instrumen`)
* **Query Parameters (Opsional):**
  * `id_lembaga`: ID lembaga akreditasi (contoh: `1` untuk LAM-INFOKOM)
  * `id_jenjang`: ID jenjang (contoh: `1` untuk Sarjana Terapan)
  * `status_aktif`: Status keaktifan versi pada jenjang (`true` atau `false`)
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Data versi instrumen berhasil diambil",
    "data": [
      {
        "id": 1,
        "id_lembaga": 1,
        "nomor_versi": "2.1",
        "tanggal_berlaku": "2026-01-25",
        "lembaga": {
          "id": 1,
          "nama_lembaga": "LAM-INFOKOM"
        },
        "jenjangs": [
          {
            "id": 1,
            "nama_jenjang": "Sarjana Terapan",
            "pivot": {
              "id_versi_instrumen": 1,
              "id_jenjang": 1,
              "status_aktif": true
            }
          }
        ]
      }
    ]
  }
  ```

#### 1.3 Aktifkan Versi Instrumen (Khusus Admin)
Menjadikan versi tertentu aktif pada jenjang yang ditentukan sekaligus secara atomik menonaktifkan versi lain pada jenjang yang sama.
* **URL:** `PATCH {{base_url}}/master/versi-instrumen/{id}/aktifkan` (atau `PATCH {{base_url}}/versi-instrumen/{id}/aktifkan`)
* **Headers:** `Authorization: Bearer <admin_token>`
* **Request Body:**
  ```json
  {
    "id_jenjang": 1
  }
  ```
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Versi instrumen berhasil diaktifkan untuk jenjang tersebut",
    "data": {
      "id": 1,
      "nomor_versi": "2.1",
      "jenjangs": [
        {
          "id": 1,
          "nama_jenjang": "Sarjana Terapan",
          "pivot": {
            "status_aktif": true
          }
        }
      ]
    }
  }
  ```

---

### MODUL 2: PROJECT AKREDITASI & DASHBOARD

#### 2.1 Pembuatan Cepat Project TRK (Quick Create — Rekomendasi Frontend)
Membuat project akreditasi baru dengan 1-klik. Sistem otomatis memilih Versi 2.1 aktif, Jenjang Sarjana Terapan, dan Jenis Akreditasi Unggul.
* **URL:** `POST {{base_url}}/projects/quick-create`
* **Request Body:**
  ```json
  {
    "id_prodi": 101 // ID Prodi TRK
  }
  ```
* **Respons Sukses (HTTP 201):**
  ```json
  {
    "success": true,
    "message": "Project TRK berhasil dibuat",
    "data": {
      "id": 4,
      "id_prodi": 101,
      "id_versi_instrumen": 2,
      "id_jenjang": 1,
      "id_jenis_instrumen": 1,
      "nama_project": "Akreditasi Program Studi TRK 2026",
      "tahun_target_submit": 2026,
      "status_project": "Draft"
    }
  }
  ```

#### 2.2 Pembuatan Project Kustom
* **URL:** `POST {{base_url}}/projects`
* **Request Body:**
  ```json
  {
    "id_prodi": 101,
    "id_versi_instrumen": 2,
    "id_jenjang": 1,
    "id_jenis_instrumen": 1,
    "nama_project": "Akreditasi Sarjana Terapan TRK 2026",
    "tahun_target_submit": 2026,
    "status_project": "Draft"
  }
  ```

#### 2.3 Ambil Metrik Dasbor Keterisian 9 Kriteria (Dashboard Metrics)
Digunakan untuk merender grafik persentase keterisian data pada 9 kriteria akreditasi.
* **URL:** `GET {{base_url}}/projects/{id}/dashboard-progress`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Metrik progres dashboard berhasil dihitung",
    "data": {
      "project_id": 4,
      "kriteria": [
        {
          "id": 1,
          "kode_kriteria": "A",
          "nama_kriteria": "Kondisi Eksternal",
          "total_indikator": 2,
          "indikator_terisi_bukti": 2,
          "progres_persen": 100
        },
        {
          "id": 2,
          "kode_kriteria": "C.2",
          "nama_kriteria": "Relevansi Pendidikan",
          "total_indikator": 10,
          "indikator_terisi_bukti": 7,
          "progres_persen": 70
        }
      ],
      "total_indikator": 53,
      "indikator_terisi_bukti": 35,
      "progres_total_persen": 66.04
    }
  }
  ```

#### 2.4 Pengecekan Kesiapan Submit (Readiness Check)
Digunakan saat Kaprodi ingin memeriksa apakah dokumen sudah lengkap sebelum diajukan.
* **URL:** `GET {{base_url}}/projects/{id}/readiness`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Pengecekan kesiapan submit berhasil dilakukan",
    "data": {
      "project_id": 4,
      "total_indikator_kritis": 53,
      "jumlah_indikator_belum_siap": 2,
      "siap_submit": false,
      "indikator_belum_siap": [
        {
          "id_indikator": 12,
          "kode_indikator": "IND-C.2.3.1",
          "deskripsi_indikator": "Rasio komputer workstation di lab",
          "belum_terpenuhi": ["link_evidence", "skor_reviewer"]
        }
      ]
    }
  }
  ```

#### 2.5 Update Status Siklus Hidup Project (Khusus Kaprodi)
* **URL:** `PATCH {{base_url}}/projects/{id}/status`
* **Role Diizinkan:** `kaprodi`
* **Request Body (Status Umum):**
  ```json
  {
    "status_project": "On Progress" // Pilihan: 'Draft', 'On Progress', 'Pending', 'Cancel', 'Selesai'
  }
  ```
* **Request Body (Status Selesai - Nomor SK & Tanggal Verifikasi Bersifat Opsional):**
  ```json
  {
    "status_project": "Selesai",
    "tanggal_verifikasi_akreditasi": "2026-12-10", // Opsional, boleh null / dihilangkan
    "nomor_sk_akreditasi": "SK-BANPT-LAM-2026/01" // Opsional, boleh null / dihilangkan
  }
  ```
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Status project berhasil diperbarui menjadi Selesai",
    "data": {
      "id": 4,
      "nama_project": "Akreditasi TRK 2026",
      "status_project": "Selesai",
      "tanggal_verifikasi_akreditasi": "2026-12-10",
      "nomor_sk_akreditasi": "SK-BANPT-LAM-2026/01"
    }
  }
  ```

#### 2.6 Overview Komposit Project (Composite Endpoint — Rekomendasi Utama Frontend)
**Endpoint paling efisien untuk Halaman Utama Project!** Menggabungkan profil project, progres 9 kriteria, ringkasan berkas evidence, dan skor penilaian dalam **satu panggilan API**.
* **URL:** `GET {{base_url}}/projects/{id}/composite-overview`
* **Role Diizinkan:** `administrator`, `kaprodi`, `dosen`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Data overview project berhasil diambil",
    "data": {
      "profil_project": {
        "id": 1,
        "nama_project": "Akreditasi TRK 2026",
        "id_prodi": 101,
        "program_studi": {
          "id": 101,
          "nama": "Teknologi Rekayasa Komputer",
          "singkatan": "TRK"
        },
        "status_project": "On Progress",
        "tahun_target_submit": 2026
      },
      "progress": {
        "total_indikator": 53,
        "indikator_terisi_bukti": 35,
        "progres_total_persen": 66.04,
        "kriteria": [
          {
            "id": 1,
            "kode_kriteria": "C.1",
            "nama_kriteria": "Visi, Misi, Tujuan dan Strategi",
            "total_indikator": 4,
            "indikator_terisi_bukti": 4,
            "progres_persen": 100
          }
        ]
      },
      "scoring": {
        "total_butir_dinilai": 30,
        "total_skor_terbobot": 245.5,
        "nilai_akhir": 327.33,
        "predikat": "Baik Sekali"
      }
    }
  }
  ```

#### 2.7 Simulasi Skor SDM Dosen LAM-INFOKOM
Menghitung kalkulasi otomatis skor 3 butir kuantitatif SDM Dosen (RMD, PDS3, PJLK) berdasarkan data live API Kelompok 2 pada rentang skor 0.00 – 4.00.
* **URL:** `GET {{base_url}}/projects/{id}/scoring-simulation`
* **Query Parameters (Opsional):**
  * `jumlah_mahasiswa` (integer, opsional): Untuk melakukan override simulasi rasio mahasiswa terhadap dosen.
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Simulasi skor LAM-INFOKOM berhasil dihitung",
    "data": {
      "skor_per_subkriteria": {
        "rmd": {
          "nilai": 18.5,
          "skor": 4.0
        },
        "pds3": {
          "persentase": 50.0,
          "skor": 4.0
        },
        "pjlk": {
          "persentase": 40.0,
          "skor": 3.14
        }
      },
      "total_na": 3.71,
      "is_simulated": true,
      "minimum_not_met": false,
      "warning": null
    }
  }
  ```
  *(Catatan Frontend: Jika `minimum_not_met: true`, tampilkan banner peringatan bahwa jumlah dosen homebase kurang dari 5 orang sesuai syarat minimum LAM-INFOKOM).*

#### 2.8 Ambil Template Narasi Subkriteria (Injeksi Angka Pakem)
Menghasilkan draf narasi deskriptif untuk subkriteria tertentu yang disuntik dengan angka statistik aktual dari API Kelompok 2.
* **URL:** `GET {{base_url}}/projects/{id}/subkriteria/{subkriteriaId}/narasi-template`
* **Role Diizinkan:** `administrator`, `kaprodi`, `dosen`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Template narasi subkriteria berhasil dibuat",
    "data": {
      "subkriteria_id": 4,
      "nama_subkriteria": "Profil Dosen",
      "template": "Program Studi Teknologi Rekayasa Komputer memiliki {jumlah_dosen} orang dosen tetap dengan {jumlah_doktor} berkualifikasi S3...",
      "narasi_terisi": "Program Studi Teknologi Rekayasa Komputer memiliki 12 orang dosen tetap dengan 6 berkualifikasi S3...",
      "data_agregasi": {
        "jumlah_dosen": 12,
        "jumlah_doktor": 6,
        "persentase_doktor": 50.0
      }
    }
  }
  ```

#### 2.9 Simpan Narasi Subkriteria Hasil Edit
Menyimpan teks narasi pendukung yang telah disesuaikan oleh Kaprodi atau Dosen PIC butir.
* **URL:** `PUT {{base_url}}/projects/{id}/subkriteria/{subkriteriaId}/narasi`
* **Role Diizinkan:** `administrator`, `kaprodi`, `dosen` (harus PIC butir terkait)
* **Request Body:**
  ```json
  {
    "narasi": "Program Studi Teknologi Rekayasa Komputer memiliki 12 orang dosen tetap homebase dengan reputasi nasional dan internasional..."
  }
  ```
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Narasi subkriteria berhasil disimpan",
    "data": {
      "id": 1,
      "project_id": 4,
      "subkriteria_id": 4,
      "narasi": "Program Studi Teknologi Rekayasa Komputer memiliki 12 orang dosen...",
      "data_agregasi": { "jumlah_dosen": 12 }
    }
  }
  ```

---

### MODUL 3: PLOTTING TIM AKREDITASI (PJ & PIC)

#### 3.1 Penugasan Dosen per Butir Indikator (Batch Assignment)
* **URL:** `POST {{base_url}}/projects/{id}/mapping-tim`
* **Request Body:**
  ```json
  {
    "assignments": [
      {
        "id_user": 101, // ID Dosen dari SSO / API Kelompok 2
        "id_indikator": 1,
        "role": "PJ" // 'PJ' (Penanggung Jawab Kriteria) atau 'PIC' (Pelaksana Upload)
      },
      {
        "id_user": 102,
        "id_indikator": 1,
        "role": "PIC"
      }
    ]
  }
  ```

#### 3.2 Ambil Daftar Penugasan Tim
* **URL:** `GET {{base_url}}/projects/{id}/mapping-tim`
* **URL Alternatif:** `GET {{base_url}}/mapping-tim?id_project={id}&role=PIC`

#### 3.3 Hapus Penugasan Dosen
* **URL:** `DELETE {{base_url}}/mapping-tim/{id_mapping}`

#### 3.4 Ambil Metadata Modul Placeholder (Non-Handle: Tata Pamong & Keuangan/Sarpras)
Digunakan oleh frontend untuk menampilkan kriteria yang tidak dikelola mitra (C.2 Tata Pamong & C.5 Keuangan/Sarpras) sebagai komponen display read-only agar 9 kriteria LAM-INFOKOM tetap lengkap di UI tanpa error saat PBL Expo.
* **URL:** `GET {{base_url}}/projects/{id}/placeholder-modules`
* **Role Diizinkan:** `administrator`, `kaprodi`, `dosen`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Data modul placeholder berhasil diambil.",
    "data": [
      {
        "kode_kriteria": "C.2",
        "nama_kriteria": "Tata Pamong, Tata Kelola, dan Kerjasama",
        "is_placeholder": true,
        "mode": "read_only",
        "status": "Aktif (Placeholder LAM-INFOKOM)",
        "keterangan": "Modul Tata Pamong, Tata Kelola, dan Kerjasama disajikan sebagai komponen display data statis/read-only untuk kelengkapan 9 kriteria LAM-INFOKOM."
      },
      {
        "kode_kriteria": "C.5",
        "nama_kriteria": "Keuangan, Sarana, dan Prasarana",
        "is_placeholder": true,
        "mode": "read_only",
        "status": "Aktif (Placeholder LAM-INFOKOM)",
        "keterangan": "Modul Keuangan, Sarana, dan Prasarana disajikan sebagai komponen display data statis/read-only tanpa transaksi form input borang."
      }
    ],
    "meta": {
      "id_project": 1,
      "nama_project": "Akreditasi TRK 2026",
      "total": 2
    }
  }
  ```

---

### MODUL 4: PENGELOLAAN BUKTI INDIKATOR

#### 4.1 Ambil Data Bukti pada Indikator Tertentu
* **URL:** `GET {{base_url}}/projects/{id}/indicators/{indicatorId}/evidence`
* **Role pada route:** `administrator`, `kaprodi`, `dosen`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Bukti indikator berhasil diambil",
    "data": {
      "id": 1,
      "id_project": 4,
      "id_indikator": 1,
      "link_evidence": "https://drive.google.com/drive/folders/link-folder-bukti-cpl"
    }
  }
  ```

#### 4.2 Simpan / Perbarui Link Bukti Indikator
Administrator atau Kaprodi menyimpan tautan Google Drive / cloud dokumen bukti pendukung. Route `PUT` ini dibatasi ke role `administrator` dan `kaprodi`.
* **URL:** `PUT {{base_url}}/projects/{id}/indicators/{indicatorId}/evidence`
* **Role pada route:** `administrator`, `kaprodi`
* **Request Body:**
  ```json
  {
    "link_evidence": "https://drive.google.com/drive/folders/1A2B3C4D5E_bukti_cpl"
  }
  ```

---

### MODUL 5: EVIDENCE SPMI DOKUMEN MUTU (4 PILAR)

Model ini menyimpan rekapitulasi bukti mutu institusi untuk project akreditasi (*One-to-One*).

#### 5.1 Ambil Dokumen Evidence SPMI
* **URL:** `GET {{base_url}}/evidence-spmi?project_id={id}`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Data evidence SPMI berhasil diambil",
    "data": {
      "id": 1,
      "project_id": 4,
      "link_bukti_evaluasi": "https://drive.google.com/drive/folders/evaluasi-ami-2026",
      "deskripsi_bukti_evaluasi": "Laporan Audit Mutu Internal Siklus 2025/2026",
      "link_bukti_pengendalian": "https://drive.google.com/drive/folders/rtm-rtl-2026",
      "deskripsi_bukti_pengendalian": "Notula Rapat Tinjauan Manajemen & Rencana Tindak Lanjut",
      "link_bukti_dampak": "https://drive.google.com/drive/folders/dampak-kepuasan-2026",
      "deskripsi_bukti_dampak": "Rekapitulasi IKU dan survei kepuasan mitra DUDI",
      "link_dokumen_implementasi": "https://drive.google.com/drive/folders/manual-spmi-2026",
      "deskripsi_dokumen_implementasi": "Buku Kebijakan SPMI, Manual Mutu, dan SOP PPEPP"
    }
  }
  ```

#### 5.2 Simpan / Perbarui Evidence SPMI
* **URL:** `POST {{base_url}}/evidence-spmi`
* **Request Body:**
  ```json
  {
    "project_id": 4,
    "link_bukti_evaluasi": "https://drive.google.com/drive/folders/evaluasi-ami-2026",
    "deskripsi_bukti_evaluasi": "Laporan AMI Siklus 2025/2026",
    "link_bukti_pengendalian": "https://drive.google.com/drive/folders/rtm-rtl-2026",
    "deskripsi_bukti_pengendalian": "Notula RTM",
    "link_bukti_dampak": "https://drive.google.com/drive/folders/dampak-kepuasan-2026",
    "deskripsi_bukti_dampak": "Survei Kepuasan",
    "link_dokumen_implementasi": "https://drive.google.com/drive/folders/manual-spmi-2026",
    "deskripsi_dokumen_implementasi": "Manual PPEPP"
  }
  ```

#### 5.3 Rekapitulasi Evidence Overview per Project
* **URL:** `GET {{base_url}}/projects/{id}/evidence-overview`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Rekapitulasi evidence overview berhasil diambil",
    "data": {
      "project": {
        "id": 4,
        "nama_project": "Akreditasi Program Studi TRK 2026",
        "status_project": "On Progress",
        "id_prodi": 1,
        "tahun_target_submit": 2026
      },
      "evidence": {
        "id": 1,
        "pilar_1_evaluasi": {
          "link": "https://drive.google.com/drive/folders/evaluasi-spmi-link",
          "deskripsi": "Laporan Audit Mutu Internal (AMI)"
        },
        "pilar_2_pengendalian": {
          "link": "https://drive.google.com/drive/folders/pengendalian-spmi-link",
          "deskripsi": "Notula RTM"
        },
        "pilar_3_dampak": {
          "link": "https://drive.google.com/drive/folders/dampak-spmi-link",
          "deskripsi": "Capaian IKU"
        },
        "pilar_4_implementasi": {
          "link": "https://drive.google.com/drive/folders/implementasi-spmi-link",
          "deskripsi": "Manual Mutu & Standar SPMI"
        },
        "created_at": "2026-11-15T10:00:00.000000Z",
        "updated_at": "2026-11-15T10:00:00.000000Z"
      },
      "assigned_indicators": [
        {
          "id_indikator": 1,
          "id_user": 10,
          "role": "PIC",
          "indikator": {
            "id": 1,
            "kode_indikator": "IK1.1.1",
            "deskripsi_indikator": "Kejelasan perumusan visi"
          }
        }
      ],
      "audit_summary": {
        "total": 2,
        "open": 1,
        "closed": 1
      },
      "audits": [
        {
          "id": 1,
          "id_indikator": 1,
          "jenis_kegiatan": "AMI",
          "tanggal_pelaksanaan": "2026-06-15",
          "tahun_audit": 2026,
          "temuan": "Dokumen SOP belum mutakhir",
          "tindak_lanjut": "Update SOP",
          "status_penyelesaian": "Open"
        }
      ]
    }
  }
  ```

---

### MODUL 6: PENILAIAN MANDIRI (SELF-ASSESSMENT — ADMINISTRATOR & KAPRODI)

> **Catatan alur bisnis:** Role reviewer independen tidak digunakan pada route aktif. Penilaian mandiri, catatan review, dan verifikasi dilakukan oleh Administrator/Kaprodi; Kaprodi juga dapat menjadi PIC butir.

#### 6.1 Simpan Penilaian Mandiri (Skor Otomatis Terbobot)
Administrator atau Kaprodi memilih salah satu ID Rubrik (skor 1, 2, 3, atau 4). **Backend secara otomatis menghitung `skor_terbobot = skor * bobot_indikator`**.
* **URL:** `POST {{base_url}}/self-assessment`
* **Role pada route:** `administrator`, `kaprodi`
* **Request Body:**
  ```json
  {
    "id_project": 4,
    "id_indikator": 1,
    "id_rubrik": 1, // Rubrik skor 4
    "reviewer_id": 1,
    "catatan_reviewer": "Kurikulum telah berbasis OBE dan terverifikasi mitra industri.",
    "tanggal_penilaian": "2026-11-15"
  }
  ```
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Penilaian mandiri berhasil disimpan",
    "data": {
      "id": 1,
      "id_project": 4,
      "id_indikator": 1,
      "id_rubrik": 1,
      "skor_terbobot": 10.00, // Hasil otomatis: 4.0 * bobot 2.5
      "catatan_reviewer": "Kurikulum telah berbasis OBE dan terverifikasi mitra industri.",
      "reviewer_id": 1,
      "tanggal_penilaian": "2026-11-15"
    }
  }
  ```

#### 6.2 Ambil Daftar Penilaian Project
* **URL:** `GET {{base_url}}/self-assessment?id_project={id}`

#### 6.3 Rekapitulasi Review Penilaian Project (Review Summary)
Mengambil agregasi total nilai terbobot, konversi skor akhir, dan rincian butir yang sudah dinilai.
* **URL:** `GET {{base_url}}/projects/{id}/review-summary`
* **Role Diizinkan:** `administrator`, `kaprodi`, `dosen`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Rekapitulasi review penilaian project berhasil diambil",
    "data": {
      "project_id": 4,
      "total_indikator": 53,
      "total_dinilai": 48,
      "total_skor_terbobot": 348.5,
      "nilai_akhir": 352.0,
      "predikat": "Unggul",
      "rincian_kriteria": [
        {
          "kode_kriteria": "C.1",
          "nama_kriteria": "Visi, Misi, Tujuan dan Strategi",
          "skor_terbobot": 15.0
        }
      ]
    }
  }
  ```

#### 6.4 Tambah / Perbarui Tanggapan & Penjelasan Prodi (Khusus Kaprodi)
Kaprodi memberikan respon, sanggahan, atau penjelasan klarifikasi atas catatan penilaian reviewer internal pada butir tertentu.
* **URL:** `PUT {{base_url}}/self-assessment/{id}/penjelasan-prodi` (atau `PATCH`)
* **Role Diizinkan:** `administrator`, `kaprodi`
* **Request Body:**
  ```json
  {
    "tanggapan_kaprodi": "Tindak lanjut revisi kurikulum dan modul praktikum telah diintegrasikan bersama mitra industri sesuai saran reviewer."
  }
  ```
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Penjelasan / tanggapan prodi berhasil disimpan",
    "data": {
      "id": 1,
      "id_project": 4,
      "id_indikator": 1,
      "id_rubrik": 1,
      "catatan_reviewer": "Kurikulum telah berbasis OBE dan terverifikasi mitra industri.",
      "tanggapan_kaprodi": "Tindak lanjut revisi kurikulum dan modul praktikum telah diintegrasikan bersama mitra industri sesuai saran reviewer."
    }
  }
  ```

---

### MODUL 7: AUDIT SPMI & TINDAK LANJUT TEMUAN

#### 7.1 Tambah Temuan Audit SPMI
* **URL:** `POST {{base_url}}/spmi-audit`
* **Request Body:**
  ```json
  {
    "id_project": 4,
    "id_indikator": 1,
    "jenis_kegiatan": "AMI", // 'PPEPP' | 'AMI' | 'RTM'
    "tanggal_pelaksanaan": "2026-11-10",
    "tahun_audit": 2026,
    "temuan": "Modul praktikum cloud computing belum mengadopsi platform AWS/GCP terbaru.",
    "tindak_lanjut": "Pengadaan workshop sertifikasi cloud untuk dosen pengampu.",
    "status_penyelesaian": "Open"
  }
  ```

#### 7.2 Update Khusus Tindak Lanjut oleh Kaprodi
Kaprodi memperbarui status penyelesaian perbaikan atas temuan auditor.
* **URL:** `PATCH {{base_url}}/spmi-audit/{id}/tindak-lanjut`
* **Request Body:**
  ```json
  {
    "tindak_lanjut": "Workshop cloud computing telah terlaksana pada 14 November 2026.",
    "status_penyelesaian": "Closed" // 'Open' | 'In Progress' | 'Closed'
  }
  ```

---

### MODUL 8: INTEGRASI EKSTERNAL (KELOMPOK 1 & KELOMPOK 2)

Endpoint ini digunakan oleh frontend untuk mengisi pilihan dropdown Program Studi dan Dosen tanpa takut server kelompok lain down (backend memiliki fallback data cerdas).

#### 8.1 Daftar Program Studi Resmi (Kelompok 1)
* **URL:** `GET {{base_url}}/external/prodi`
* **Respons:** Daftar prodi (ID, Nama, Jenjang).

#### 8.2 Program Studi Default TRK (Kelompok 1)
* **URL:** `GET {{base_url}}/external/prodi/default`
* **Respons:** Mengembalikan detail program studi TRK (*Teknologi Rekayasa Komputer*).

#### 8.3 Daftar Dosen Resmi untuk Plotting Tim (Kelompok 2)
* **URL:** `GET {{base_url}}/external/dosen`
* **Respons Sukses (HTTP 200):**
  ```json
  {
    "success": true,
    "message": "Daftar dosen berhasil diambil",
    "data": [
      {
        "id": 101,
        "nidn": "0012058501",
        "nama": "Budi Santoso, M.Kom.",
        "email": "budi.santoso@polines.ac.id",
        "bidang_minat": "Software Engineering & Cloud"
      }
    ]
  }
  ```

---

## 6. TypeScript Interfaces (Siap Pakai untuk Frontend)

Frontend developer dapat menyalin langsung interface TypeScript di bawah ini ke dalam proyek frontend (`src/types/akreditasi.ts`):

```typescript
// Envelope Standar API
export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data: T;
  errors?: Record<string, string[]>;
}

// User & Auth
export interface UserProfile {
  id: number;
  nama: string;
  email: string;
  role: 'ADMINISTRATOR' | 'KAPRODI' | 'DOSEN';
}

// Hierarki Master Data
export interface LembagaAkreditasi {
  id: number;
  nama_lembaga: string;
  keterangan?: string;
}

export interface Jenjang {
  id: number;
  nama_jenjang: string;
}

export interface VersiInstrumenJenjang extends Jenjang {
  pivot?: {
    id_versi_instrumen: number;
    id_jenjang: number;
    status_aktif: boolean;
  };
}

export interface VersiInstrumen {
  id: number;
  id_lembaga: number;
  nomor_versi: string;
  tanggal_berlaku: string;
  status_aktif?: boolean;
  lembaga?: LembagaAkreditasi;
  jenjangs?: VersiInstrumenJenjang[];
}

export interface JenisInstrumen {
  id: number;
  nama_jenis: string;
}

export interface Rubrik {
  id: number;
  id_indikator: number;
  skor: number; // 1 | 2 | 3 | 4
  deskripsi_rubrik: string;
}

export interface Indikator {
  id: number;
  id_subkriteria: number;
  kode_indikator: string;
  deskripsi_indikator: string;
  bobot: number;
  rubriks?: Rubrik[];
}

export interface Subkriteria {
  id: number;
  id_kriteria: number;
  kode_subkriteria: string;
  nama_subkriteria: string;
  indikator?: Indikator[];
}

export interface Kriteria {
  id: number;
  id_instrumen: string;
  kode_kriteria: string;
  nama_kriteria: string;
  subkriteria?: Subkriteria[];
}

export interface InstrumenHierarchy {
  id: string; // UUID
  versi_instrumen: VersiInstrumen;
  jenjang: Jenjang;
  jenis_instrumen: JenisInstrumen;
  kriterias: Kriteria[];
}

// Project & Dashboard
export interface ProjectAkreditasi {
  id: number;
  id_prodi: number;
  id_versi_instrumen: number;
  id_jenjang: number;
  id_jenis_instrumen: number;
  nama_project: string;
  tahun_target_submit: number;
  status_project: 'Draft' | 'On Progress' | 'Pending' | 'Cancel' | 'Selesai';
  tanggal_verifikasi_akreditasi?: string | null;
  nomor_sk_akreditasi?: string | null;
}

export interface CriteriaProgress {
  id: number;
  kode_kriteria: string;
  nama_kriteria: string;
  total_indikator: number;
  indikator_terisi_bukti: number;
  progres_persen: number;
}

export interface DashboardProgressData {
  project_id: number;
  kriteria: CriteriaProgress[];
  total_indikator: number;
  indikator_terisi_bukti: number;
  progres_total_persen: number;
}

export interface ProjectReadinessData {
  project_id: number;
  total_indikator_kritis: number;
  jumlah_indikator_belum_siap: number;
  siap_submit: boolean;
  indikator_belum_siap: Array<{
    id_indikator: number;
    kode_indikator: string;
    deskripsi_indikator: string;
    belum_terpenuhi: ('pic' | 'link_evidence' | 'skor_reviewer')[];
  }>;
}

// Plotting Tim
export interface MappingTimAkreditasi {
  id: number;
  id_project: number;
  id_user: number;
  id_indikator: number;
  role: 'PJ' | 'PIC';
  user?: {
    id: number;
    nama: string;
    email: string;
  };
}

// Evidence per Indikator
export interface IndicatorEvidence {
  id: number;
  id_project: number;
  id_indikator: number;
  link_evidence: string;
}

// Evidence SPMI 4 Pilar
export interface EvidenceSpmi {
  id: number;
  project_id: number;
  link_bukti_evaluasi?: string;
  deskripsi_bukti_evaluasi?: string;
  link_bukti_pengendalian?: string;
  deskripsi_bukti_pengendalian?: string;
  link_bukti_dampak?: string;
  deskripsi_bukti_dampak?: string;
  link_dokumen_implementasi?: string;
  deskripsi_dokumen_implementasi?: string;
}

// Self Assessment
export interface SelfAssessment {
  id: number;
  id_project: number;
  id_indikator: number;
  id_rubrik: number;
  skor_terbobot: number;
  catatan_reviewer?: string;
  reviewer_id?: number;
  tanggal_penilaian?: string;
}

// SPMI Audit
export interface SpmiAudit {
  id: number;
  id_project: number;
  id_indikator?: number | null;
  jenis_kegiatan: 'PPEPP' | 'AMI' | 'RTM';
  tanggal_pelaksanaan: string;
  tahun_audit: number;
  temuan?: string;
  tindak_lanjut?: string;
  status_penyelesaian: 'Open' | 'In Progress' | 'Closed';
}
```

---

## 7. Contoh Template Klien API di Frontend (Axios Service)

Frontend dapat menggunakan boilerplate Axios ini (`src/services/api.ts`) untuk langsung berkomunikasi dengan backend:

```typescript
import axios from 'axios';

const api = axios.create({
  baseURL: process.env.NEXT_PUBLIC_API_URL || 'https://akreditasi.fayra.my.id/api/v1',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
  timeout: 10000,
});

// Interceptor: Otomatis lampirkan Token JWT di setiap request
api.interceptors.request.use((config) => {
  const token = typeof window !== 'undefined' ? localStorage.getItem('jwt_token') : null;
  if (token && config.headers) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Interceptor: Tangani 401 Unauthorized otomatis (redirect login)
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      if (typeof window !== 'undefined') {
        localStorage.removeItem('jwt_token');
        window.location.href = '/login';
      }
    }
    return Promise.reject(error);
  }
);

export default api;
```

---

## 8. Panduan Praktis & Tips Implementasi UI/UX Frontend

Untuk mempermudah dan mempercepat pengerjaan antarmuka pengguna, berikut adalah panduan praktis implementasi setiap alur:

### 8.1 Pembuatan Project (Quick Create vs Kustom)
* **Rekomendasi UI:** Sediakan tombol utama bertuliskan **"Buat Cepat Project TRK 2026"** di samping tombol "Buat Project Manual".
* Tombol cepat langsung menembak `POST /projects/quick-create` dengan payload `{ id_prodi: 101 }`. Pengguna tidak perlu dipusingkan dengan memilih versi instrumen 2.1, jenjang Sarjana Terapan, maupun jenis instrumen APS Unggul secara manual.

### 8.2 Dashboard Progres 9 Kriteria LAM-INFOKOM
* Panggil `GET /projects/{id}/dashboard-progress` saat halaman dashboard dibuka.
* Backend sudah menyediakan metrik siap pakai:
  * `progres_total_persen`: Persentase akumulasi seluruh butir indikator yang memiliki link evidence valid.
  * Array `kriteria`: Menampung progres masing-masing kriteria (Kriteria 1 sampai Kriteria 9).
* **Rekomendasi Warna Progress Bar:**
  * `0%`: Badge abu-abu (`Belum Dimulai`)
  * `1%` – `49%`: Bar merah/kuning (`Tahap Pengumpulan`)
  * `50%` – `99%`: Bar biru (`Hampir Selesai`)
  * `100%`: Bar hijau dengan ikon centang (`Lengkap`)

### 8.3 Pengelolaan Bukti per Butir Indikator (Administrator / Kaprodi)
* Panggil `GET /projects/{id}/indicators/{indicatorId}/evidence` untuk mengecek apakah bukti sudah pernah diisi.
* Saat Administrator atau Kaprodi memasukkan tautan Google Drive/Cloud, kirimkan `PUT /projects/{id}/indicators/{indicatorId}/evidence` dengan body `{ "link_evidence": "https://..." }`.
* Sistem secara otomatis melacak butir mana saja yang telah terpenuhi buktinya.

### 8.4 Penilaian Mandiri oleh Administrator / Kaprodi
* Administrator atau Kaprodi membuka hierarki instrumen `GET /master/instrumen/{id}/hierarchy`.
* Setiap indikator memiliki daftar rubrik (skor 1, 2, 3, 4) beserta deskripsinya.
* Saat memilih skor rubrik, kirimkan `POST /self-assessment` dengan body `{ id_project, id_indikator, id_rubrik, catatan_reviewer }`.
* **Catatan Penting:** Frontend **TIDAK PERLU** menghitung perkalian bobot manual. Backend secara otomatis menghitung `skor_terbobot = skor_rubrik * bobot_indikator`.

### 8.5 Pemeriksaan Kesiapan Submit (Readiness Checklist)
* Sebelum tombol **"Finalisasi / Ajukan Akreditasi"** dapat diklik, frontend wajib memanggil `GET /projects/{id}/readiness`.
* Jika `siap_submit: false`:
  * Nonaktifkan (disable) tombol submit.
  * Tampilkan modal / drawer berisikan daftar butir indikator yang belum siap (`indikator_belum_siap`).
  * Tampilkan tag merah untuk komponen yang belum lengkap: `Belum ada PIC`, `Bukti Belum Diunggah`, atau `Belum Dinilai`.

### 8.6 Penanganan Error & Notifikasi Proteksi Hapus
* Jika user mencoba menghapus Versi Instrumen atau Kriteria yang masih dipakai oleh project, backend mengembalikan status `HTTP 422` dengan pesan edukatif.
* Pastikan frontend menangkap pesan `error.response.data.message` dan menampilkannya dalam SweetAlert/Toast notifikasi agar pengguna memahami alasan kegagalan tersebut.
