<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Template narasi tetap pada level indikator/butir (instrumen Sarjana 2.1).
 */
class TemplateNarasiIndikator extends Model
{
    protected $table = 'template_narasi_indikator';

    protected $fillable = [
        'id_indikator',
        'kategori_data',
        'nama_template',
        'template_tersedia',
        'template_tidak_tersedia',
        'template_kalimat_otomatis',
        'field_mapping',
        'aspek_mapping',
        'sumber_data',
        'endpoint',
        'prioritas',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'id_indikator' => 'integer',
            'field_mapping' => 'array',
            'aspek_mapping' => 'array',
            'sumber_data' => 'array',
            'endpoint' => 'array',
            'prioritas' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'id_indikator');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForIndikator(Builder $query, Indikator $indikator): Builder
    {
        return $query->where('id_indikator', $indikator->id);
    }

    /**
     * Pilih template aktif paling spesifik untuk indikator dan kategori data.
     */
    public static function resolveFor(Indikator $indikator, ?string $kategoriData = null): ?self
    {
        return static::query()
            ->active()
            ->forIndikator($indikator)
            ->when($kategoriData, function (Builder $query) use ($kategoriData): void {
                $query->where(function (Builder $builder) use ($kategoriData): void {
                    $builder->where('kategori_data', $kategoriData)
                        ->orWhereNull('kategori_data');
                });
            })
            ->orderByRaw('CASE WHEN kategori_data IS NULL THEN 1 ELSE 0 END')
            ->orderBy('prioritas')
            ->first();
    }
}
