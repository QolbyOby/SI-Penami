<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'evaluation_period_id',
        'mitra_id',
        'criterion_id',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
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

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class)->withTrashed();
    }
}
