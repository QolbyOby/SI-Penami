<?php

namespace App\Services;

use App\Models\Criterion;
use Illuminate\Support\Facades\DB;

class RocWeightService
{
    /**
     * Menghitung ulang bobot (weight) seluruh kriteria aktif
     * menggunakan metode Rank Order Centroid (ROC) berdasarkan priority_rank (1..K).
     *
     * Rumus ROC:
     * W_k = (1 / K) * Sum_{i=k}^{K} (1 / i)
     *
     * Total bobot seluruh kriteria aktif dijamin selalu 1.0000 (100%).
     */
    public function recalculateActiveWeights(): void
    {
        DB::transaction(function () {
            $activeCriteria = Criterion::query()
                ->where('is_active', true)
                ->orderBy('priority_rank')
                ->orderBy('id')
                ->get();

            $totalK = $activeCriteria->count();

            if ($totalK === 0) {
                return;
            }

            $runningSum = 0.0;

            foreach ($activeCriteria->values() as $index => $criterion) {
                $rank = $index + 1; // Pastikan urutan 1, 2, ... K tanpa celah

                $harmonicSum = 0.0;
                for ($i = $rank; $i <= $totalK; $i++) {
                    $harmonicSum += (1.0 / $i);
                }

                if ($rank < $totalK) {
                    $weight = round($harmonicSum / $totalK, 4);
                    $runningSum += $weight;
                } else {
                    // Kriteria terakhir menyerap sisa pembulatan agar total tepat 1.0000
                    $weight = round(1.0 - $runningSum, 4);
                }

                $criterion->update([
                    'priority_rank' => $rank,
                    'weight' => $weight,
                ]);
            }

            // Kriteria yang non-aktif bobotnya diset 0
            Criterion::query()
                ->where('is_active', false)
                ->update(['weight' => 0.0]);
        });
    }

    /**
     * Helper untuk menghitung preview persentase bobot ROC tanpa menyimpan ke database.
     * Berguna untuk kalkulator/preview di form UI.
     *
     * @return array<int, float> Map rank => weight
     */
    public function calculatePreview(int $totalCriteria): array
    {
        if ($totalCriteria <= 0) {
            return [];
        }

        $weights = [];
        $runningSum = 0.0;

        for ($rank = 1; $rank <= $totalCriteria; $rank++) {
            $harmonicSum = 0.0;
            for ($i = $rank; $i <= $totalCriteria; $i++) {
                $harmonicSum += (1.0 / $i);
            }

            if ($rank < $totalCriteria) {
                $weight = round($harmonicSum / $totalCriteria, 4);
                $runningSum += $weight;
            } else {
                $weight = round(1.0 - $runningSum, 4);
            }

            $weights[$rank] = $weight;
        }

        return $weights;
    }
}
