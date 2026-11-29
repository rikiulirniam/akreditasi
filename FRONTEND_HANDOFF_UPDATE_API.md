# Handoff Frontend: API Akreditasi dan Pembagian Tugas

Dokumen ini menjadi kontrak integrasi frontend untuk ringkasan data, template narasi, scoring, evidence, dan My Assignment. Nama field mengikuti respons backend saat ini; jangan mengasumsikan seluruh sumber data sudah live.

## 1. Konvensi API

### Base URL dan autentikasi

- Prefix API: `/api/v1`.
- Semua endpoint dalam dokumen ini menggunakan JWT.
- Kirim token pada setiap request:

```http
Authorization: Bearer <access-token>
Accept: application/json
Content-Type: application/json
```

- Simpan base URL di konfigurasi/environment frontend. Jangan menyusun URL server di masing-masing komponen.

### Format respons

Respons mengikuti envelope umum berikut:

```json
{
  "success": true,
  "message": "Operasi berhasil",
  "data": {},
  "errors": null
}
```

Jika gagal, `success` bernilai `false`, `data` biasanya `null`, dan `errors` dapat berisi detail validasi atau error. Selalu periksa HTTP status **dan** `success`; jangan menganggap semua respons HTTP 200 berarti operasi berhasil.

Status yang perlu ditangani:

| HTTP | Makna untuk UI |
|---|---|
| `401` | Token tidak ada/kedaluwarsa; arahkan ke login atau refresh token. |
| `403` | User login, tetapi role/penugasan tidak berhak mengakses aksi. |
| `404` | Project, subkriteria, indikator, atau template tidak ditemukan. |
| `422` | Payload tidak valid; tampilkan error pada field terkait. |
| `5xx` | Gangguan server; tampilkan pesan umum dan sediakan retry. |

### Matriks akses

| Fitur | Administrator | Kaprodi | Dosen |
|---|---:|---:|---:|
| GET project, ringkasan, scoring, readiness, template narasi per subkriteria | Ya | Ya | Ya |
| GET dan PUT evidence indikator | GET | GET/PUT | GET |
| Simpan narasi subkriteria | Ya | Ya | Hanya jika ditugaskan sebagai `PJ` atau `PIC` pada indikator dalam subkriteria itu |
| CRUD `/narasi-templates` | Ya | Ya | Tidak |
| My Assignment | Ya | Ya | Ya |

Middleware memeriksa role. Untuk penyimpanan narasi oleh Dosen, backend juga memeriksa project, keterkaitan subkriteria dengan instrumen project, dan penugasan `PJ`/`PIC`.

## 2. Ringkasan data project

```http
GET /api/v1/projects/{projectId}/data-summary
```

Menggabungkan identitas project, program studi, jumlah mahasiswa, ringkasan lulusan dari `GET /api/lulusan/ringkasan`, profil DTPS, ringkasan Tridharma, serta metadata data yang masih menunggu integrasi.

### Respons sukses

