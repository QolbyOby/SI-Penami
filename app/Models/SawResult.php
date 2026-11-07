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
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'normalized_scores' => 'array',
            'weighted_scores' => 'array',
            'final_score' => 'float',
            'rank' => 'integer',
            'calculated_at' => 'datetime',
        ];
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
