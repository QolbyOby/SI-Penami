<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class EvaluationPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'survey_name',
        'start_date',
        'end_date',
        'status',
        'restrict_mitras',
        'criteria_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'restrict_mitras' => 'boolean',
            'criteria_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $period) {
            if (! $period->year) {
                $period->year = $period->start_date
                    ? Carbon::parse($period->start_date)->year
                    : (int) date('Y');
            }
        });
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function sawResults(): HasMany
    {
        return $this->hasMany(SawResult::class)->orderBy('rank');
    }

    public function assignedMitras(): BelongsToMany
    {
        return $this->belongsToMany(Mitra::class, 'evaluation_period_mitra')
            ->withPivot(['is_assigned', 'notes'])
            ->wherePivot('is_assigned', true)
            ->withTimestamps();
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