```json
{
  "success": true,
  "message": "Ringkasan data akreditasi berhasil diambil",
  "data": {
    "project": {
      "id": 10,
      "id_prodi": 1,
      "tahun": 2026
    },
    "prodi": {
      "id": 1,
      "kode_prodi": "TRK",
      "nama_prodi": "Teknologi Rekayasa Komputer",
      "jenjang": "D4"
    },
    "mahasiswa": {
      "total_aktif": 345,
      "source": "akademik:/api/mahasiswa"
    },
    "lulusan": {
      "total": 412,
      "waktu_tunggu_bulan": 2.5,
      "kesesuaian_bidang": "82%",
      "bekerja": 78,
      "tepat_waktu": 91
    },
    "dosen": {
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
          "nama": "Nama Dosen",
          "pendidikan_terakhir": "S3",
          "jabatan_akademik": "Lektor Kepala",
          "status_dosen": "DTPS"
        }
      ]
    },
    "tridharma": {
      "penelitian": {
        "total_kegiatan": 42,
        "melibatkan_mahasiswa": 35,
        "hibah_nasional_bima": 8,
        "hibah_internal_polines": 26,
        "hibah_internasional": 0,
        "mandiri": 8
      },
      "pkm": {
        "total_kegiatan": 28,
        "melibatkan_mahasiswa": 24,
        "hibah_pkm_nasional": 4,
        "hibah_internal": 24,
        "hibah_internasional": 0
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
      "kerjasama_dudika_aktif": 15,
      "_meta": {
        "source": "fallback",
        "available": false,
        "is_simulation": true,
        "endpoints": ["/kegiatan", "/luaran", "/kerja-sama"]
      }
    },
    "meta": {
      "is_simulation": true,
      "pending": [
        "akademik:/api/tracer-study",
        "akademik:/api/prestasi",
        "tridharma:pendanaan kegiatan belum tersedia",
        "api:pendanaan kegiatan"
      ]
    }
  },
  "errors": null
}
```

Angka di atas hanya contoh struktur. Nilai dapat berbeda menurut respons API atau fallback backend. Jika project tidak ditemukan, endpoint mengembalikan `404`.

### Catatan provenance dan fallback

- `tridharma._meta.source` membedakan `api` dan `fallback`; fallback memiliki `available: false` dan `is_simulation: true`.
- `meta.is_simulation` dihitung dari metadata Tridharma. **Ini bukan flag global** untuk seluruh bagian respons.
- Jumlah mahasiswa dapat memakai fallback `345`; respons mahasiswa saat ini hanya memberikan `total_aktif` dan `source`, tanpa flag live/simulasi.
- `lulusan` diambil dari `akademik:/api/lulusan/ringkasan` dengan filter `id_prodi` dan `tahun`; nilainya `null` bila endpoint gagal/kosong (tanpa fallback/simulasi) dan sumbernya tercantum di `sumber_data.lulusan`.
- Profil dosen dapat memakai data terkurasi; objek `dosen` saat ini tidak menyertakan metadata sumber.
- `meta.pending` saat ini berisi daftar integrasi yang belum tersedia dan bukan hasil health-check real-time; `akademik:/api/lulusan` hanya muncul bila ringkasan lulusan gagal diambil.
- Jangan menampilkan badge “API live” untuk mahasiswa atau dosen hanya karena `meta.is_simulation` bernilai `false`. Tampilkan provenance per bagian hanya jika backend menyediakan metadata yang cukup.
- `prodi` dapat `null` jika data tidak ditemukan dari API maupun fallback yang cocok dengan `id_prodi`.

### Pemakaian di UI

1. Tampilkan nama prodi/project dari objek yang dikembalikan; sediakan fallback UI bila `prodi` null.
2. Tampilkan kartu penelitian, PkM, publikasi, HKI, dan kerja sama dari `tridharma`.
3. Jika `tridharma._meta.is_simulation === true`, beri label **Simulasi/fallback** pada bagian Tridharma.
4. Render `meta.pending` sebagai informasi integrasi yang belum tersedia, bukan error request.
5. Jangan menjumlahkan atau menghitung ulang angka summary di frontend.

## 3. CRUD template narasi

Semua endpoint template hanya untuk Administrator dan Kaprodi:

```http
GET    /api/v1/narasi-templates
POST   /api/v1/narasi-templates
GET    /api/v1/narasi-templates/{id}
PUT    /api/v1/narasi-templates/{id}
PATCH  /api/v1/narasi-templates/{id}
DELETE /api/v1/narasi-templates/{id}
```

### Filter daftar

```http
GET /api/v1/narasi-templates?kategori_data=penelitian&is_active=true
```

