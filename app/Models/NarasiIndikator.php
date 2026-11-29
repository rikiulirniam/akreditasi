<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Narasi per indikator: kalimat otomatis dibekukan, narasi PIC dapat diedit.
 */
class NarasiIndikator extends Model
{
    protected $table = 'narasi_indikator';

    protected $fillable = [
        'id_project',
        'id_indikator',
        'kalimat_otomatis',
        'narasi_pic',
        'data_snapshot',
        'source_fingerprint',
        'generated_at',
        'status_kalimat',
        'disunting_oleh',
        'catatan_revisi',
    ];

    protected function casts(): array
    {
        return [
            'id_project' => 'integer',
            'id_indikator' => 'integer',
            'data_snapshot' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(ProjectAkreditasi::class, 'id_project');
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'id_indikator');
    }

    public function scopeForProject(Builder $query, int $projectId): Builder
    {
        return $query->where('id_project', $projectId);
    }

    public function scopeForIndikator(Builder $query, int $indikatorId): Builder
    {
        return $query->where('id_indikator', $indikatorId);
    }

    /**
     * Urutan resmi tampilan: kalimat otomatis diikuti narasi PIC.
     */
    public function narasiLengkap(): string
    {
        $kalimat = trim((string) ($this->kalimat_otomatis ?? ''));
        $pic = trim((string) ($this->narasi_pic ?? ''));

        if ($kalimat === '') {
            return $pic;
        }
        if ($pic === '') {
            return $kalimat;
        }

        return $kalimat."\n".$pic;
    }

    public function generatedAtIso(): ?string
    {
        return $this->generated_at instanceof Carbon
            ? $this->generated_at->toISOString()
            : ($this->generated_at !== null ? (string) $this->generated_at : null);
    }
}
