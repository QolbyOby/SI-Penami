<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalMitra = Mitra::query()->where('is_active', true)->count();
        $totalCriteria = Criterion::query()->where('is_active', true)->count();
        $totalWeight = (float) Criterion::query()->where('is_active', true)->sum('weight');

        // Cari periode aktif (open) atau periode terakhir
        $activePeriod = EvaluationPeriod::query()->where('status', 'open')->latest('id')->first()
            ?? EvaluationPeriod::query()->latest('id')->first();

        $topMitras = collect();
        $recommendationCounts = [
            'sangat_baik' => 0,
            'baik' => 0,
            'evaluasi' => 0,
        ];
        $totalCalculated = 0;

        if ($activePeriod) {
            $topMitras = SawResult::query()
                ->where('evaluation_period_id', $activePeriod->id)
                ->with('mitra')
                ->orderBy('rank')
                ->take(3)
                ->get();

            $results = SawResult::query()
                ->where('evaluation_period_id', $activePeriod->id)
                ->get();

            $totalCalculated = $results->count();

            $recommendationCounts['sangat_baik'] = $results->where('recommendation', 'Sangat Direkomendasikan')->count();
            $recommendationCounts['baik'] = $results->where('recommendation', 'Direkomendasikan')->count();
            $recommendationCounts['evaluasi'] = $results->where('recommendation', 'Perlu Evaluasi')->count();
        }

        return view('dashboard.index', compact(
            'totalMitra',
            'totalCriteria',
            'totalWeight',
            'activePeriod',
            'topMitras',
            'recommendationCounts',
            'totalCalculated'
        ));
    }
}