- `kategori_data` (opsional): filter kategori.
- `is_active` (opsional): `true` atau `false`.
- Hasil diurutkan berdasarkan `kategori_data`, lalu `prioritas`.
- Endpoint saat ini mengembalikan semua hasil yang cocok; jangan mengasumsikan ada pagination.
- Item menyertakan relasi `subkriteria` dengan `id`, `kode_subkriteria`, dan `nama_subkriteria`.

### Kategori yang digunakan

Kategori default yang disediakan seeder:

| Kategori | Isi data utama |
|---|---|
| `dosen` | DTPS, doktor, sertifikasi, mahasiswa, rasio |
| `mahasiswa` | Jumlah mahasiswa aktif |
| `penelitian` | Kegiatan penelitian dan hibah |
| `pkm` | Kegiatan pengabdian dan hibah |
| `publikasi_hki` | Publikasi, paten, hak cipta |
| `kerjasama` | Kerja sama DUDIKA aktif |
| `tracer` | Lulusan dan tracer study |
| `umum` | Template umum untuk kategori lain |

`id_subkriteria: null` berarti template berlaku sebagai template umum untuk kategori tersebut. Jika ada template khusus subkriteria, backend memprioritaskan template khusus itu.

### Payload create/update

`POST` dan `PUT` menggunakan aturan validasi yang sama. Field wajib:

| Field | Tipe dan aturan |
|---|---|
| `kategori_data` | String, wajib, maksimum 80 karakter |
| `nama_template` | String, wajib, maksimum 255 karakter |
| `template_tersedia` | String, wajib, maksimum 20.000 karakter |

Field opsional:

| Field | Tipe dan aturan |
|---|---|
| `id_subkriteria` | Integer nullable; harus merupakan ID subkriteria yang ada |
| `template_tidak_tersedia` | String nullable, maksimum 20.000 karakter |
| `sumber_data` | Array string; setiap item maksimum 255 karakter |
| `field_mapping` | Array string; setiap item maksimum 120 karakter |
| `prioritas` | Integer antara 1–65.535 |
| `is_active` | Boolean |

Contoh:

```json
{
  "id_subkriteria": null,
  "kategori_data": "penelitian",
  "nama_template": "Penelitian dan hibah",
  "template_tersedia": "Program Studi {nama_program_studi} melaksanakan {penelitian_total_kegiatan} kegiatan penelitian.",
  "template_tidak_tersedia": "Data penelitian untuk {nama_program_studi} belum tersedia dari API.",
  "sumber_data": [
    "tridharma:/api/kegiatan?id_jenis_kegiatan=1",
    "tridharma:/api/luaran"
  ],
  "field_mapping": [
    "penelitian_total_kegiatan"
  ],
  "prioritas": 100,
  "is_active": true
}
```

`PUT` dan `PATCH` sama-sama menuju aksi update dan memerlukan tiga field wajib di atas; perlakukan keduanya sebagai penggantian nilai template, bukan partial update. `DELETE` menghapus record template. Untuk ID yang tidak ada, detail/update/delete mengembalikan `404`.

## 4. Generate dan simpan narasi subkriteria

### Generate draft

```http
GET /api/v1/projects/{projectId}/subkriteria/{subkriteriaId}/narasi-template
```

Role: Administrator, Kaprodi, Dosen. Project dan subkriteria harus ada, dan subkriteria harus berasal dari instrumen project tersebut; selain itu respons `404`.

Field penting pada `data`:

| Field | Fungsi |
|---|---|
| `status_ketersediaan_data` | Status ketersediaan; tampilkan nilai dari backend apa adanya. |
| `kategori_data` | Kategori yang dipilih backend berdasarkan nama subkriteria. |
| `template_id` | ID template yang dipakai; `null` jika memakai fallback internal. |
| `template` | Template sebelum placeholder diisi. |
| `draf_narasi` | Narasi yang disiapkan untuk ditinjau/diedit user. |
| `draft_narasi` | Hasil pengisian placeholder template generik. |
| `variabel_pakem` | Nilai variabel yang dipetakan dari `field_mapping`; isinya dapat berbeda antar template. |
| `data_agregasi` | Snapshot agregasi data yang digunakan untuk membentuk draft. |
| `data_lengkap` | Flag kelengkapan data agregasi dosen/mahasiswa. |
| `sumber_data` | Daftar sumber yang tercatat pada template; array kosong bila tidak tersedia. |
| `is_simulasi` | Penanda simulasi menurut aturan kategori/template backend. |
| `narasi_tersimpan` | Narasi yang terakhir disimpan, atau `null`. |
| `catatan` | Daftar catatan tentang data yang belum lengkap. |

