<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak eksekusi auto attach evidence untuk kebutuhan audit dan retry.
 */
class AutoAttachLog extends Model
{
    public const STATUS_SUKSES = 'sukses';

    public const STATUS_GAGAL = 'gagal';

    public const STATUS_DILEWATI = 'dilewati';

    protected $table = 'auto_attach_log';

    protected $fillable = [
        'id_project',
        'id_indikator',
        'status',
        'error',
        'response_digest',
        'attempts',
    ];

    protected function casts(): array
    {
        return [
            'id_project' => 'integer',
            'id_indikator' => 'integer',
            'attempts' => 'integer',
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
}
