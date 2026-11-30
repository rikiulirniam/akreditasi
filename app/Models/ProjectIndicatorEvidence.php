<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Bukti indikator per project. Satu baris API immutable dan banyak baris PIC.
 */
class ProjectIndicatorEvidence extends Model
{
    public const SUMBER_API = 'api';

    public const SUMBER_PIC = 'pic';

    protected $table = 'project_indicator_evidence';

    protected $fillable = [
        'id_project',
        'id_indikator',
        'link_evidence',
        'sumber',
        'endpoint',
        'request_params',
        'api_snapshot',
        'response_digest',
        'idempotency_key',
        'generated_at',
        'refreshed_at',
        'is_immutable',
        'judul',
        'urutan',
        'id_user',
    ];

    protected function casts(): array
    {
        return [
            'id_project' => 'integer',
            'id_indikator' => 'integer',
            'endpoint' => 'array',
            'request_params' => 'array',
            'api_snapshot' => 'array',
            'generated_at' => 'datetime',
            'refreshed_at' => 'datetime',
            'is_immutable' => 'boolean',
            'urutan' => 'integer',
            'id_user' => 'integer',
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

    /**
     * Evidence otomatis hasil agregasi API; read-only untuk PIC.
     */
    public function scopeAuto(Builder $query): Builder
    {
        return $query->where('sumber', self::SUMBER_API);
    }

    /**
     * Evidence yang diunggah PIC/Kaprodi; tidak pernah ditimpa auto attach.
     */
    public function scopePic(Builder $query): Builder
    {
        return $query->where('sumber', self::SUMBER_PIC);
    }

    public function isAuto(): bool
    {
        return (string) ($this->sumber ?? '') === self::SUMBER_API;
    }

    public function generatedAtIso(): ?string
    {
        return $this->generated_at instanceof Carbon
            ? $this->generated_at->toISOString()
            : ($this->generated_at !== null ? (string) $this->generated_at : null);
    }

    public function refreshedAtIso(): ?string
    {
        return $this->refreshed_at instanceof Carbon
            ? $this->refreshed_at->toISOString()
            : ($this->refreshed_at !== null ? (string) $this->refreshed_at : null);
    }
}
