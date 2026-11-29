<?php

namespace Database\Seeders;

use App\Models\Instrumen;
use App\Models\Subkriteria;
use App\Models\TemplateNarasiSubkriteria;
use Illuminate\Database\Seeder;

class NarasiTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'dosen' => [
                'nama_template' => 'SDM dosen',
                'template_tersedia' => 'Program Studi {nama_program_studi} memiliki {jumlah_dosen_homebase} dosen homebase, termasuk {jumlah_doktor} dosen berkualifikasi doktor dan {dosen_tersertifikasi} dosen tersertifikasi. Data mahasiswa aktif berjumlah {jumlah_mahasiswa} dengan rasio mahasiswa per dosen {rasio_mahasiswa_per_dosen}.',
                'template_tidak_tersedia' => 'Data SDM dosen Program Studi {nama_program_studi} belum tersedia dari sumber yang dapat diverifikasi.',
                'sumber_data' => ['tridharma:/api/dosen'],
                'field_mapping' => ['jumlah_dosen_homebase', 'jumlah_doktor', 'dosen_tersertifikasi', 'jumlah_mahasiswa', 'rasio_mahasiswa_per_dosen'],
            ],
            'mahasiswa' => [
                'nama_template' => 'Mahasiswa aktif',
                'template_tersedia' => 'Program Studi {nama_program_studi} memiliki {jumlah_mahasiswa} mahasiswa aktif pada periode evaluasi.',
                'template_tidak_tersedia' => 'Data mahasiswa aktif Program Studi {nama_program_studi} belum tersedia dari API Akademik.',
                'sumber_data' => ['akademik:/api/mahasiswa'],
                'field_mapping' => ['jumlah_mahasiswa'],
            ],
            'tracer' => [
                'nama_template' => 'Lulusan dan tracer study',
                'template_tersedia' => 'Data tracer study Program Studi {nama_program_studi} mencakup {lulusan_total} lulusan, waktu tunggu {lulusan_waktu_tunggu} bulan, dan kesesuaian bidang kerja {lulusan_kesesuaian}.',
                'template_tidak_tersedia' => 'Data lulusan dan tracer study Program Studi {nama_program_studi} belum tersedia dari API Akademik.',
                'sumber_data' => ['akademik:/api/lulusan', 'akademik:/api/tracer-study'],
                'field_mapping' => ['lulusan_total', 'lulusan_waktu_tunggu', 'lulusan_kesesuaian'],
            ],
            'penelitian' => [
                'nama_template' => 'Penelitian',
                'template_tersedia' => 'Pada periode evaluasi, Program Studi {nama_program_studi} melaksanakan {penelitian_total_kegiatan} kegiatan penelitian, dengan keterlibatan mahasiswa pada {penelitian_melibatkan_mahasiswa} kegiatan.',
                'template_tidak_tersedia' => 'Data penelitian Program Studi {nama_program_studi} belum tersedia dari API Tridharma.',
                'sumber_data' => ['tridharma:/api/kegiatan?id_jenis_kegiatan=1'],
                'field_mapping' => ['penelitian_total_kegiatan', 'penelitian_melibatkan_mahasiswa'],
            ],
            'pkm' => [
                'nama_template' => 'Pengabdian kepada Masyarakat',
                'template_tersedia' => 'Pada periode evaluasi, Program Studi {nama_program_studi} melaksanakan {pkm_total_kegiatan} kegiatan pengabdian, dengan keterlibatan mahasiswa pada {pkm_melibatkan_mahasiswa} kegiatan.',
                'template_tidak_tersedia' => 'Data pengabdian kepada masyarakat Program Studi {nama_program_studi} belum tersedia dari API Tridharma.',
                'sumber_data' => ['tridharma:/api/kegiatan?id_jenis_kegiatan=2'],
                'field_mapping' => ['pkm_total_kegiatan', 'pkm_melibatkan_mahasiswa'],
            ],
            'hibah' => [
                'nama_template' => 'Hibah penelitian dan pengabdian',
                'template_tersedia' => 'Data pendanaan yang tercatat mencakup {penelitian_hibah_nasional} hibah penelitian nasional, {penelitian_hibah_internal} hibah penelitian internal, dan {pkm_hibah_nasional} hibah pengabdian nasional.',
                'template_tidak_tersedia' => 'Data hibah penelitian dan pengabdian belum tersedia atau belum dapat diverifikasi pada API Tridharma.',
                'sumber_data' => ['tridharma:/api/kegiatan', 'tridharma:/api/luaran'],
                'field_mapping' => ['penelitian_hibah_nasional', 'penelitian_hibah_internal', 'pkm_hibah_nasional'],
            ],
            'publikasi' => [
                'nama_template' => 'Publikasi',
                'template_tersedia' => 'Luaran publikasi Program Studi {nama_program_studi} yang tercatat meliputi {publikasi_internasional} publikasi internasional, {publikasi_nasional} publikasi nasional, dan {publikasi_prosiding} prosiding.',
                'template_tidak_tersedia' => 'Data publikasi Program Studi {nama_program_studi} belum tersedia dari API Tridharma.',
                'sumber_data' => ['tridharma:/api/luaran'],
                'field_mapping' => ['publikasi_internasional', 'publikasi_nasional', 'publikasi_prosiding'],
            ],
            'hki' => [
                'nama_template' => 'Kekayaan intelektual',
                'template_tersedia' => 'Data kekayaan intelektual yang tercatat meliputi {hki_paten} paten dan {hki_hak_cipta} hak cipta.',
                'template_tidak_tersedia' => 'Data kekayaan intelektual Program Studi {nama_program_studi} belum tersedia dari API Tridharma.',
                'sumber_data' => ['tridharma:/api/luaran'],
                'field_mapping' => ['hki_paten', 'hki_hak_cipta'],
            ],
            'prestasi' => [
                'nama_template' => 'Prestasi mahasiswa',
                'template_tersedia' => 'Data prestasi mahasiswa Program Studi {nama_program_studi} mencatat {prestasi_total} capaian pada periode evaluasi.',
                'template_tidak_tersedia' => 'Data prestasi mahasiswa Program Studi {nama_program_studi} belum tersedia dari sumber yang dapat diverifikasi.',
                'sumber_data' => ['akademik:/api/prestasi'],
                'field_mapping' => ['prestasi_total'],
            ],
            'kerjasama' => [
                'nama_template' => 'Kerja sama',
                'template_tersedia' => 'Program Studi {nama_program_studi} memiliki {kerjasama_aktif} kerja sama aktif yang tercatat pada periode evaluasi.',
                'template_tidak_tersedia' => 'Data kerja sama aktif Program Studi {nama_program_studi} belum tersedia dari API Tridharma.',
                'sumber_data' => ['tridharma:/api/kerja-sama'],
                'field_mapping' => ['kerjasama_aktif'],
            ],
            'umum' => [
                'nama_template' => 'Data dukung umum',
                'template_tersedia' => 'Data dukung untuk subkriteria {nama_subkriteria} pada Program Studi {nama_program_studi} tersedia untuk ditinjau bersama bukti pendukung.',
                'template_tidak_tersedia' => 'Data dukung untuk subkriteria {nama_subkriteria} pada Program Studi {nama_program_studi} belum tersedia dari sumber yang dapat diverifikasi.',
                'sumber_data' => [],
                'field_mapping' => [],
            ],
        ];

        foreach ($templates as $kategori => $template) {
            TemplateNarasiSubkriteria::updateOrCreate(
                ['id_subkriteria' => null, 'kategori_data' => $kategori],
                $template + [
                    'kategori_data' => $kategori,
                    'prioritas' => 100,
                    'is_active' => true,
                ]
            );
        }

        $demoInstrument = Instrumen::query()
            ->whereHas('versiInstrumen', fn ($query) => $query->where('nomor_versi', '2.1'))
            ->whereHas('jenjang', fn ($query) => $query->where('nama_jenjang', 'Sarjana Terapan'))
            ->whereHas('jenisInstrumen', fn ($query) => $query->where('nama_jenis', 'Instrumen APS untuk Status Terakreditasi Unggul'))
            ->first();

        if (! $demoInstrument) {
            return;
        }

        $subkriterias = Subkriteria::query()
            ->whereHas('kriteria', fn ($query) => $query->where('id_instrumen', $demoInstrument->id))
            ->get();

        foreach ($subkriterias as $subkriteria) {
            $kategori = TemplateNarasiSubkriteria::categoryFor($subkriteria);
            $template = $templates[$kategori];

            TemplateNarasiSubkriteria::updateOrCreate(
                [
                    'id_subkriteria' => $subkriteria->id,
                    'kategori_data' => $kategori,
                ],
                $template + [
                    'kategori_data' => $kategori,
                    'prioritas' => 10,
                    'is_active' => true,
                ]
            );
        }
    }
}
