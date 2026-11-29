<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mitra extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nik',
        'id_sobat',
        'email',
        'name',
        'phone',
        'district',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function sawResults(): HasMany
    {
        return $this->hasMany(SawResult::class);
    }

    public function assignedPeriods(): BelongsToMany
    {
        return $this->belongsToMany(EvaluationPeriod::class, 'evaluation_period_mitra')
            ->withPivot(['is_assigned', 'notes'])
            ->wherePivot('is_assigned', true)
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
