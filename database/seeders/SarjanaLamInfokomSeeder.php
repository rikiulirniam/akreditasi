<?php

namespace Database\Seeders;

use App\Models\Indikator;
use App\Models\IndikatorAspek;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\LembagaAkreditasi;
use App\Models\Rubrik;
use App\Models\Subkriteria;
use App\Models\TemplateNarasiIndikator;
use App\Models\VersiInstrumen;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seed instrumen LAM-INFOKOM 2.1 jenjang Sarjana: 82 butir, total bobot 400.
 *
 * Data diambil dari ANALISIS_MATRIKS_LAM_INFOKOM_DAN_API.csv hasil verifikasi
 * researcher dan ditanamkan agar seeder tidak bergantung pada file CSV saat produksi.
 */
class SarjanaLamInfokomSeeder extends Seeder
{
    /**
     * Nama resmi kriteria LAM-INFOKOM 2.1 (kode A/B tidak diubah).
     *
     * @var array<string, string>
     */
    public const NAMA_KRITERIA_RESMI = [
        '1' => 'Budaya Mutu',
        '2' => 'Relevansi Pendidikan',
        '3' => 'Relevansi Penelitian',
        '4' => 'Relevansi PkM',
        '5' => 'Akuntabilitas',
        '6' => 'Diferensiasi Misi',
    ];

