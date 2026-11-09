<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Criterion extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'priority_rank',
        'attribute',
        'weight',
        'min_score',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'priority_rank' => 'integer',
            'weight' => 'float',
            'min_score' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function subCriteria(): HasMany
    {
        return $this->hasMany(SubCriterion::class)->orderBy('value', 'desc');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('priority_rank');
    }

    public function getAttributeLabelAttribute(): string
    {
        return $this->attribute === 'benefit'
            ? 'Semakin Tinggi Semakin Baik'
            : 'Semakin Rendah Semakin Baik';
    }

    public function getAttributeHintAttribute(): string
    {
        return $this->attribute === 'benefit'
            ? 'Nilai besar menambah poin (Contoh: Kualitas, Kerajinan, Ketepatan Waktu)'
            : 'Nilai kecil/sedikit lebih bagus (Contoh: Jumlah Error, Hari Terlambat)';
    }

    public function getWeightPercentageAttribute(): string
    {
        return number_format(((float) $this->weight) * 100, 1, ',', '.').'%';
    }
}