Contoh ringkas:

```json
{
  "success": true,
  "message": "Template narasi subkriteria berhasil di-generate",
  "data": {
    "id_project": 10,
    "id_subkriteria": 12,
    "kode_subkriteria": "C.2.2",
    "nama_subkriteria": "Kualifikasi, Kecukupan, dan Kompetensi Dosen Tetap",
    "kategori_data": "dosen",
    "template_id": 1,
    "status_ketersediaan_data": "Tersedia Lengkap",
    "is_simulasi": true,
    "data_lengkap": true,
    "variabel_pakem": {
      "jumlah_dosen_homebase": 23,
      "jumlah_doktor": 5,
      "jumlah_mahasiswa": 345
    },
    "draf_narasi": "Program Studi ... didukung oleh 23 DTPS ...",
    "draft_narasi": "Program Studi ...",
    "sumber_data": [
      "tridharma:/api/dosen",
      "akademik:/api/mahasiswa"
    ],
    "narasi_tersimpan": null,
    "catatan": []
  },
  "errors": null
}
```

Contoh hanya menggambarkan bentuk respons; `variabel_pakem`, status, dan teks narasi bergantung kategori serta template aktif. Placeholder dengan nilai `null` atau string kosong akan diisi `[belum tersedia]`.

Nilai `status_ketersediaan_data` dapat mencakup `Tersedia Lengkap`, `Data simulasi - belum terverifikasi`, `Data tidak tersedia di API`, atau `Data tidak tersedia di API Akademik` (fallback lama). Jangan mengasumsikan hanya satu enum tetap; tampilkan status yang dikirim dan gunakan pemetaan badge yang toleran terhadap nilai baru.

### Simpan narasi hasil edit

```http
PUT /api/v1/projects/{projectId}/subkriteria/{subkriteriaId}/narasi
```

Administrator/Kaprodi dapat menyimpan. Dosen harus menjadi `PJ` atau `PIC` pada setidaknya satu indikator milik subkriteria tersebut dalam project.

Payload:

```json
{
  "narasi_disunting": "Narasi hasil tinjauan dan penyesuaian oleh program studi.",
  "catatan_revisi": "Verifikasi jumlah dosen dengan dokumen pendukung."
}
```

- `narasi_disunting`: wajib, string 20–10.000 karakter.
- `narasi`: alias kompatibilitas untuk `narasi_disunting`; backend menyinkronkan keduanya jika hanya satu dikirim.
- `catatan_revisi`: opsional, string maksimum 1.000 karakter.
- Backend menyimpan snapshot `data_agregasi` bersama narasi; snapshot yang tersimpan tidak berubah ketika data sumber kemudian berubah.
- Response berisi `narasi_final`, `narasi`, `disunting_oleh`, `catatan_revisi`, `data_agregasi`, dan `updated_at`.
- Untuk Dosen yang tidak ditugaskan, tampilkan pesan akses ditolak dari respons `403`; jangan hanya menyembunyikan error.

## 5. Scoring, progress, evidence, dan assignment

