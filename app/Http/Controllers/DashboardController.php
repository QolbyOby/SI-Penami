<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use App\Models\SpkSetting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activeMitraIds = Mitra::query()->where('is_active', true)->pluck('id');
        $totalMitra = $activeMitraIds->count();

        // Cari periode aktif (open) atau periode terakhir
        $activePeriod = EvaluationPeriod::query()->where('status', 'open')->latest('id')->first()
            ?? EvaluationPeriod::query()->latest('id')->first();

        $topMitras = collect();
        $settings = SpkSetting::current();
        $recommendationCounts = [
            'sangat_baik' => 0,
            'baik' => 0,
            'evaluasi' => 0,
            'pembinaan' => 0,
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

            $recommendationCounts['sangat_baik'] = $results->where('status', 'passed')->where('recommendation', 'Sangat Layak')->count();
            $recommendationCounts['baik'] = $results->where('status', 'passed')->where('recommendation', 'Layak')->count();
            $recommendationCounts['evaluasi'] = $results->where('status', 'passed')->where('recommendation', 'Perlu Evaluasi')->count();
            $recommendationCounts['pembinaan'] = $results->where('status', 'failed_minimum')->count();
        }

        // Ringkasan semua kegiatan survei & beban kerja (lintas semua periode/tahun)
        $allPeriods = EvaluationPeriod::query()
            ->with([
                'assignedMitras:id',
                'sawResults:id,evaluation_period_id,mitra_id',
            ])
            ->orderBy('start_date')
            ->get();

        $allPeriodsCount = $allPeriods->count();
        $openPeriodsCount = $allPeriods->where('status', 'open')->count();
        $closedPeriodsCount = $allPeriods->where('status', 'closed')->count();

        $activeMitraSet = array_flip($activeMitraIds->map(fn ($id) => (int) $id)->all());
        $periodIdsByMitra = [];
        foreach ($activeMitraSet as $mid => $_) {
            $periodIdsByMitra[$mid] = [];
        }

        foreach ($allPeriods as $period) {
            if ($period->restrict_mitras) {
                $ids = $period->assignedMitras->pluck('id')
                    ->merge($period->sawResults->pluck('mitra_id'))
                    ->map(fn ($id) => (int) $id)
                    ->unique();
            } else {
                $ids = $period->sawResults->pluck('mitra_id')->map(fn ($id) => (int) $id)->unique();
                if ($ids->isEmpty()) {
                    $ids = Evaluation::query()
                        ->where('evaluation_period_id', $period->id)
                        ->distinct()
                        ->pluck('mitra_id')
                        ->map(fn ($id) => (int) $id);
                }
            }

            foreach ($ids as $mid) {
                if (isset($activeMitraSet[$mid])) {
                    $periodIdsByMitra[$mid][] = (int) $period->id;
                }
            }
        }

        // Pasangan periode yang jadwalnya beririsan di seluruh kegiatan
        $overlapPairs = [];
        $periodList = $allPeriods->values();
        $pCount = $periodList->count();
        for ($i = 0; $i < $pCount; $i++) {
            for ($j = $i + 1; $j < $pCount; $j++) {
                $a = $periodList[$i];
                $b = $periodList[$j];
                if ($a->start_date->lte($b->end_date) && $b->start_date->lte($a->end_date)) {
                    $overlapPairs[$a->id][$b->id] = true;
                    $overlapPairs[$b->id][$a->id] = true;
                }
            }
        }

        $overloadCount = 0;
        $conflictMitraCount = 0;
        $unassignedMitraCount = 0;

        foreach ($periodIdsByMitra as $pids) {
            $cnt = count($pids);
            if ($cnt === 0) {
                $unassignedMitraCount++;

                continue;
            }
            if ($cnt > 5) {
                $overloadCount++;
            }
            $hasConflict = false;
            for ($i = 0; $i < $cnt && ! $hasConflict; $i++) {
                for ($j = $i + 1; $j < $cnt; $j++) {
                    if (isset($overlapPairs[$pids[$i]][$pids[$j]])) {
                        $hasConflict = true;
                        break;
                    }
                }
            }
            if ($hasConflict) {
                $conflictMitraCount++;
            }
        }

        $title = 'Dashboard';

        return view('dashboard.index', compact(
            'title',
            'totalMitra',
            'unassignedMitraCount',
            'activePeriod',
            'allPeriodsCount',
            'openPeriodsCount',
            'closedPeriodsCount',
            'overloadCount',
            'conflictMitraCount',
            'topMitras',
            'recommendationCounts',
            'totalCalculated',
            'settings'
        ));
    }
}
