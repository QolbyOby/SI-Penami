<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'survey_name',
        'start_date',
        'end_date',
        'status',
        'criteria_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'criteria_snapshot' => 'array',
        ];
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function sawResults(): HasMany
    {
        return $this->hasMany(SawResult::class)->orderBy('rank');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