| Endpoint | Pemakaian frontend |
|---|---|
| `GET /api/v1/projects/{id}/scoring-result` | Hasil scoring project dari data penilaian tersimpan. Render rincian/rekap yang dikirim API. |
| `GET /api/v1/projects/{id}/scoring-simulation?jumlah_mahasiswa={n}` | Simulasi scoring kuantitatif; query `jumlah_mahasiswa` opsional dan default backend `0`. |
| `GET /api/v1/projects/{id}/review-summary` | Rekapitulasi review penilaian project. |
| `GET /api/v1/projects/{id}/composite-overview` | Ringkasan gabungan project untuk halaman overview. |
| `GET /api/v1/projects/{id}/dashboard-progress` | Progres pengisian evidence per kriteria dan project. |
| `GET /api/v1/projects/{id}/readiness` | Pemeriksaan kesiapan submit; tampilkan daftar kekurangan dari API. |
| `GET /api/v1/projects/{id}/placeholder-modules` | Metadata modul placeholder; gunakan untuk tampilan read-only. |
| `GET /api/v1/projects/{id}/indicators/{indicatorId}/evidence` | Membaca evidence satu indikator. |
| `PUT /api/v1/projects/{id}/indicators/{indicatorId}/evidence` | Menyimpan/memperbarui link evidence; hanya Administrator/Kaprodi. |
| `GET /api/v1/projects/{id}/evidence-overview` | Ringkasan evidence SPMI 4 pilar. |
| `GET /api/v1/dosen/my-assignments` | Daftar assignment user login untuk halaman My Assignment. |

Catatan implementasi:

- Jangan menghitung ulang formula bobot, skor rubrik, nilai akhir, atau predikat di frontend. API adalah sumber perhitungan.
- `scoring-result` dan `scoring-simulation` memiliki tujuan berbeda: yang satu membaca penilaian project, yang lain menjalankan simulasi kuantitatif.
- Tampilkan semua indikator, termasuk yang belum memiliki evidence atau bersifat placeholder; bedakan status dan aksi yang diizinkan.
- C.2 dan C.5 yang dikembalikan sebagai placeholder bersifat read-only. Jangan menambahkannya sebagai form editable di My Assignment.
- Link evidence dibuka dengan tab baru dan atribut aman:

```html
target="_blank"
rel="noopener noreferrer"
```

## 6. Pola API client

Contoh TypeScript generik; sesuaikan dengan client dan manajemen token aplikasi frontend:

```ts
type ApiResponse<T> = {
  success: boolean;
  message: string;
  data: T | null;
  errors: unknown;
};

async function getDataSummary<T>(
  apiBaseUrl: string,
  projectId: number,
  token: string,
): Promise<T> {
  const response = await fetch(
    `${apiBaseUrl}/api/v1/projects/${projectId}/data-summary`,
    {
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
      },
    },
  );

  const body = (await response.json()) as ApiResponse<T>;

  if (!response.ok || !body.success || body.data === null) {
    throw new Error(body.message || "Gagal memuat ringkasan data.");
  }

  return body.data;
}
```

Gunakan pola yang sama untuk request lainnya, dengan `Content-Type: application/json` dan body JSON pada POST/PUT. Jangan menampilkan objek `errors` mentah kepada user; ubah error validasi menjadi pesan per field dan error server menjadi pesan umum.

## 7. Aturan state dan tampilan

1. Bedakan loading, empty, partial, error, dan success state.
2. Gunakan `success`, `message`, HTTP status, serta metadata sumber untuk menentukan state; jangan menyimpulkan ketersediaan data hanya dari angka `0`.
3. Jangan menandai data sebagai resmi/live hanya berdasarkan keberadaan nilai. Fallback dapat berisi angka.
4. Badge simulasi harus mengikuti flag sumber yang tersedia (`tridharma._meta.is_simulation` atau `data.is_simulasi`) dan diberi teks yang jelas.
5. Untuk bagian yang tidak memiliki metadata provenance, jangan tampilkan klaim “live dari API”.
6. Jangan menghapus baris dengan nilai kosong dari tabel indikator; tampilkan nilai/status kosong dan jelaskan aksi yang masih diperlukan.
7. Untuk aksi 403, tampilkan pemberitahuan bahwa user tidak berwenang/ tidak ditugaskan; untuk 422, pertahankan input dan tampilkan error validasi.
8. Pertahankan role guard di UI untuk pengalaman pengguna, tetapi tetap tangani 403 karena backend merupakan sumber otorisasi final.