    private const ROWS = [
        0 => [
            'no' => 1,
            'kode' => 'A',
            'kriteria' => 'Bagian A & B',
            'bobot' => 4.0,
            'deskripsi' => 'Kondisi Eksternal',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        1 => [
            'no' => 2,
            'kode' => 'B',
            'kriteria' => 'Bagian A & B',
            'bobot' => 4.0,
            'deskripsi' => 'Profil Unit Pengelola Program Studi / Analisis Internal',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/upps (Akademik); GET /api/perguruan-tinggi (Akademik); GET /api/prodi (Akademik)',
            'sumber' => 'Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Visi/misi ada di upps.perguruan_tinggi.* atau /api/perguruan-tinggi, bukan upps.visi_misi_pt. Prodi live: kode_prodi, jenjang D4, sk_pendirian, status_akreditasi. Data profil; skor tetap manual/kualitatif.',
            'field_api' => 'upps.perguruan_tinggi.visi; upps.perguruan_tinggi.misi (atau /api/perguruan-tinggi.visi/misi); upps.nama_upps/nama; upps.pimpinan; prodi.kode_prodi; prodi.nama_prodi; prodi.jenjang; prodi.sk_pendirian; prodi.status_akreditasi',
            'syarat' => '',
            'aspek' => '',
            'verifikasi' => 'TERVERIFIKASI (GET live 2026-11-29; field dikoreksi)',
            'kategori' => 'DATA/BAKTI OTOMATIS, SKOR MANUAL',
        ],
        2 => [
            'no' => 3,
            'kode' => '1.1.A',
            'kriteria' => 'Kriteria 1',
            'bobot' => 3.0,
            'deskripsi' => '1.1 [PENETAPAN] A. Kebijakan, standar, dan indikator terkait sistem tata kelola internal UPPS dan/ atau PT berikut SOP, yang mencakup administrasi akademik, keuangan, SDM, dan aspek lain dalam siklus PPEPP, di tingkat UPPS dan/atau PT.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, dan 3.',
            'aspek' => '1. 1 [PENETAPAN] kebijakan, standar, dan indikator terkait sistem tata kelola internal UPPS dan/ atau PT berikut SOP, yang mencakup administrasi akademik, keuangan, SDM, dan aspek lain dalam siklus PPEPP, di tingkat UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        3 => [
            'no' => 4,
            'kode' => '1.1.B',
            'kriteria' => 'Kriteria 1',
            'bobot' => 2.5,
            'deskripsi' => 'B. Kebijakan, standar dan indikator terkait fungsi SPMI dengan SDM yang kompeten sebagai pelaksana di tingkat UPPS dan/atau PT.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Fungsi SPMI dengan; 2. SDM yang kompeten sebagai pelaksana di tingkat UPPS dan/atau PT. Syarat Unggul (minimal skor 3.00) : Memenuhi semua aspek dengan bukti lengkap',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        4 => [
            'no' => 5,
            'kode' => '1.2.A',
            'kriteria' => 'Kriteria 1',
            'bobot' => 5.0,
            'deskripsi' => '1.2 [PELAKSANAAN] A. Efektifitas pelaksanaan kegiatan terkait sistem tata kelola internal UPPS dan/ atau PT berikut SOP, yang mencakup administrasi akademik, keuangan, SDM, dan aspek lain dalam siklus PPEPP, di tingkat UPPS dan/atau PT. Dokumen pendukung misalnya laporan tahunan pimpinan UPPS dan/atau PT.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, dan 3.',
            'aspek' => '1. 2. [PELAKSANAAN] kegiatan terkait standar dan indikator yang menunjukkan berfungsinya sistem tata kelola internal UPPS dan/atau PT berikut, SOP, yang mencakup:; 1. Administrasi akademik,; 2. Administrasi keuangan,; 3. Administrasi SDM,; 4. Aspek lain dalam siklus PPEPP, di tingkat UPPS dan/atau PT, dokumen pendukung misalnya laporan tahunan pimpinan UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        5 => [
            'no' => 6,
            'kode' => '1.2.B',
            'kriteria' => 'Kriteria 1',
            'bobot' => 5.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan standar dan indikator yang menunjukkan berfungsinya berfungsinya SPMI dengan SDM yang kompeten sebagai pelaksana di tingkat UPPS dan/atau PT.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Berfungsinya SPMI dengan; 2. SDM yang kompeten sebagai pelaksana di tingkat UPPS dan/atau PT. Syarat Unggul (minimal skor 3.00): Memenuhi semua aspek dengan bukti lengkap',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        6 => [
            'no' => 7,
            'kode' => '1.3.A',
            'kriteria' => 'Kriteria 1',
            'bobot' => 5.0,
            'deskripsi' => '1.3. [EVALUASI] A. Efektifitas keberkalaan pelaksanaan evaluasi ketercapaian standar dan indikator terkait sistem tata kelola Internal UPPS dan/atau PT berikut SOP, yang mencakup Administrasi Akademik, Keuangan, SDM, dan aspek lain di tingkat UPPS dan/atau PT.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, dan 3.',
            'aspek' => '1. 3. [EVALUASI] keberkalaan pelaksanaan evaluasi ketercapaian standar dan indikator terkait sistem tata kelola internal UPPS dan/atau PT berikut SOP, yang mencakup:; 1. Administrasi akademik,; 2. Administrasi keuangan,; 3. Administrasi SDM,; 4. Aspek lain dalam siklus PPEPP, di tingkat UPPS dan/atau PT, dokumen pendukung misalnya laporan tahunan pimpinan UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        7 => [
            'no' => 8,
            'kode' => '1.3.B',
            'kriteria' => 'Kriteria 1',
            'bobot' => 5.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan evaluasi ketercapaian standar dan indikator terkait fungsi SPMI dan SDM pelaksana di tingkat UPPS dan/atau PT.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi semua aspek dengan bukti lengkap.',
            'aspek' => '1. Fungsi SPMI dengan; 2. SDM pelaksana di tingkat UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        8 => [
            'no' => 9,
            'kode' => '1.4.A',
            'kriteria' => 'Kriteria 1',
            'bobot' => 2.0,
            'deskripsi' => '1.4. [PENGENDALIAN] A. Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait sistem tata kelola internal UPPS dan/atau PT berikut SOP, yang mencakup',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, dan 3.',
            'aspek' => '1. 4. [PENGENDALIAN] tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait sistem tata kelola internal UPPS dan/atau PT berikut SOP, yang mencakup:; 1. Administrasi akademik,; 2. Administrasi keuangan,; 3. Administrasi SDM,; 4. Aspek lain dalam siklus PPEPP, di tingkat UPPS dan/atau PT, dokumen pendukung misalnya laporan tahunan pimpinan UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        9 => [
            'no' => 10,
            'kode' => '1.4.B',
            'kriteria' => 'Kriteria 1',
            'bobot' => 2.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait fungsi SPMI dan SDM Pelaksananya di tingkat PT/UPPS.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi semua aspek dengan bukti lengkap.',
            'aspek' => '1. Fungsi SPMI dengan; 2. SDM yang kompeten sebagai pelaksana di tingkat UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        10 => [
            'no' => 11,
            'kode' => '1.5.A',
            'kriteria' => 'Kriteria 1',
            'bobot' => 5.0,
            'deskripsi' => '1.5. [PENINGKATAN] A. Efektifitas peningkatan/ optimalisasi standar dan indikator terkait sistem tata kelola internal UPPS dan/atau PT berikut SOP, yang mencakup administrasi akademik, keuangan, sdm, dan aspek lain dalam siklus PPEPP di tingkat UPPS dan/atau PT.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, dan 3.',
            'aspek' => '1. 5. [PENINGKATAN] Peningkatan/optimalisasi standar dan indikator terkait sistem tata kelola internal UPPS dan/atau PT berikut SOP, yang mencakup:; 1. Administrasi akademik,; 2. Administrasi keuangan,; 3. Administrasi SDM, dan; 4. Aspek lain dalam siklus PPEPP, di tingkat UPPS dan/atau PT, dokumen pendukung misalnya laporan tahunan pimpinan UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        11 => [
            'no' => 12,
            'kode' => '1.5.B',
            'kriteria' => 'Kriteria 1',
            'bobot' => 5.0,
            'deskripsi' => 'B. Efektifitas peningkatan/ optimalisasi standar dan indikator terkait fungsi SPMI dan SDM pelaksana di tingkat UPPS dan/atau PT .',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi semua aspek dengan bukti lengkap.',
            'aspek' => '1. Fungsi SPMI dengan; 2. SDM yang kompeten sebagai pelaksana di tingkat UPPS dan/atau PT',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        12 => [
            'no' => 13,
            'kode' => '2.1.A',
            'kriteria' => 'Kriteria 2',
            'bobot' => 5.0,
            'deskripsi' => '2.1. [PENETAPAN] A. Kebijakan, standar dan indikator terkait sarana dan prasarana pendidikan, DTPR, dan pembiayaan pendidikan, penerimaan mahasiswa baru dalam rangka Perluasan akses, keragaman asal calon mahasiswa (misal: asal, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '2. 1. [PENETAPAN] kebijakan, standar dan indikator terkait:; 1. Sarana dan prasarana pendidikan,; 2. DTPR,; 3. Pembiayaan pendidikan, dan; 4. Penerimaan mahasiswa baru dalam rangka perluasan akses, keragaman asal calon mahasiswa (misal: asal, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus. Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1, 2, 3, dan sebagian aspek 4',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        13 => [
            'no' => 14,
            'kode' => '2.1.B',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'B. Kebijakan, standar dan indikator terkait isi pembelajaran dan rancangan kurikulum outcome-based education, yang mencakup soft dan hard competence (memenuhi KKNI Level 6), yang ditetapkan oleh Perguruan tinggi serta keterlibatan/masukan pemangku kepentingan (stakeholder) dalam penyusunannya.',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/kurikulum (Akademik); GET /api/cpl (Akademik); GET /api/mata-kuliah/{mataKuliahId}/cpl (Akademik)',
            'sumber' => 'Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Kurikulum memakai dokumen_url, sk_kurikulum, profil_lulusan (bukan url_dokumen). CPL memakai kode_cpl, deskripsi_cpl, kategori. Path CPL MK resmi: /api/mata-kuliah/{mataKuliahId}/cpl. Data pendukung; skor tetap manual.',
            'field_api' => 'kurikulum.id; kurikulum.nama_kurikulum; kurikulum.dokumen_url; kurikulum.sk_kurikulum; kurikulum.profil_lulusan; cpl.kode_cpl; cpl.deskripsi_cpl; cpl.kategori; mata_kuliah_cpl.cpl_id/bobot_kontribusi (via /api/mata-kuliah/{id}/cpl)',
            'syarat' => '',
            'aspek' => '1. Isi pembelajaran dan rancangan kurikulum outcome-based education/OBE, yang mencakup soft dan hard competence (memenuhi KKNI level 6), yang ditetapkan oleh perguruan tinggi, dan; 2. Keterlibatan/masukan pemangku kepentingan (stakeholder) dalam penyusunannya. Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1 dan memenuhi sebagian aspek 2',
            'verifikasi' => 'TERVERIFIKASI (GET live 2026-11-29; field dikoreksi)',
            'kategori' => 'DATA/BAKTI OTOMATIS, SKOR MANUAL',
        ],
        14 => [
            'no' => 15,
            'kode' => '2.1.C',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'C. Kebijakan, standar dan indikator tentang fleksibilitas dalam proses pembelajaran (luring, daring, atau hibrida, CBL, PBL, micro-credential, rekognisi pembelajaran lampau (RPL) yang Relevan dengan bidang keilmuan PS, penciptaan suasana akademik, dan penilaian pembelajaran serta pemenuhan beban belajar.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Fleksibilitas dalam proses pembelajaran (luring, daring, atau hibrida, CBL, PBL, micro-credential, rekognisi pembelajaran lampau (RPL)) yang relevan dengan bidang keilmuan PS,; 2. Penciptaan suasana akademik,; 3. Penilaian pembelajaran, dan; 4. Pemenuhan beban belajar. Syarat Unggul (minimal skor 3.00): Memenuhi aspek 2, 3, 4, dan sebagian aspek 1',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        15 => [
            'no' => 16,
            'kode' => '2.1.D',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'D. Kebijakan, standar dan indikator terkait prestasi mahasiswa dan kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi), dan apresiasi kompetensi lulusan oleh masyarakat dunia usaha, dunia industri, dan dunia kerja (DUDIKA), serta sebaran kerja lulusan (lokal, nasional, internasional).',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Prestasi mahasiswa; 2. Kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi) dan apresiasi kompetensi lulusan oleh masyarakat dan dunia usaha, dunia industri dan dunia kerja (DUDIKA), dan; 3. Sebaran kerja lulusan (lokal, nasional, internasional) Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1 dan 2, dan sebagian aspek 3',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        16 => [
            'no' => 17,
            'kode' => '2.2.A',
            'kriteria' => 'Kriteria 2',
            'bobot' => 9.0,
            'deskripsi' => '2.2. [PELAKSANAAN] A. Efektifitas pelaksanaan kegiatan terkait Sarana dan prasarana pendidikan, DTPR, dan pembiayaan pendidikan, penerimaan mahasiswa baru dalam rangka Perluasan akses, keragaman asal calon mahasiswa (misal: asal, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus..',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/dosen (Tridharma); GET /api/v1/dosen/rasio (Tridharma); GET /api/mahasiswa (Akademik)',
            'sumber' => 'Tridharma (K2) & Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. /api/dosen TIDAK punya status_homebase/is_certified; ada sertifikasi_dosen. Rasio memakai total_mahasiswa_k1,total_dtps,total_dosen_aktif,rasio_dosen_mahasiswa,status_rasio,sebaran_jabatan (contoh live 425/10/42.5). ASUMSI KRITIS: status_homebase tidak ada; jangan default true tanpa kebijakan. pendidikan_terakhir/jabatan perlu normalisasi eksplisit.',
            'field_api' => 'dosen.nidn; dosen.nama_dosen; dosen.pendidikan_terakhir; dosen.jabatan_akademik.nama_jabatan; dosen.status_dosen; dosen.sertifikasi_dosen; rasio.total_mahasiswa_k1; rasio.total_dtps; rasio.total_dosen_aktif; rasio.rasio_dosen_mahasiswa; rasio.status_rasio; rasio.sebaran_jabatan; mahasiswa.total/count (array polos, per_page diabaikan)',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4.',
            'aspek' => '2. 2. [PELAKSANAAN] kegiatan terkait standar dan indikator tentang:; 1. Sarana dan prasarana pendidikan,; 2. DTPR,; 3. Pembiayaan pendidikan,; 4. Penerimaan mahasiswa baru dalam rangka perluasan akses, keragaman asal calon mahasiswa (misal: asal, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; status_homebase tidak ada)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        17 => [
            'no' => 18,
            'kode' => '2.2.B',
            'kriteria' => 'Kriteria 2',
            'bobot' => 7.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan Kegiatan terkait isi pembelajaran dan rancangan kurikulum outcome-based education, yang mencakup soft dan hard competence (memenuhi KKNI Level 6), yangDitetapkan oleh perguruan tinggi serta keterlibatan/masukan pemangku kepentingan (stakeholder) dalam penyusunannya.',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/mata-kuliah (Akademik); GET /api/mata-kuliah/{id}/cpl (Akademik); GET /api/kerja-sama (Tridharma); GET /api/kelas/{id}/mata-kuliah (Akademik)',
            'sumber' => 'Akademik (K1) & Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. mata_kuliah pakai kode_mata_kuliah; tidak ada rps_url/metode_pembelajaran/kategori/jenis_mk. RPS/evidence ada di /api/kelas/{id}/mata-kuliah.evidence[]; /api/rps & /api/mata-kuliah/{id}/rps 200 tapi data []. Keterlibatan DUDIKA kualitatif; skor manual.',
            'field_api' => 'mata_kuliah.id; mata_kuliah.kode_mata_kuliah; mata_kuliah.nama_mata_kuliah; mata_kuliah.sks_teori; mata_kuliah.sks_praktik; mata_kuliah_cpl.cpl_id/bobot_kontribusi; kerja_sama.id; kerja_sama.judul_kerja_sama; kerja_sama.mitra.nama_mitra; kerja_sama.jenis_kerja_sama.nama_jenis_kerjasama; kerja_sama.tingkat; kerja_sama.status; kerja_sama.tanggal_mulai; kerja_sama.tanggal_selesai; kerja_sama.bentuk_kegiatan; kerja_sama.bukti_dokumen; kelas_mata_kuliah.evidence[] (RPS/Kontrak Kuliah/Presensi/Soal Ujian)',
            'syarat' => '',
            'aspek' => '',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; RPS/metode tidak eksplisit di MK)',
            'kategori' => 'DATA/BAKTI OTOMATIS, SKOR MANUAL',
        ],
        18 => [
            'no' => 19,
            'kode' => '2.2.C',
            'kriteria' => 'Kriteria 2',
            'bobot' => 7.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan Kegiatan terkait standar dan indikator tentang fleksibilitas dalam proses pembelajaran (luring, daring, atau hibrida, CBL, PBL, micro- credential, rekognisi pembelajaran lampau (RPL) yang relevan dengan bidang keilmuan PS, penciptaan suasana akademik, dan penilaian pembelajaran serta pemenuhan beban belajar.',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/mata-kuliah (Akademik); GET /api/kelas (Akademik); GET /api/kelas/{id}/mata-kuliah (Akademik)',
            'sumber' => 'Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. /api/kelas tidak punya mata_kuliah_id/dosen_id top-level; ada di /api/kelas/{id}/mata-kuliah. Metode PBL/CBL/suasana akademik tidak eksplisit di API; inferensi dari RPS/evidence. Skor manual.',
            'field_api' => 'mata_kuliah.kode_mata_kuliah; mata_kuliah.nama_mata_kuliah; mata_kuliah.sks_teori; mata_kuliah.sks_praktik; kelas.id; kelas.nama_kelas; kelas_mata_kuliah.mata_kuliah_id; kelas_mata_kuliah.dosen_id; kelas_mata_kuliah.evidence[] (RPS/Kontrak Kuliah/Presensi/Soal Ujian)',
            'syarat' => 'Memenuhi aspek 2, 3, 4, dan sebagian aspek 1',
            'aspek' => '1. Fleksibilitas dalam proses pembelajaran (luring, daring, atau hibrida, CBL, PBL, micro-credential, rekognisi pembelajaran lampau (RPL)) yang relevan dengan bidang keilmuan PS,; 2. Penciptaan suasana akademik,; 3. Penilaia pembelajaran, dan; 4. Pemenuhan beban belajar',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; relasi kelas-MK di endpoint detail)',
            'kategori' => 'DATA/BAKTI OTOMATIS, SKOR MANUAL',
        ],
        19 => [
            'no' => 20,
            'kode' => '2.2.D',
            'kriteria' => 'Kriteria 2',
            'bobot' => 30.0,
            'deskripsi' => 'D. Efektifitas pelaksanaan',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        20 => [
            'no' => 21,
            'kode' => '2.3.A',
            'kriteria' => 'Kriteria 2',
            'bobot' => 5.0,
            'deskripsi' => '2.3. [EVALUASI] A. Efektifitas pelaksanaan evaluasi ketercapaian standar dan indikator tentang sarana dan prasarana pendidikan, DTPR, dan pembiayaan pendidikan, penerimaan mahasiswa baru dalam rangka Perluasan akses, keragaman asal calon mahasiswa (misal: asal, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4.',
            'aspek' => '2. 3. [EVALUASI] evaluasi ketercapaian standar dan indikator tentang; 1. Sarana dan prasarana pendidikan,; 2. DTPR,; 3. Pembiayaan pendidikan, dan; 4. Penerimaan mahasiswa baru dalam rangka perluasan akses, keragaman asal calon mahasiswa (misal: asal, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        21 => [
            'no' => 22,
            'kode' => '2.3.B',
            'kriteria' => 'Kriteria 2',
            'bobot' => 5.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan evaluasi ketercapaian standar dan indikator terkait isi pembelajaran dan rancangan kurikulum outcome- based education, yang mencakup soft dan hard competence (memenuhi KKNI Level 6), yang ditetapkan oleh perguruan tinggi serta keterlibatan/masukan pemangku kepentingan (stakeholder) dalam penyusunannya',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Isi pembelajaran dan rancangan kurikulum outcome-based education/OBE, yang mencakup soft dan hard competence (memenuhi KKNI level 6), yang ditetapkan oleh perguruan tinggi dan; 2. Keterlibatan/masuk an pemangku kepentingan (stakeholder) dalam penyusunannya. Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1 dan memenuhi sebagian aspek 2',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        22 => [
            'no' => 23,
            'kode' => '2.3.C',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait fleksibilitas dalam proses pembelajaran (luring, daring, atau hibrida, CBL, PBL, micro- credential, rekognisi pembelajaran lampau (RPL) yang relevan dengan bidang keilmuan PS, penciptaan suasana akademik, dan penilaian pembelajaran serta pemenuhan beban belajar',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 2, 3, 4, dan sebagian aspek 1',
            'aspek' => '1. Fleksibilitas dalam proses pembelajaran (luring, daring, atau hibrida, CBL, PBL, micro-credential, rekognisi pembelajaran lampau (RPL)) yang relevan dengan bidang keilmuan PS; 2. Penciptaan suasana akademik,; 3. Penilaian pembelajaran, dan; 4. Pemenuhan beban belajar',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        23 => [
            'no' => 24,
            'kode' => '2.3.D',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'D. Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait prestasi mahasiswa dan kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi) dan apresiasi kompetensi lulusan oleh masyarakat dan dunia usaha, dunia industri dan dunia kerja (DUDIKA), serta sebaran kerja lulusan (lokal, nasional, internasional).',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1 dan 2, dan sebagian aspek 3.',
            'aspek' => '1. Prestasi mahasiswa,; 2. Kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi) dan apresiasi kompetensi lulusan oleh masyarakat dan dunia usaha, dunia industri dan dunia kerja (DUDIKA), dan; 3. Sebaran kerja lulusan (lokal, nasional, internasional)',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        24 => [
            'no' => 25,
            'kode' => '2.4.A',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => '2.4. [PENGENDALIAN] A. Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait sarana dan prasarana pendidikan, DTPR, Dan pembiayaan pendidikan, penerimaan mahasiswa baru dalam rangka Perluasan akses, Keragaman asal calon mahasiswa (misal: tempat, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4.',
            'aspek' => '2. 4. [PENGENDALIAN] tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait:; 1. Sarana dan prasarana pendidikan,; 2. DTPR,; 3. Pembiayaan pendidikan, dan; 4. Penerimaan mahasiswa baru dalam rangka perluasan akses, keragaman asal calon mahasiswa (misal: asal, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        25 => [
            'no' => 26,
            'kode' => '2.4.B',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait isi pembelajaran dan rancangan kurikulum outcome- based education, yang mencakup soft dan hard competence (memenuhi KKNI Level 6), yang Ditetapkan oleh Perguruan tinggi serta keterlibatan/masukan pemangku kepentingan (stakeholder) dalam penyusunannya.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Isi pembelajaran dan rancangan kurikulum outcome- based education/OBE, yang mencakup soft dan hard competence (memenuhi KKNI level 6), yang ditetapkan oleh perguruan tinggi, dan; 2. Keterlibatan/masuk an pemangku kepentingan (stakeholder) dalam penyusunannya. Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1 dan memenuhi sebagian aspek 2',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        26 => [
            'no' => 27,
            'kode' => '2.4.C',
            'kriteria' => 'Kriteria 2',
            'bobot' => 3.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        27 => [
            'no' => 28,
            'kode' => '2.4.D',
            'kriteria' => 'Kriteria 2',
            'bobot' => 3.0,
            'deskripsi' => 'D. Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait prestasi mahasiswa dan kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi) dan apresiasi kompetensi lulusan oleh masyarakat dan dunia usaha, dunia industri dan dunia kerja (DUDIKA), serta sebaran kerja lulusan (lokal, nasional, internasional)',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1 dan 2, dan sebagian aspek 3.',
            'aspek' => '1. Prestasi mahasiswa; 2. Kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi) dan apresiasi kompetensi lulusan oleh masyarakat dan dunia usaha, dunia industri dan dunia kerja (DUDIKA),; 3. Sebaran kerja lulusan (lokal, nasional, internasional)',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        28 => [
            'no' => 29,
            'kode' => '2.5.A',
            'kriteria' => 'Kriteria 2',
            'bobot' => 5.0,
            'deskripsi' => '2.5. [PENINGKATAN] A. Efektifitas peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait sarana dan prasarana pendidikan, DTPR, dan pembiayaan pendidikan, penerimaan mahasiswa baru dalam rangka perluasan akses, keragaman asal calon mahasiswa (misal: tempat, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4.',
            'aspek' => '2. 5. [PENINGKATAN] peningkatan/optimalis asi hasil ketercapaian standar dan indikator terkait:; 1. Sarana dan prasarana pendidikan,; 2. DTPR,; 3. Pembiayaan pendidikan,; 4. Penerimaan mahasiswa baru dalam rangka perluasan akses, keragaman asal calon mahasiswa (misal: tempat, suku, jenis kelamin), program afirmasi, dan calon mahasiswa berkebutuhan khusus',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        29 => [
            'no' => 30,
            'kode' => '2.5.B',
            'kriteria' => 'Kriteria 2',
            'bobot' => 5.0,
            'deskripsi' => 'B. Efektifitas Peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait isi pembelajaran dan rancangan kurikulum outcome- based education, yang mencakup soft dan hard competence (memenuhi KKNI level 6), yang ditetapkan oleh perguruan tinggi serta keterlibatan/masukan pemangku kepentingan (stakeholder) dalam penyusunannya.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Isi pembelajaran dan rancangan kurikulum outcome- based education/OBE, yang mencakup soft dan hard competence (memenuhi KKNI level 6), yang ditetapkan oleh perguruan tinggi, dan; 2. Keterlibatan/masuka n pemangku kepentingan (stakeholder) dalam penyusunannya. Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1 dan memenuhi sebagian aspek 2',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        30 => [
            'no' => 31,
            'kode' => '2.5.C',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'C. Efektifitas peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait fleksibilitas dalam proses pembelajaran dan pemenuhan beban belajar, misalnya: micro- credential, rekognisi pembelajaran lampau (RPL), atau pembelajaran di luar program studi.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 2, 3, 4, dan sebagian aspek 1',
            'aspek' => '1. Fleksibilitas dalam proses pembelajaran (luring, daring, atau hibrida, CBL, PBL, micro-credential, rekognisi pembelajaran lampau (RPL)) yang relevan dengan bidang keilmuan PS; 2. Penciptaan suasana akademik,; 3. Penilaian pembelajaran, dan; 4. Pemenuhan beban belajar',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        31 => [
            'no' => 32,
            'kode' => '2.5.D',
            'kriteria' => 'Kriteria 2',
            'bobot' => 4.0,
            'deskripsi' => 'D. Efektifitas peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait prestasi mahasiswa dan kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi) dan apresiasi kompetensi lulusan oleh masyarakat dan dunia usaha, dunia industri dan dunia kerja (DUDIKA), serta sebaran kerja lulusan (lokal, nasional, internasional)',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Prestasi mahasiswa; 2. Kompetensi lulusan yang dapat dinilai dari pengakuan (rekognisi) dan apresiasi kompetensi lulusan oleh masyarakat dan dunia usaha, dunia industri dan dunia kerja (DUDIKA), dan; 3. Sebaran kerja lulusan (lokal, nasional, internasional). Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1 dan memenuhi sebagian aspek 2',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        32 => [
            'no' => 33,
            'kode' => '3.1.A',
            'kriteria' => 'Kriteria 3',
            'bobot' => 4.0,
            'deskripsi' => '3.1. [PENETAPAN] A. Kebijakan, standar dan indikator terkait sarana dan prasarana penelitian, DTPR, dan pembiayaan penelitian, serta peta jalan penelitian.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4.',
            'aspek' => '3. 1. [PENETAPAN] standar, dan indikator terkait:; 1. Sarana dan prasarana penelitian; 2. Pembiayaan penelitian; 3. Peta jalan penelitian, dan; 4. Pengembangan DTPR di bidang penelitian',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        33 => [
            'no' => 34,
            'kode' => '3.1.B',
            'kriteria' => 'Kriteria 3',
            'bobot' => 4.0,
            'deskripsi' => 'B. Kebijakan, standar dan indikator terkait implementasi peta jalan penelitian, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1 dan 3, dan sebagian aspek 2.',
            'aspek' => '1. Implementasi peta jalan penelitian; 2. Pelibatan mahasiswa berdasarkan visi misi perguruan tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        34 => [
            'no' => 35,
            'kode' => '3.1.C',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => 'C. Kebijakan,standar, dan indikator terkait perolehan hibah penelitian, kerjasama penelitian, publikasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan penelitian.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4 atau aspek 5.',
            'aspek' => '1. Perolehan hibah penelitian; 2. Kerjasama penelitian; 3. Publikasi baik lingkup lokal, nasional, dan internasional; 4. Perolehan HKI, serta; 5. Keberlanjutan penelitian',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        35 => [
            'no' => 36,
            'kode' => '3.2.A',
            'kriteria' => 'Kriteria 3',
            'bobot' => 8.0,
            'deskripsi' => '3.2. [PELAKSANAAN] A. Efektifitas pelaksanaan Kegiatan terkait standar dan indikator tentang sarana dan prasarana penelitian, DTPR,dan pembiayaan penelitian, dan peta jalan penelitian.',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/kegiatan?id_jenis_kegiatan=1 (Tridharma); GET /api/jenis-kegiatan (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. id_jenis_kegiatan=1=Penelitian TERVERIFIKASI via /api/jenis-kegiatan (1=Penelitian,2=PkM). Filter id_jenis_kegiatan berfungsi (Penelitian total 4). Tidak ada sumber_dana/total_dana top-level; gunakan pendanaan[]/jenis_skim. Kesesuaian roadmap perlu mapping manual.',
            'field_api' => 'kegiatan.id; kegiatan.judul_kegiatan; kegiatan.tahun_usulan; kegiatan.tahun_kegiatan; kegiatan.tahun_pelaksanaan; kegiatan.jenis_skim; kegiatan.status_kegiatan; kegiatan.id_jenis_kegiatan; kegiatan.anggota[]; kegiatan.pendanaan[]; kegiatan.luaran[]; kegiatan.evidence[]',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4. .',
            'aspek' => '3. 2. [PELAKSANAAN] kegiatan terkait pelaksanaan standar dan indikator tentang:; 1. Sarana dan prasarana penelitian; 2. Pembiayaan penelitian; 3. Peta jalan penelitian, dan; 4. Pengembangan DTPR di bidang penelitian',
            'verifikasi' => 'TERVERIFIKASI (GET live 2026-11-29; jenis kegiatan terkonfirmasi)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        36 => [
            'no' => 37,
            'kode' => '3.2.B',
            'kriteria' => 'Kriteria 3',
            'bobot' => 6.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan Kegiatan terkait standar dan indikator tentang implementasi peta jalan penelitian, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/kegiatan?id_jenis_kegiatan=1 (Tridharma); GET /api/kegiatan/{id} (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Pelibatan mahasiswa dihitung dari anggota[].id_mahasiswa pada kegiatan jenis 1 (Penelitian, terverifikasi). Detail /api/kegiatan/{id} 200 dengan ID nyata.',
            'field_api' => 'kegiatan.id; kegiatan.id_jenis_kegiatan; kegiatan.anggota[].id_dosen; kegiatan.anggota[].id_mahasiswa; kegiatan.anggota[].jenis_anggota; kegiatan.anggota[].peran',
            'syarat' => 'Memenuhi aspek 1 dan 3, dan sebagian aspek 2.',
            'aspek' => '1. Implementasi peta jalan penelitian; 2. Pelibatan mahasiswa berdasarkan visi misi perguruan tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => 'TERVERIFIKASI (GET live 2026-11-29)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        37 => [
            'no' => 38,
            'kode' => '3.2.C',
            'kriteria' => 'Kriteria 3',
            'bobot' => 18.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan kegiatan terkait standar dan indikator tentang perolehan hibah penelitian, kerjasama penelitian, publikasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan penelitian',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/luaran (Tridharma); GET /api/luaran/{id} (Tridharma); GET /api/v1/dosen/produktivitas (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Luaran TIDAK punya judul/tahun/url generik; gunakan field tautan_* spesifik. Taksonomi 15 jenis luaran terverifikasi (Scopus/SINTA/IEEE/DJKI/ISBN/TKT/Google Scholar/Produk/Prosiding). Tidak ada flag adopsi mitra eksplisit. Normalisasi jenis_luaran ke kategori penilaian tetap diperlukan.',
            'field_api' => 'luaran.id; luaran.id_kegiatan; luaran.id_jenis_luaran; luaran.jenis_luaran.nama_jenis_luaran; luaran.jenis_luaran.indeks; luaran.indeksasi; luaran.nomor_sertifikat_hki; luaran.tautan_buku/jurnal/seminar/hki/produk; luaran.nama_produk; luaran.jenis_produk; luaran.status_pengembangan; luaran.tingkat_kesiapanterapan; luaran.deskripsi_produk; produktivitas.total_dtps; produktivitas.rata_penelitian_dtps; produktivitas.rata_pkm_dtps; produktivitas.rata_luaran_dtps; produktivitas.skor_produktivitas_avg; produktivitas.daftar_dosen',
            'syarat' => '',
            'aspek' => '1. Perolehan hibah penelitian; 2. Kerjasama penelitian; 3. Publikasi baik lingkup lokal, nasional, dan internasional; 4. Perolehan HKI, serta; 5. Keberlanjutan penelitian. Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1, 2, 3, dan sebagian aspek 4 atau aspek 5',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; taksonomi ok, adopsi tidak eksplisit)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        38 => [
            'no' => 39,
            'kode' => '3.3.A',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => '3.3. [EVALUASI] A. Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait sarana dan prasarana penelitian, DTPR, dan pembiayaan penelitian, dan peta jalan penelitian.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '3. 3. [EVALUASI] pelaksanaan evaluasi ketercapaian standar dan indikator terkait:; 1. Sarana dan prasarana penelitian; 2. Pembiayaan penelitian; 3. Peta jalan penelitian, dan; 4. Pengembangan DTPR di bidang penelitian Syarat Unggul (minimal skor 3.00): Memenuhi aspek 1, 2, 3, dan sebagian aspek 4',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        39 => [
            'no' => 40,
            'kode' => '3.3.B',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait implementasi peta jalan penelitian, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1 dan 3, dan sebagian aspek 2.',
            'aspek' => '1. Implementasi peta jalan penelitian; 2. Pelibatan mahasiswa berdasarkan visi misi perguruan tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        40 => [
            'no' => 41,
            'kode' => '3.3.C',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => 'C. Efektivitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait perolehan hibah penelitian, kerjasama penelitian, publikasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan penelitian.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4 atau aspek 5.',
            'aspek' => '1. Perolehan hibah penelitian; 2. Kerjasama penelitian; 3. Publikasi baik lingkup lokal, nasional, dan internasional; 4. Perolehan HKI, serta; 5. Keberlanjutan penelitian',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        41 => [
            'no' => 42,
            'kode' => '3.4.A',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => '3.4. [PENGENDALIAN] A. Efektifitas pelaksanaan Tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait sarana dan prasarana penelitian, DTPR, dan pembiayaan penelitian, dan peta jalan penelitian. .',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4.',
            'aspek' => '3. 4. [PENGENDALIAN] tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait:; 1. Sarana dan prasarana penelitian; 2. Pembiayaan penelitian; 3. Peta jalan penelitian, dan; 4. Pengembangan DTPR di bidang penelitian',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        42 => [
            'no' => 43,
            'kode' => '3.4.B',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan Tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait implementasi peta jalan penelitian, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1 dan 3, dan sebagian aspek 2.',
            'aspek' => '1. Implementasi peta jalan penelitian; 2. Pelibatan mahasiswa berdasarkan visi misi perguruan tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        43 => [
            'no' => 44,
            'kode' => '3.4.C',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait perolehan hibah penelitian, kerjasama penelitian, publikasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan penelitian.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4 atau aspek 5.',
            'aspek' => '1. Perolehan hibah penelitian; 2. Kerjasama penelitian; 3. Publikasi baik lingkup lokal, nasional, dan internasional,; 4. Perolehan HKI, serta; 5. Keberlanjutan penelitian',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        44 => [
            'no' => 45,
            'kode' => '3.5.A',
            'kriteria' => 'Kriteria 3',
            'bobot' => 4.0,
            'deskripsi' => '3.5. [PENINGKATAN] A. Efektifitas Peningkatan/optim ali sasi hasil ketercapaian standar dan indikator terkait sarana dan prasarana penelitian, DTPR, dan pembiayaan penelitian, dan peta jalan penelitian',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4.',
            'aspek' => '3. 5. [PENINGKATAN] peningkatan/optimalisasi hasil ketercapaian standar dan indikator terkait:; 1. Sarana dan prasarana penelitian; 2. Pembiayaan penelitian; 3. Peta jalan penelitian, dan; 4. Pengembangan DTPR di bidang penelitian',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        45 => [
            'no' => 46,
            'kode' => '3.5.B',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => 'B. Efektifitas Peningkatan/optim ali sasi hasil ketercapaian standar dan indikator terkait implementasi peta jalan penelitian, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi dan kebutuhan masyarakat dan DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1 dan 3, dan sebagian aspek 2. .',
            'aspek' => '1. Implementasi peta jalan penelitian; 2. Pelibatan mahasiswa berdasarkan visi misi perguruan tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        46 => [
            'no' => 47,
            'kode' => '3.5.C',
            'kriteria' => 'Kriteria 3',
            'bobot' => 3.0,
            'deskripsi' => 'C. Efektifitas Peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait perolehan hibah penelitian, kerjasama penelitian, publikasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan penelitian.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => 'Memenuhi aspek 1, 2, 3, dan sebagian aspek 4 atau aspek 5.',
            'aspek' => '1. Perolehan hibah penelitian; 2. Kerjasama penelitian; 3. Publikasi baik lingkup lokal, nasional, dan internasional; 4. Perolehan HKI, serta; 5. Keberlanjutan penelitian',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        47 => [
            'no' => 48,
            'kode' => '4.1.A',
            'kriteria' => 'Kriteria 4',
            'bobot' => 3.0,
            'deskripsi' => '4.1. [PENETAPAN] A. Kebijakan, standar dan indikator terkait saranamdan Prasarana PkM, DTPR, dan pembiayaan PkM, dan peta jalan PkM (layanan kepakaran).',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '4. 1. [PENETAPAN] Kebijakan standar dan indikator terkait:; 1. Sarana dan prasarana PkM; 2. DTPR, dan; 3. Pembiayaan PkM, dan; 4. Peta jalan PkM (layanan kepakaran)',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        48 => [
            'no' => 49,
            'kode' => '4.1.B',
            'kriteria' => 'Kriteria 4',
            'bobot' => 2.5,
            'deskripsi' => 'B. Kebijakan, standar dan indikator terkait implementasi peta jalan PkM, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Implementasi peta jalan PkM; 2. Pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi.UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        49 => [
            'no' => 50,
            'kode' => '4.1.C',
            'kriteria' => 'Kriteria 4',
            'bobot' => 2.0,
            'deskripsi' => 'C. Kebijakan, standar, dan indikator terkait perolehan hibah PkM, kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan PkM.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Perolehan hibah PkM; 2. Kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional; 3. Perolehan HKI, serta keberlanjutan PkM',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        50 => [
            'no' => 51,
            'kode' => '4.2.A',
            'kriteria' => 'Kriteria 4',
            'bobot' => 7.0,
            'deskripsi' => '4.2. [PELAKSANAAN] A. Efektifitas pelaksanaan kegiatan terkait standar dan indikator tentang sarana dan prasarana PkM, DTPR, dan Pembiayaan PkM, dan peta jalan PkM (layanan kepakaran).',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/kegiatan?id_jenis_kegiatan=2 (Tridharma); GET /api/jenis-kegiatan (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. id_jenis_kegiatan=2=PkM TERVERIFIKASI via /api/jenis-kegiatan. Filter berfungsi (PkM total 2). Gunakan pendanaan[]/jenis_skim, bukan sumber_dana/total_dana top-level.',
            'field_api' => 'kegiatan.id; kegiatan.judul_kegiatan; kegiatan.tahun_usulan; kegiatan.tahun_kegiatan; kegiatan.tahun_pelaksanaan; kegiatan.jenis_skim; kegiatan.status_kegiatan; kegiatan.id_jenis_kegiatan; kegiatan.anggota[]; kegiatan.pendanaan[]; kegiatan.evidence[]',
            'syarat' => '',
            'aspek' => '4. 2. [PELAKSANAAN] kegiatan terkait standar dan indikator tentang; 1. Sarana dan prasarana PkM; 2. DTPR, dan pembiayaan PkM, dan; 3. Peta jalan PkM (layanan kepakaran)',
            'verifikasi' => 'TERVERIFIKASI (GET live 2026-11-29; jenis kegiatan terkonfirmasi)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        51 => [
            'no' => 52,
            'kode' => '4.2.B',
            'kriteria' => 'Kriteria 4',
            'bobot' => 6.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan kegiatan terkait implementasi peta jalan PkM, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/kegiatan?id_jenis_kegiatan=2 (Tridharma); GET /api/kegiatan/{id} (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Pelibatan mahasiswa dihitung dari anggota[].id_mahasiswa pada kegiatan jenis 2 (PkM, terverifikasi).',
            'field_api' => 'kegiatan.id; kegiatan.id_jenis_kegiatan; kegiatan.anggota[].id_dosen; kegiatan.anggota[].id_mahasiswa; kegiatan.anggota[].jenis_anggota; kegiatan.anggota[].peran',
            'syarat' => '',
            'aspek' => '1. Implementasi peta jalan PkM; 2. Pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => 'TERVERIFIKASI (GET live 2026-11-29)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        52 => [
            'no' => 53,
            'kode' => '4.2.C',
            'kriteria' => 'Kriteria 4',
            'bobot' => 15.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan Kegiatan terkait standar dan indikator tentang perolehan hibah PkM, Kerjasama PkM, Diseminasi baik Lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan PkM.',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/luaran (Tridharma); GET /api/luaran/{id} (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Tidak ada flag adopsi mitra eksplisit. HKI/produk/jurnal PkM dapat dihitung dari jenis_luaran/tautan/nomor_sertifikat_hki; adopsi/dampak mitra perlu bukti manual atau kebijakan field tambahan.',
            'field_api' => 'luaran.id; luaran.id_kegiatan; luaran.id_jenis_luaran; luaran.jenis_luaran.nama_jenis_luaran; luaran.nomor_sertifikat_hki; luaran.tautan_hki/produk/jurnal/seminar/buku; luaran.nama_produk; luaran.jenis_produk; luaran.status_pengembangan; luaran.tingkat_kesiapanterapan; luaran.deskripsi_produk',
            'syarat' => '',
            'aspek' => '1. perolehan hibah PkM; 2. Kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional; 3. Perolehan HKI, serta keberlanjutan PkM',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; adopsi mitra tidak eksplisit)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        53 => [
            'no' => 54,
            'kode' => '4.3.A',
            'kriteria' => 'Kriteria 4',
            'bobot' => 3.0,
            'deskripsi' => '4.3. [EVALUASI] A. Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait sarana dan Prasarana PkM, DTPR, dan pembiayaan PkM, dan peta jalan PkM (layanan kepakaran).',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '4. 3. [EVALUASI] Evaluasi ketercapaian standar dan indikator terkait; 1. Sarana dan prasarana PkM; 2. DTPR, dan; 3. Pembiayaan PkM, dan peta jalan PkM (layanan kepakaran)',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        54 => [
            'no' => 55,
            'kode' => '4.3.B',
            'kriteria' => 'Kriteria 4',
            'bobot' => 3.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan evaluasi ketercapaian standar dan indikator terkait implementasi peta jalan PkM, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Implementasi peta jalan PkM; 2. Pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        55 => [
            'no' => 56,
            'kode' => '4.3.C',
            'kriteria' => 'Kriteria 4',
            'bobot' => 3.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan evaluasi ketercapaian standar dan indikator terkait perolehan hibah PkM, kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan PkM.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Perolehan hibah PkM; 2. Kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional; 3. Perolehan HKI, serta keberlanjutan PkM',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        56 => [
            'no' => 57,
            'kode' => '4.4.A',
            'kriteria' => 'Kriteria 4',
            'bobot' => 3.0,
            'deskripsi' => '4.4. [PENGENDALIAN] A. Efektifitas pelaksanaan Tindak lanjut hasil evaluasi ketercapaian terkait sarana dan Prasarana PkM, DTPR, dan pembiayaan PkM, dan peta jalan PkM (layanan kepakaran).',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '4. 4. [PENGENDALIAN] pelaksanaan Tindak lanjut hasil evaluasi ketercapaian terkait:; 1. Sarana dan prasarana PkM; 2. DTPR, dan; 3. Pembiayaan PkM, dan; 4. Peta jalan PkM (layanan kepakaran)',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        57 => [
            'no' => 58,
            'kode' => '4.4.B',
            'kriteria' => 'Kriteria 4',
            'bobot' => 2.0,
            'deskripsi' => 'B. Kebijakan, standar dan indikator terkait implementasi peta jalan PkM, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Implementasi peta jalan PkM; 2. Pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakat serta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        58 => [
            'no' => 59,
            'kode' => '4.4.C',
            'kriteria' => 'Kriteria 4',
            'bobot' => 2.0,
            'deskripsi' => 'C. Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian terkait perolehan hibah PkM, kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan PkM.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Perolehan hibah PkM; 2. Kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional; 3. Perolehan HKI, serta keberlanjutan PkM',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        59 => [
            'no' => 60,
            'kode' => '4.5.A',
            'kriteria' => 'Kriteria 4',
            'bobot' => 3.0,
            'deskripsi' => '4.5. [PENINGKATAN] A. Efektifitas peningkatan/optimali sasi hasil Ketercapaian standar dan indikator terkait sarana dan Prasarana PkM, DTPR, dan pembiayaan PkM, dan peta jalan PkM (layanan kepakaran).',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '4. 5. [PENINGKATAN] peningkatan/optimalis asi hasil ketercapaian standar dan indikator terkait:; 1. Sarana dan prasarana PkM; 2. DTPR, dan; 3. Pembiayaan PkM, dan peta jalan PkM (layanan kepakaran)',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        60 => [
            'no' => 61,
            'kode' => '4.5.B',
            'kriteria' => 'Kriteria 4',
            'bobot' => 2.0,
            'deskripsi' => 'B. Efektifitas Peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait implementasi peta jalan PkM, pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan kebutuhan masyarakat serta DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Implementasi peta jalan PkM; 2. Pelibatan mahasiswa berdasarkan visi misi Perguruan Tinggi, UPPS, visi misi keilmuan program studi, dan; 3. Kebutuhan masyarakatserta DUDIKA',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        61 => [
            'no' => 62,
            'kode' => '4.5.C',
            'kriteria' => 'Kriteria 4',
            'bobot' => 3.0,
            'deskripsi' => 'C. Efektifitas Peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait perolehan hibah PkM, kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional, perolehan HKI, serta keberlanjutan PkM.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Perolehan hibah PkM; 2. Kerjasama PkM, diseminasi baik lingkup lokal, nasional, dan internasional; 3. Perolehan HKI, serta keberlanjutan PkM',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        62 => [
            'no' => 63,
            'kode' => '5.1.A',
            'kriteria' => 'Kriteria 5',
            'bobot' => 3.0,
            'deskripsi' => '5.1. [PENETAPAN] A. Kebijakan, standar dan indikator terkait sistem tata kelola yang otonom secara transparan, dan akuntabel yang didukung kapasitas sarana dan prasarana yang memadai dan SDM yang profesional',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '5. 1. [PENETAPAN] kebijakan, standar dan indikator terkait:; 1. Sistem tata kelola yang otonom secara transparan; 2. Akuntabel yang didukung kapasitas sarana dan prasarana yang memadai; 3. SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        63 => [
            'no' => 64,
            'kode' => '5.1.B',
            'kriteria' => 'Kriteria 5',
            'bobot' => 2.0,
            'deskripsi' => 'B. Kebijakan, standar dan indikator terkait audit mutu pemenuhan tupoksi tata kelola dan tata pamong, sarana dan prasarana dan SDM yang profesional.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Audit mutu pemenuhan tupoksi tata kelola dan tata pamong; 2. Sarana dan prasarana dan SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        64 => [
            'no' => 65,
            'kode' => '5.2.A',
            'kriteria' => 'Kriteria 5',
            'bobot' => 5.0,
            'deskripsi' => '5.2. [PELAKSANAAN] A. Efektifitas pelaksanaan kegiatan terkait standar dan indikator terkait sistem tata kelola yang otonom secara transparan, dan akuntabel yang didukung kapasitas sarana dan prasarana yang memadai dan SDM yang profesional.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '5. 2. [PELAKSANAAN] pelaksanaan standar dan indikator tentang; 1. Sistem tata kelola yang otonom yang didukung kapasitas sarana dan prasarana yang memadai; 2. SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        65 => [
            'no' => 66,
            'kode' => '5.2.B',
            'kriteria' => 'Kriteria 5',
            'bobot' => 4.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan standar dan indikator terkait audit mutu pemenuhan tupoksi tata kelola dan tata pamong, sarana dan prasarana dan SDM yang profesional.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Audit mutu pemenuhan tupoksi tata kelola dan tata pamong; 2. Sarana dan prasarana dan SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        66 => [
            'no' => 67,
            'kode' => '5.3.A',
            'kriteria' => 'Kriteria 5',
            'bobot' => 6.0,
            'deskripsi' => '5.3. [EVALUASI] A. Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait sistem tata kelola yang otonom secara transparan, dan akuntabel yang didukung kapasitas sarana dan prasarana yang memadai dan SDM yang profesional .',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '5. 3. [EVALUASI] Evaluasi ketercapaian standar dan indikator terkait:; 1. Sistem tata kelola yang otonom secara transparan; 2. Akuntabel yang didukung kapasitas sarana dan prasarana yang memadai; 3. SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        67 => [
            'no' => 68,
            'kode' => '5.3.B',
            'kriteria' => 'Kriteria 5',
            'bobot' => 5.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait audit mutu pemenuhan tupoksi tata kelola dan tata pamong, sarana dan prasarana dan SDM yang profesional.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Audit mutu pemenuhan tupoksi tata kelola dan tata pamong, sarana dan prasarana; 2. SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        68 => [
            'no' => 69,
            'kode' => '5.4.A',
            'kriteria' => 'Kriteria 5',
            'bobot' => 3.0,
            'deskripsi' => '5.4. [PENGENDALIAN] A. Efektifitas pelaksanaan Tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait sistem tata kelola yang otonom secara transparan, dan Akuntabel yang didukung kapasitas sarana dan prasarana yang memadai dan SDM yang profesional',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '5. 4. [PENGENDALIAN] tindak lanjut hasil evaluasi ketercapaian terkait; 1. Otonom secara transparan; 2. Akuntabel yang didukung kapasitas sarana dan prasarana yang memadai; 3. SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        69 => [
            'no' => 70,
            'kode' => '5.4.B',
            'kriteria' => 'Kriteria 5',
            'bobot' => 2.0,
            'deskripsi' => 'B. Efektifitas pelaksanaan Tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait audit mutu pemenuhan tupoksi tata kelola dan tata pamong, sarana dan prasarana dan SDM yang profesional.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Audit mutu pemenuhan tupoksi tata kelola dan tata pamong; 2. Sarana dan prasarana dan SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        70 => [
            'no' => 71,
            'kode' => '5.5.A',
            'kriteria' => 'Kriteria 5',
            'bobot' => 5.0,
            'deskripsi' => '5.5. [PENINGKATAN] A. Efektifitas Peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait sistem tata kelola yang otonom secara transparan, dan akuntabel yang didukung kapasitas sarana dan prasarana yang memadai dan SDM yang profesional.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '5. 5. [PENINGKATAN] Peningkatan/optimalis asi hasil ketercapaian standar dan indikator terkait; 1. SIstem tata kelola yang otonom secara transparan; 2. Akuntabel yang didukung kapasitas sarana dan prasarana yang memadai; 3. SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        71 => [
            'no' => 72,
            'kode' => '5.5.B',
            'kriteria' => 'Kriteria 5',
            'bobot' => 5.0,
            'deskripsi' => 'B. Efektifitas Peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait audit mutu pemenuhan tupoksi tata kelola dan tata pamong, sarana dan prasarana dan SDM yang profesional.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '1. Pemenuhan tupoksi tata kelola dan tata pamong; 2. Sarana dan prasarana dan SDM yang profesional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        72 => [
            'no' => 73,
            'kode' => '6.1',
            'kriteria' => 'Kriteria 6',
            'bobot' => 5.0,
            'deskripsi' => '6.1. [PENETAPAN] Kebijakan, standar dan indikator terkait tridarma perguruan tinggi yang Mencakup VMTS, rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan DUDIKA di tingkat lokal, nasional, dan internasional',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '6. 1. [PENETAPAN] Ketersediaan kebijakan, standar dan indikator terkait:; 1. Tridarma perguruan tinggi yang mencakup VMTS; 2. Rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/ apresiasi oleh masyarakat dan; 3. DUDIKA di tingkat lokal, nasional, dan internasional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        73 => [
            'no' => 74,
            'kode' => '6.2',
            'kriteria' => 'Kriteria 6',
            'bobot' => 8.0,
            'deskripsi' => '6.2. [PELAKSANAAN] Efektifitas Pelaksanaan standar dan indikator terkait tridarma perguruan tinggi yang Mencakup VMTS, rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan DUDIKA di tingkat lokal, nasional, dan internasional',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/kerja-sama (Tridharma); GET /api/aktivitas-kerja-sama (Tridharma); GET /api/v1/kerjasama/aktif (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: /api/kerja-sama 200 (total=0 live), /api/aktivitas-kerja-sama 200 tapi total 0 sehingga shape field aktivitas tidak bisa diverifikasi. /api/v1/kerjasama/aktif 200. Kesesuaian ciri khas keilmuan PS dinilai kualitatif; status aktif/bidang dapat difilter otomatis bila data ada.',
            'field_api' => 'kerja_sama.id; kerja_sama.judul_kerja_sama; kerja_sama.mitra.nama_mitra; kerja_sama.jenis_kerja_sama.nama_jenis_kerjasama; kerja_sama.tingkat; kerja_sama.status; kerja_sama.tanggal_mulai; kerja_sama.tanggal_selesai; kerja_sama.bentuk_kegiatan; kerja_sama.bukti_dokumen; aktivitas_kerja_sama.* (shape belum verifikasi, total 0); kerjasama_aktif.total_aktif; kerjasama_aktif.kerjasama[]',
            'syarat' => '',
            'aspek' => '6. 2. [PELAKSANAAN] Efektifitas pelaksanaan kegiatan terkait; 1. Standar dan indikator tentang tridarma perguruan tinggi yang mencakup VMTS; 2. Rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan; 3. DUDIKA di tingkat lokal, nasional, dan internasional',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; data aktivitas kosong)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        74 => [
            'no' => 75,
            'kode' => '6.3',
            'kriteria' => 'Kriteria 6',
            'bobot' => 13.0,
            'deskripsi' => '6.3. [EVALUASI] Efektifitas pelaksanaan Evaluasi ketercapaian standar dan indikator terkait tridarma perguruan tinggi yang Mencakup VMTS, rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan DUDIKA di tingkat lokal, nasional, dan internasional',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '6. 3. [EVALUASI] Efektifitas pelaksanaan evaluasi ketercapaian standar dan indikator terkait:; 1. Tridarma perguruan tinggi yang mencakup VMTS; 2. Rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan; 3. DUDIKA di tingkat lokal, nasional, dan internasional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        75 => [
            'no' => 76,
            'kode' => '6.4',
            'kriteria' => 'Kriteria 6',
            'bobot' => 6.0,
            'deskripsi' => '6.4. [PENGENDALIAN] Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian standar dan indikator terkait tridarma perguruan tinggi yang Mencakup VMTS, rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan DUDIKA di tingkat lokal, nasional, dan internasional',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '6. 4. [PENGENDALIAN] Efektifitas pelaksanaan tindak lanjut hasil evaluasi ketercapaian terkait; 1. Tridarma perguruan tinggi yang mencakup VMTS; 2. Rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan; 3. DUDIKA di tingkat lokal, nasional, dan internasional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        76 => [
            'no' => 77,
            'kode' => '6.5',
            'kriteria' => 'Kriteria 6',
            'bobot' => 10.0,
            'deskripsi' => '6.5. [PENINGKATAN] Efektifitas Peningkatan/optimali sasi hasil ketercapaian standar dan indikator terkait tridarma perguruan tinggi mencakup VMTS, rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan DUDIKA.',
            'status_api' => 'TIDAK BISA',
            'endpoint' => '-',
            'sumber' => '-',
            'keterangan' => '-',
            'field_api' => '',
            'syarat' => '',
            'aspek' => '6. 5. [PENINGKATAN] Efektifitas peningkatan/optimalisasi hasil ketercapaian standar dan indikator terkait:; 1. Tridarma perguruan tinggi mencakup VMTS; 2. Rencana pengembangan strategis UPPS dan/atau PS yang dapat menggambarkan ciri khas keilmuan PS, serta pengakuan/apresiasi oleh masyarakat dan; 3. DUDIKA di tingkat lokal, nasional, dan internasional',
            'verifikasi' => '-',
            'kategori' => 'MANUAL / UPLOAD BUKTI',
        ],
        77 => [
            'no' => 78,
            'kode' => 'Suplemen 1',
            'kriteria' => 'Suplemen',
            'bobot' => 4.0,
            'deskripsi' => 'Mata Kuliah Inti Komputasi (Computing Core): Algoritma, OS, Basis Data, Arsitektur',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/mata-kuliah (Akademik)',
            'sumber' => 'Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. mata_kuliah pakai kode_mata_kuliah; tidak ada kategori/kelompok/jenis_mk. ASUMSI: klasifikasi MK inti komputasi masih regex nama MK (ProdiApiService); rapuh. Perlu field kategori resmi/mapping table.',
            'field_api' => 'mata_kuliah.id; mata_kuliah.kode_mata_kuliah; mata_kuliah.nama_mata_kuliah; mata_kuliah.sks_teori; mata_kuliah.sks_praktik',
            'syarat' => '',
            'aspek' => '1. Ketersediaan mata kuliah inti komputasi (algoritma, pemrograman, basis data, sistem operasi, arsitektur/struktur data).',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; tanpa kategori MK)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        78 => [
            'no' => 79,
            'kode' => 'Suplemen 2',
            'kriteria' => 'Suplemen',
            'bobot' => 3.0,
            'deskripsi' => 'Mata Kuliah Domain Spesifik TRK: Embedded Systems, IoT, Network Security, Sensor',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/mata-kuliah (Akademik)',
            'sumber' => 'Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Tidak ada kategori/kelompok domain. ASUMSI: klasifikasi domain TRK (embedded/IoT/jaringan/sensor) masih regex nama MK; rapuh. Perlu field kategori resmi/mapping table.',
            'field_api' => 'mata_kuliah.id; mata_kuliah.kode_mata_kuliah; mata_kuliah.nama_mata_kuliah; mata_kuliah.sks_teori; mata_kuliah.sks_praktik',
            'syarat' => '',
            'aspek' => '1. Ketersediaan mata kuliah domain spesifik TRK (embedded systems, IoT, network security, sensor/robotik/cloud).',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; tanpa kategori MK)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        79 => [
            'no' => 80,
            'kode' => 'Suplemen 3',
            'kriteria' => 'Suplemen',
            'bobot' => 3.0,
            'deskripsi' => 'Matematika & Analisis Kuantitatif: Diskrit, Kalkulus, Probabilitas & Statistik',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/mata-kuliah (Akademik)',
            'sumber' => 'Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Tidak ada kategori/kelompok. ASUMSI: klasifikasi matematika/analisis kuantitatif masih regex nama MK; rapuh. Perlu field kategori resmi/mapping table.',
            'field_api' => 'mata_kuliah.id; mata_kuliah.kode_mata_kuliah; mata_kuliah.nama_mata_kuliah; mata_kuliah.sks_teori; mata_kuliah.sks_praktik',
            'syarat' => '',
            'aspek' => '1. Ketersediaan mata kuliah matematika/metode atau analisis kuantitatif (diskrit, kalkulus, aljabar, statistik, probabilitas).',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; tanpa kategori MK)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        80 => [
            'no' => 81,
            'kode' => 'Suplemen 4',
            'kriteria' => 'Suplemen',
            'bobot' => 5.0,
            'deskripsi' => 'Proyek Utama (Capstone Project): Proyek integratif multi-semester / tugas akhir',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/mata-kuliah (Akademik)',
            'sumber' => 'Akademik (K1)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Tidak ada jenis_mk/capstone_flag. ASUMSI: deteksi capstone/TA/proyek utama masih regex nama MK; rapuh. Idealnya ada flag jenis mata kuliah.',
            'field_api' => 'mata_kuliah.id; mata_kuliah.kode_mata_kuliah; mata_kuliah.nama_mata_kuliah; mata_kuliah.sks_teori; mata_kuliah.sks_praktik',
            'syarat' => '',
            'aspek' => '1. Ketersediaan proyek utama/capstone project/tugas akhir/proyek terapan yang relevan.',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; tanpa capstone flag)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
        81 => [
            'no' => 82,
            'kode' => 'Suplemen 5',
            'kriteria' => 'Suplemen',
            'bobot' => 5.0,
            'deskripsi' => 'Pengembangan Produk Infokom yang Diterapkan di Industri/Masyarakat',
            'status_api' => 'BISA',
            'endpoint' => 'GET /api/luaran (Tridharma); GET /api/luaran/{id} (Tridharma)',
            'sumber' => 'Tridharma (K2)',
            'keterangan' => 'Recheck GET-only 2026-11-29: endpoint 200. Tidak ada flag adopsi/pemanfaatan industri/masyarakat eksplisit. HKI/produk dapat diidentifikasi, tetapi "digunakan di masyarakat/industri" perlu bukti adopsi manual atau field tambahan.',
            'field_api' => 'luaran.id; luaran.id_kegiatan; luaran.id_jenis_luaran; luaran.jenis_luaran.nama_jenis_luaran; luaran.nomor_sertifikat_hki; luaran.tautan_hki/produk; luaran.nama_produk; luaran.jenis_produk; luaran.status_pengembangan; luaran.tingkat_kesiapanterapan; luaran.deskripsi_produk',
            'syarat' => '',
            'aspek' => '1. Ketersediaan luaran/produk infokom yang digunakan/diadopsi di masyarakat atau industri.',
            'verifikasi' => 'TERVERIFIKASI parsial (GET live 2026-11-29; adopsi tidak eksplisit)',
            'kategori' => 'SKOR OTOMATIS (simulasi backend)',
        ],
    ];

    public function run(): void
    {
        $this->assertMatrix(self::ROWS);

        $lembaga = LembagaAkreditasi::firstOrCreate(
            ['nama_lembaga' => 'LAM-INFOKOM'],
            ['keterangan' => 'Lembaga Akreditasi Mandiri Informatika dan Komputer'],
        );

        $versi = VersiInstrumen::firstOrCreate(
            ['nomor_versi' => '2.1', 'id_lembaga' => $lembaga->id],
            [
                'tanggal_berlaku' => '2026-01-25',
                'keterangan' => 'Instrumen Akreditasi Program Studi Sarjana LAM-INFOKOM 2.1',
            ],
        );

        $jenjang = Jenjang::firstOrCreate(['nama_jenjang' => 'Sarjana']);
        $jenisUnggul = JenisInstrumen::firstOrCreate(
            ['nama_jenis' => 'Instrumen APS untuk Status Terakreditasi Unggul'],
        );

        $versi->jenjangs()->syncWithoutDetaching([
            $jenjang->id => ['status_aktif' => true],
        ]);

        $instrumen = Instrumen::firstOrCreate([
            'id_versi_instrumen' => $versi->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenisUnggul->id,
        ]);

        $kriteriaNama = [];
        foreach (self::ROWS as $row) {
            $kodeKriteria = $this->kriteriaCode($row['kode']);
            $kriteriaNama[$kodeKriteria] ??= $row['kriteria'];
        }

        $kriteriaModels = [];
        foreach ($kriteriaNama as $kodeKriteria => $nama) {
            // Kunci array numerik menjadi int di PHP; kolom kode_kriteria adalah
            // string, jadi cast agar MySQL tidak membandingkan varchar dengan int.
            $kodeKriteria = (string) $kodeKriteria;
            $namaResmi = self::NAMA_KRITERIA_RESMI[$kodeKriteria] ?? null;

            if ($namaResmi !== null) {
                // Nama resmi kriteria 1-6 harus terkoreksi untuk baris lama,
                // tanpa mengubah kode, relasi, atau data lain.
                $kriteriaModels[$kodeKriteria] = Kriteria::updateOrCreate(
                    [
                        'id_instrumen' => $instrumen->id,
                        'kode_kriteria' => $kodeKriteria,
                    ],
                    ['nama_kriteria' => $namaResmi],
                );

                continue;
            }

            $kriteriaModels[$kodeKriteria] = Kriteria::firstOrCreate(
                [
                    'id_instrumen' => $instrumen->id,
                    'kode_kriteria' => $kodeKriteria,
                ],
                ['nama_kriteria' => $nama],
            );
        }

        foreach (self::ROWS as $row) {
            $kodeKriteria = $this->kriteriaCode($row['kode']);
            $subkriteria = Subkriteria::firstOrCreate(
                [
                    'id_kriteria' => $kriteriaModels[$kodeKriteria]->id,
                    'kode_subkriteria' => $this->subkriteriaCode($row['kode']),
                ],
                ['nama_subkriteria' => 'Butir '.$row['kode']],
            );

            $kategori = $this->normalizeKategori($row['kategori']);
            $syaratUnggul = $this->extractSyaratUnggul($row);
            $indikator = Indikator::firstOrCreate(
                [
                    'id_subkriteria' => $subkriteria->id,
                    'kode_indikator' => $row['kode'],
                ],
                [
                    'deskripsi_indikator' => $row['deskripsi'],
                    'bobot' => $row['bobot'],
                    'kode_butir' => $row['kode'],
                    'urutan_butir' => $row['no'],
                    'elemen_penilaian' => $row['deskripsi'],
                    'syarat_unggul' => $syaratUnggul,
                    'deskripsi_4' => $syaratUnggul,
                    'deskripsi_3' => 'Sebagian aspek terpenuhi dengan bukti memadai.',
                    'deskripsi_2' => 'Aspek terpenuhi terbatas atau bukti belum lengkap.',
                    'deskripsi_1' => 'Belum memenuhi aspek yang disyaratkan.',
                    'kategori_automasi' => $kategori,
                    'sumber_data' => $this->splitList($row['sumber']),
                    'endpoint' => $this->splitList($row['endpoint']),
                    'transformasi' => [
                        'status_api' => $row['status_api'],
                        'field_api' => $this->splitList($row['field_api']),
                        'keterangan' => $row['keterangan'] !== '' ? $row['keterangan'] : null,
                        'status_verifikasi' => $row['verifikasi'] !== '' ? $row['verifikasi'] : null,
                    ],
                    'mode_skoring' => $kategori === 'skor_otomatis' ? 'auto' : 'manual',
                ],
            );

            // Lengkapi metadata instrumen lama tanpa menimpa data penilaian pengguna.
            if ($syaratUnggul !== null && trim((string) $indikator->syarat_unggul) === '') {
                $indikator->update([
                    'syarat_unggul' => $syaratUnggul,
                    'deskripsi_4' => $syaratUnggul,
                ]);
            }

            foreach ($this->parseAspek($row, $syaratUnggul) as $aspek) {
                $attributes = $aspek;
                unset($attributes['nomor']);

                IndikatorAspek::firstOrCreate(
                    [
                        'id_indikator' => $indikator->id,
                        'nomor_aspek' => $aspek['nomor'],
                    ],
                    $attributes,
                );
            }

            foreach ([4, 3, 2, 1] as $skor) {
                Rubrik::firstOrCreate(
                    [
                        'id_indikator' => $indikator->id,
                        'skor' => $skor,
                    ],
                    ['deskripsi_rubrik' => $this->rubrikDeskripsi($skor, $syaratUnggul)],
                );
            }

            // Resolver narasi mencari kategori semantik per butir (dosen, pkm,
            // publikasi, suplemen, ...), bukan kategori automasi generik.
            $kategoriNarasi = app(NarrationIndikatorService::class)
                ->kategoriDataFor($indikator, $kategori);

            TemplateNarasiIndikator::firstOrCreate(
                [
                    'id_indikator' => $indikator->id,
                    'kategori_data' => $kategoriNarasi,
                ],
                [
                    'nama_template' => 'Template butir '.$row['kode'],
                    'template_tersedia' => $this->templateTersedia($row),
                    'template_tidak_tersedia' => 'Data butir '.$row['kode'].' belum tersedia dari API; gunakan bukti manual dan isi narasi PIC.',
                    'template_kalimat_otomatis' => $this->templateKalimatOtomatis($row),
                    'field_mapping' => $this->splitList($row['field_api']),
                    'aspek_mapping' => $this->parseAspek($row, $syaratUnggul),
                    'sumber_data' => $this->splitList($row['sumber']),
                    'endpoint' => $this->splitList($row['endpoint']),
                    'prioritas' => $row['no'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, array<string, mixed>>
     */
    private function parseAspek(array $row, ?string $syaratUnggul): array
    {
        $raw = trim((string) ($row['aspek'] ?? ''));
        $segments = $raw !== '' ? (preg_split('/\s*;\s*/u', $raw) ?: []) : [];
        $aspek = [];
        $seen = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);
            if ($segment === '' || stripos($segment, 'Syarat Unggul') === 0) {
                continue;
            }

            if (! preg_match('/^\s*(\d+)[\.\)]\s*(.+)$/u', $segment, $matches)) {
                continue;
            }

            $nomor = (int) $matches[1];
            $teks = trim($matches[2]);
            if (isset($seen[$nomor]) || preg_match('/^\d+\s*\[[A-Z\s]+\]/u', $teks)) {
                continue;
            }

            $seen[$nomor] = true;
            $aspek[] = [
                'nomor' => $nomor,
                'teks_aspek' => $teks,
                'mode_pemenuhan' => 'wajib',
                'bobot_aspek' => 1.00,
                'field_api' => $this->firstField($row),
            ];
        }

        if ($aspek === []) {
            $aspek[] = [
                'nomor' => 1,
                'teks_aspek' => $raw !== '' ? $raw : (string) $row['deskripsi'],
                'mode_pemenuhan' => 'wajib',
                'bobot_aspek' => 1.00,
                'field_api' => $this->firstField($row),
            ];
        }

        $partial = [];
        if (preg_match_all('/sebagian\s+aspek\s+(\d+)/iu', (string) $syaratUnggul, $matches)) {
            $partial = array_map('intval', $matches[1]);
        } elseif (stripos((string) $syaratUnggul, 'sebagian aspek') !== false) {
            $partial[] = (int) end($aspek)['nomor'];
        }

        foreach ($aspek as &$item) {
            if (in_array($item['nomor'], $partial, true)) {
                $item['mode_pemenuhan'] = 'sebagian';
            }
        }
        unset($item);

        return $aspek;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function firstField(array $row): ?string
    {
        $fields = $this->splitList((string) ($row['field_api'] ?? ''));

        return $fields[0] ?? null;
    }

    /**
     * @return array<int, string>
     */
    private function splitList(string $value): array
    {
        if (trim($value) === '' || trim($value) === '-') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(';', $value)), static fn (string $item): bool => $item !== '' && $item !== '-'));
    }

    /**
     * Ambil syarat unggul dari kolom khusus atau descriptor aspek lama.
     *
     * @param  array<string, mixed>  $row
     */
    private function extractSyaratUnggul(array $row): ?string
    {
        $syarat = trim((string) ($row['syarat'] ?? ''));
        if ($syarat !== '') {
            return $syarat;
        }

        $aspek = trim((string) ($row['aspek'] ?? ''));
        if (preg_match('/Syarat\s+Unggul(?:\s*\([^)]*\))?\s*:\s*(.+)$/iu', $aspek, $matches) !== 1) {
            return null;
        }

        $derived = trim(preg_replace('/\s+/u', ' ', $matches[1]) ?? $matches[1]);

        return $derived !== '' ? $derived : null;
    }

    private function normalizeKategori(string $kategori): string
    {
        $kategori = strtoupper(trim($kategori));
        if (str_contains($kategori, 'SKOR OTOMATIS')) {
            return 'skor_otomatis';
        }
        if (str_contains($kategori, 'DATA/BAKTI OTOMATIS')) {
            return 'data_otomatis_skor_manual';
        }

        return 'manual';
    }

    private function kriteriaCode(string $kode): string
    {
        if ($kode === 'A' || $kode === 'B') {
            return $kode;
        }
        if (preg_match('/^(\d+)\./', $kode, $matches)) {
            return $matches[1];
        }
        if (str_starts_with($kode, 'Suplemen')) {
            return 'Suplemen';
        }

        return 'Lainnya';
    }

    private function subkriteriaCode(string $kode): string
    {
        if ($kode === 'A' || $kode === 'B') {
            return $kode;
        }
        if (preg_match('/^(\d+\.\d+)/', $kode, $matches)) {
            return $matches[1];
        }
        if (str_starts_with($kode, 'Suplemen')) {
            return 'Suplemen';
        }

        return $kode;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function templateKalimatOtomatis(array $row): string
    {
        if ($row['kode'] === '2.2.A') {
            return 'Terpenuhi. Jumlah Dosen {jumlah_dosen_homebase} dan Jumlah Mahasiswa {jumlah_mahasiswa}, rasionya 1:{rasio_format}.';
        }

        $fields = $this->splitList((string) $row['field_api']);
        if ($fields !== []) {
            $placeholders = array_map(static fn (string $field): string => '{'.$field.'}', array_slice($fields, 0, 3));

            return 'Terpenuhi. Data butir '.$row['kode'].': '.implode(', ', $placeholders).'.';
        }

        return 'Terpenuhi. Aspek butir '.$row['kode'].' terpenuhi: {daftar_aspek}. Syarat Unggul: {syarat_unggul}.';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function templateTersedia(array $row): string
    {
        return 'Aspek butir '.$row['kode'].': {daftar_aspek}. Syarat Unggul: {syarat_unggul}.';
    }

    private function rubrikDeskripsi(int $skor, ?string $syaratUnggul): string
    {
        $syarat = $syaratUnggul ?? 'aspek yang ditetapkan pada butir ini';

        return match ($skor) {
            4 => 'Syarat Unggul terpenuhi: '.$syarat,
            3 => 'Sebagian besar aspek terpenuhi dengan bukti memadai: '.$syarat,
            2 => 'Sebagian aspek terpenuhi atau bukti belum lengkap: '.$syarat,
            1 => 'Belum memenuhi aspek yang disyaratkan: '.$syarat,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function assertMatrix(array $rows): void
    {
        if (count($rows) !== 82) {
            throw new RuntimeException('Matriks Sarjana harus berisi 82 butir, ditemukan '.count($rows).'.');
        }

        $total = 0.0;
        $groups = [
            'skor_otomatis' => ['count' => 0, 'bobot' => 0.0],
            'data_otomatis_skor_manual' => ['count' => 0, 'bobot' => 0.0],
            'manual' => ['count' => 0, 'bobot' => 0.0],
        ];
        $weights = [];

        foreach ($rows as $row) {
            $bobot = (float) $row['bobot'];
            $total += $bobot;
            $kategori = $this->normalizeKategori((string) $row['kategori']);
            $groups[$kategori]['count']++;
            $groups[$kategori]['bobot'] += $bobot;
            $weights[$row['kode']] = $bobot;
        }

        if (abs($total - 400.0) > 0.001) {
            throw new RuntimeException('Total bobot matriks Sarjana harus 400, ditemukan '.$total.'.');
        }

        $expected = [
            'skor_otomatis' => [13, 97.0],
            'data_otomatis_skor_manual' => [4, 22.0],
            'manual' => [65, 281.0],
        ];

        foreach ($expected as $kategori => [$count, $bobot]) {
            if ($groups[$kategori]['count'] !== $count || abs($groups[$kategori]['bobot'] - $bobot) > 0.001) {
                throw new RuntimeException('Rekap kategori '.$kategori.' tidak sesuai: '.$groups[$kategori]['count'].'/'.$groups[$kategori]['bobot'].'.');
            }
        }

        foreach (['3.1.C' => 3.0, '4.5.C' => 3.0] as $kode => $bobot) {
            if (abs(($weights[$kode] ?? -1) - $bobot) > 0.001) {
                throw new RuntimeException('Bobot '.$kode.' harus '.$bobot.'.');
            }
        }
    }
}
