<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SawResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'evaluation_period_id',
        'mitra_id',
        'normalized_scores',
        'weighted_scores',
        'final_score',
        'rank',
        'recommendation',
        'status',
        'failed_criteria_notes',
        'notes',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'normalized_scores' => 'array',
            'weighted_scores' => 'array',
            'final_score' => 'float',
            'rank' => 'integer',
            'failed_criteria_notes' => 'array',
            'calculated_at' => 'datetime',
        ];
    }

    public function isPassed(): bool
    {
        return $this->status === 'passed';
    }

    public function isFailedMinimum(): bool
    {
        return $this->status === 'failed_minimum';
    }

    public function evaluationPeriod(): BelongsTo
    {
        return $this->belongsTo(EvaluationPeriod::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class)->withTrashed();
    }
}