## 8. Pembagian tugas untuk 4 orang

### Anggota 1 — Dashboard dan ringkasan data

- Buat service untuk `data-summary` dan tipe responsnya.
- Bangun kartu mahasiswa, DTPS, penelitian, PkM, publikasi, HKI, kerja sama, dan status integrasi.
- Tandai fallback Tridharma berdasarkan `tridharma._meta`; jangan memakai flag itu sebagai provenance mahasiswa/dosen.
- Tampilkan `meta.pending`, loading/empty/error state, dan respons `404` project.

### Anggota 2 — Template dan narasi subkriteria

- Integrasikan GET generate narasi dan PUT simpan narasi.
- Tampilkan `draf_narasi`, `variabel_pakem`, `data_agregasi`, status, sumber, dan catatan.
- Buat form simpan narasi dengan validasi minimal 20 karakter dan penanganan `403`/`422`.
- Buat CRUD `/narasi-templates` untuk Administrator/Kaprodi, termasuk filter, prioritas, status aktif, dan placeholder field mapping.

### Anggota 3 — Penilaian dan scoring

- Integrasikan `scoring-result`, `scoring-simulation`, `review-summary`, dan `composite-overview`.
- Tampilkan rincian skor/bobot/predikat persis seperti respons API.
- Bedakan hasil scoring tersimpan dengan simulasi kuantitatif.
- Tampilkan peringatan sumber/fallback dan kekurangan data tanpa menghitung ulang formula.

### Anggota 4 — Evidence, My Assignment, dan layout

- Integrasikan My Assignment, evidence indikator, dashboard progress, readiness, dan overview SPMI.
- Terapkan aksi berdasarkan role serta status placeholder/read-only.
- Buka link evidence dengan tab baru dan `rel="noopener noreferrer"`.
- Rapikan navigasi/sidebar dan uji responsive layout.

## 9. Urutan implementasi dan acceptance checklist

1. Pastikan base URL, JWT, refresh/logout, dan parser response envelope sudah tersedia.
2. Pastikan migration dan seeder `TemplateNarasiSeeder` sudah dijalankan pada backend.
3. Buat API client, tipe data, serta penanganan error umum.
4. Integrasikan dashboard `data-summary`, termasuk fallback dan `meta.pending`.
5. Integrasikan generate/simpan narasi, lalu CRUD template.
6. Integrasikan scoring, evidence, readiness, dan My Assignment.
7. Uji seluruh halaman dengan Administrator, Kaprodi, Dosen PIC, dan Dosen non-PIC.
8. Uji data live, fallback/simulasi, nilai kosong, project/subkriteria tidak ditemukan, `401`, `403`, dan `422`.
9. Pastikan UI tidak mengirim request tulis dari role yang tidak berhak dan tetap menangani penolakan backend.

## 10. Batasan integrasi backend saat ini

- Ringkasan lulusan sudah terintegrasi dari `GET /api/lulusan/ringkasan`; endpoint tracer study, prestasi, dan pendanaan kegiatan masih belum tersedia.
- Data mahasiswa dapat memakai fallback `345`, sementara response belum memiliki flag sumber khusus.
- Data dosen dapat memakai data terkurasi, tetapi response profil belum menyertakan metadata live/fallback.
- Metadata `meta.pending` bersifat daftar integrasi yang belum tersedia, bukan status koneksi real-time.
- Data Tridharma menyediakan `_meta` untuk membedakan API dan fallback; gunakan metadata tersebut hanya untuk bagian Tridharma.
- Data simulasi boleh dipakai untuk demo/preview, tetapi harus diberi label dan tidak boleh dipresentasikan sebagai data resmi terverifikasi.
