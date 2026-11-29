<?php

namespace App\Services;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\SawResult;
use App\Models\SpkSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SawCalculationService
{
    public function __construct(
        protected RocWeightService $rocService
    ) {}

    /**
     * Menjalankan kalkulasi metode SAW lengkap untuk satu periode:
     * 1. Sinkronisasi & validasi bobot ROC kriteria aktif.
     * 2. Pembentukan Matriks Keputusan (X).
     * 3. Normalisasi Matriks (R) untuk Benefit (Xij/Max) & Cost (Min/Xij).
     * 4. Nilai Preferensi (V) = Sum(Rij * Wj) akurat 3 angka di belakang koma.
     * 5. Perangkingan dengan Tie-Breaker kriteria prioritas tertinggi.
     * 6. Bulk Transaction Insert untuk performa tinggi (< 3 detik untuk 1.000 mitra).
     *
     * @return array{
     *     period: EvaluationPeriod,
     *     criteria: Collection,
     *     max_per_criterion: array<int, float>,
     *     min_per_criterion: array<int, float>,
     *     results: array<int, array<string, mixed>>,
     *     execution_time: float
     * }
     */
    public function calculateForPeriod(EvaluationPeriod $period): array
    {
        $startTime = microtime(true);

        // Pastikan bobot ROC seluruh kriteria aktif ter-update dan valid
        $this->rocService->recalculateActiveWeights();

        $criteria = Criterion::query()
            ->where('is_active', true)
            ->orderBy('priority_rank')
            ->orderBy('id')
            ->get();

        if ($criteria->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada kriteria aktif untuk dilakukan perhitungan.');
        }

        $totalWeight = round((float) $criteria->sum('weight'), 4);
        if (abs($totalWeight - 1.0) > 0.0001) {
            throw new InvalidArgumentException("Total bobot kriteria aktif harus 100% (1,0000), saat ini: {$totalWeight}");
        }

        // Cek peserta khusus pada kegiatan ini dan ambil catatan narasinya
        $assignedMitraIds = $period->restrict_mitras
            ? DB::table('evaluation_period_mitra')
                ->where('evaluation_period_id', $period->id)
                ->where('is_assigned', true)
                ->pluck('mitra_id')
                ->all()
            : [];

        $periodNotes = DB::table('evaluation_period_mitra')
            ->where('evaluation_period_id', $period->id)
            ->pluck('notes', 'mitra_id');

        // Ambil semua data evaluasi periode ini dalam satu query (menghindari N+1)
        $evaluationsQuery = Evaluation::query()
            ->where('evaluation_period_id', $period->id);

        if ($period->restrict_mitras) {
            $evaluationsQuery->whereIn('mitra_id', $assignedMitraIds ?: [0]);
        }

        $evaluations = $evaluationsQuery->get()->groupBy('mitra_id');

        $matrixX = [];
        $maxPerCriterion = [];
        $minPerCriterion = [];

        foreach ($criteria as $criterion) {
            $maxPerCriterion[$criterion->id] = null;
            $minPerCriterion[$criterion->id] = null;
        }

        // Filter mitra yang memiliki nilai lengkap untuk seluruh kriteria aktif
        foreach ($evaluations as $mitraId => $mitraEvals) {
            $scoresByCriterion = $mitraEvals->keyBy('criterion_id');
            $isComplete = true;
            $row = [];

            foreach ($criteria as $criterion) {
                if (! isset($scoresByCriterion[$criterion->id])) {
                    $isComplete = false;
                    break;
                }

                $score = (float) $scoresByCriterion[$criterion->id]->score;
                if ($score <= 0) {
                    throw new InvalidArgumentException('Nilai kriteria tidak boleh <= 0 untuk menghindari division by zero.');
                }

                $row[$criterion->id] = $score;
            }

            if ($isComplete) {
                $matrixX[$mitraId] = $row;
                foreach ($criteria as $criterion) {
                    $cid = $criterion->id;
                    $val = $row[$cid];
                    $maxPerCriterion[$cid] = $maxPerCriterion[$cid] === null ? $val : max($maxPerCriterion[$cid], $val);
                    $minPerCriterion[$cid] = $minPerCriterion[$cid] === null ? $val : min($minPerCriterion[$cid], $val);
                }
            }
        }

        if (empty($matrixX)) {
            throw new InvalidArgumentException('Belum ada data nilai mitra yang lengkap pada periode evaluasi ini.');
        }

        $results = [];
        $now = now();
        $settings = SpkSetting::current();

        // Tahap Normalisasi (R) dan Nilai Preferensi (V)
        foreach ($matrixX as $mitraId => $scores) {
            $normalized = [];
            $weighted = [];
            $finalScore = 0.0;
            $failedCriteriaNotes = [];
            $isPassed = true;

            foreach ($criteria as $criterion) {
                $cid = $criterion->id;
                $xij = $scores[$cid];
                $weight = (float) $criterion->weight;
                $minScore = $criterion->min_score !== null ? (float) $criterion->min_score : 60.0;

                // Verifikasi Batas Nilai Minimum (Threshold / Passing Grade)
                if ($criterion->attribute === 'benefit' && $xij < $minScore) {
                    $isPassed = false;
                    $failedCriteriaNotes[] = "{$criterion->name} ({$xij} < min {$minScore})";
                } elseif ($criterion->attribute === 'cost' && $criterion->min_score !== null && $xij > $minScore) {
                    $isPassed = false;
                    $failedCriteriaNotes[] = "{$criterion->name} ({$xij} > max {$minScore})";
                }

                if ($criterion->attribute === 'benefit') {
                    // Benefit: Nilai Besar Semakin Baik -> Xij / Max(Xj)
                    $rij = $maxPerCriterion[$cid] > 0 ? ($xij / $maxPerCriterion[$cid]) : 0.0;
                } else {
                    // Cost: Nilai Kecil Semakin Baik -> Min(Xj) / Xij
                    $rij = $xij > 0 ? ($minPerCriterion[$cid] / $xij) : 0.0;
                }

                $rijRounded = round($rij, 3);
                $wijScore = round($rijRounded * $weight, 3);

                $normalized[$cid] = $rijRounded;
                $weighted[$cid] = $wijScore;

                $finalScore += ($rij * $weight);
            }

            $finalScoreRounded = round($finalScore, 3);
            $status = $isPassed ? 'passed' : 'failed_minimum';
            $recommendation = $isPassed
                ? $this->resolveRecommendation($finalScoreRounded, $settings)
                : 'Perlu Pembinaan';

            $results[] = [
                'evaluation_period_id' => $period->id,
                'mitra_id' => (int) $mitraId,
                'raw_scores' => $scores,
                'normalized_scores' => $normalized,
                'weighted_scores' => $weighted,
                'final_score' => $finalScoreRounded,
                'status' => $status,
                'failed_criteria_notes' => $failedCriteriaNotes,
                'notes' => $periodNotes[$mitraId] ?? null,
                'recommendation' => $recommendation,
                'calculated_at' => $now,
            ];
        }

        // Urutkan Peringkat murni berdasar Nilai V tertinggi ke terendah (tidak menggugurkan ranking),
        // lalu Tie-Breaker nilai kriteria prioritas tertinggi
        usort($results, function (array $a, array $b) use ($criteria) {
            if ($b['final_score'] !== $a['final_score']) {
                return $b['final_score'] <=> $a['final_score'];
            }

            // Tie-Breaker: Nilai pada kriteria dengan prioritas tertinggi (rank 1, rank 2, dst.)
            foreach ($criteria as $criterion) {
                $cid = $criterion->id;
                if ($b['raw_scores'][$cid] !== $a['raw_scores'][$cid]) {
                    return $b['raw_scores'][$cid] <=> $a['raw_scores'][$cid];
                }
            }

            return $a['mitra_id'] <=> $b['mitra_id'];
        });

        // Masukkan rank 1..N
        $upsertRows = [];
        foreach ($results as $index => &$item) {
            $item['rank'] = $index + 1;
            $upsertRows[] = [
                'evaluation_period_id' => $item['evaluation_period_id'],
                'mitra_id' => $item['mitra_id'],
                'normalized_scores' => json_encode($item['normalized_scores']),
                'weighted_scores' => json_encode($item['weighted_scores']),
                'final_score' => $item['final_score'],
                'rank' => $item['rank'],
                'recommendation' => $item['recommendation'],
                'status' => $item['status'],
                'failed_criteria_notes' => json_encode($item['failed_criteria_notes']),
                'notes' => $item['notes'],
                'calculated_at' => $item['calculated_at'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        unset($item);

        // Bulk insert ke database dalam satu transaksi
        DB::transaction(function () use ($period, $criteria, $upsertRows) {
            SawResult::query()->where('evaluation_period_id', $period->id)->delete();

            foreach (array_chunk($upsertRows, 500) as $chunk) {
                SawResult::query()->insert($chunk);
            }

            $period->update([
                'criteria_snapshot' => $criteria->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'priority_rank' => $c->priority_rank,
                    'attribute' => $c->attribute,
                    'attribute_label' => $c->attribute_label,
                    'weight' => (float) $c->weight,
                    'weight_percentage' => $c->weight_percentage,
                    'min_score' => (float) ($c->min_score ?? 60),
                ])->values()->all(),
            ]);
        });

        SpkSetting::bumpCacheVersion();

        $executionTime = round(microtime(true) - $startTime, 4);

        return [
            'period' => $period,
            'criteria' => $criteria,
            'max_per_criterion' => $maxPerCriterion,
            'min_per_criterion' => $minPerCriterion,
            'results' => $results,
            'execution_time' => $executionTime,
        ];
    }

    public function resolveRecommendation(float $score, ?SpkSetting $settings = null): string
    {
        $settings ??= SpkSetting::current();

        if ($score >= (float) $settings->excellent_cutoff) {
            return 'Sangat Layak';
        }
        if ($score >= (float) $settings->recommended_cutoff) {
            return 'Layak';
        }

        return 'Perlu Evaluasi';
    }
}
