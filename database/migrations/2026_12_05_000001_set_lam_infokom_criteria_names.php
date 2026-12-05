<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama resmi kriteria LAM-INFOKOM 2.1 untuk kode 1-6.
     *
     * Migrasi ini hanya memperbarui kolom nama_kriteria pada kriteria milik
     * instrumen LAM-INFOKOM 2.1. Kode kriteria, relasi, dan data lain tidak
     * diubah. Tidak ada baris yang dihapus; down() sengaja no-op.
     *
     * @var array<string, string>
     */
    private array $namaResmi = [
        '1' => 'Budaya Mutu',
        '2' => 'Relevansi Pendidikan',
        '3' => 'Relevansi Penelitian',
        '4' => 'Relevansi PkM',
        '5' => 'Akuntabilitas',
        '6' => 'Diferensiasi Misi',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('kriteria')
            || ! Schema::hasTable('instrumen')
            || ! Schema::hasTable('versi_instrumen')
            || ! Schema::hasTable('lembaga_akreditasi')) {
            return;
        }

        $instrumenIds = DB::table('instrumen')
            ->join('versi_instrumen', 'instrumen.id_versi_instrumen', '=', 'versi_instrumen.id')
            ->join('lembaga_akreditasi', 'versi_instrumen.id_lembaga', '=', 'lembaga_akreditasi.id')
            ->where('lembaga_akreditasi.nama_lembaga', 'like', '%INFOKOM%')
            ->where('versi_instrumen.nomor_versi', '2.1')
            ->pluck('instrumen.id')
            ->all();

        if ($instrumenIds === []) {
            return;
        }

        foreach ($this->namaResmi as $kode => $nama) {
            DB::table('kriteria')
                ->whereIn('id_instrumen', $instrumenIds)
                // Paksa perbandingan sebagai teks; MySQL dapat mengonversi
                // nilai numerik dan gagal saat menemukan kode seperti 'A'.
                ->whereRaw('CAST(`kode_kriteria` AS CHAR) = ?', [(string) $kode])
                ->where(function ($query) use ($nama): void {
                    $query->whereNull('nama_kriteria')
                        ->orWhere('nama_kriteria', '<>', $nama);
                })
                ->update([
                    'nama_kriteria' => $nama,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * No-op: migrasi ini hanya memperbaiki label, bukan menghapus data.
     */
    public function down(): void
    {
        // Sengaja tidak mengembalikan nama lama agar data pengguna tidak ditimpa.
    }
};
