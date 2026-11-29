<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aspek bernomor pada butir indikator untuk rumus kelengkapan dan Syarat Unggul.
 */
class IndikatorAspek extends Model
{
    public const MODE_WAJIB = 'wajib';

    public const MODE_SEBAGIAN = 'sebagian';

    public const MODE_OPSIONAL = 'opsional';

    protected $table = 'indikator_aspek';

    protected $fillable = [
        'id_indikator',
        'nomor_aspek',
        'teks_aspek',
        'mode_pemenuhan',
        'bobot_aspek',
        'field_api',
    ];

    protected function casts(): array
    {
        return [
            'id_indikator' => 'integer',
            'nomor_aspek' => 'integer',
            'bobot_aspek' => 'decimal:2',
        ];
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'id_indikator');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('nomor_aspek');
    }

    /**
     * Status tidak boleh dipakai sebagai angka resmi bila belum dinilai.
     */
    public function isFulfilled(): bool
    {
        return in_array($this->attributes['status'] ?? null, ['terpenuhi', 'sebagian'], true);
    }
}
