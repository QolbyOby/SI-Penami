<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use App\Models\SpkSetting;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class WorkloadController extends Controller
{
    public function index(Request $request): View
    {
        $years = EvaluationPeriod::query()
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        if ($years->isEmpty()) {
            $years = collect([(int) date('Y')]);
        }

        $selectedYear = (int) $request->query('year', $years->first() ?? (int) date('Y'));
        if (! $years->contains($selectedYear) && $years->isNotEmpty() && ! $request->has('year')) {
            $selectedYear = (int) $years->first();
        }

        $cacheVer = SpkSetting::cacheVersion();
        $baseData = Cache::remember("spk:v{$cacheVer}:workloads:base:v2:{$selectedYear}", 1800, function () use ($selectedYear) {
            $periodModels = EvaluationPeriod::query()
                ->where('year', $selectedYear)
                ->with([
                    'assignedMitras:id',
                    'sawResults:id,evaluation_period_id,mitra_id,final_score,rank,status,recommendation,notes',
                ])
                ->orderBy('start_date')
                ->orderBy('id')
                ->get();

            $mitraModels = Mitra::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'nik', 'name', 'district']);

            $periodIds = $periodModels->pluck('id')->all();

            $evalGroups = ! empty($periodIds)
                ? Evaluation::query()
                    ->whereIn('evaluation_period_id', $periodIds)
                    ->with('criterion')
                    ->get()
                    ->groupBy(fn ($ev) => $ev->evaluation_period_id.'_'.$ev->mitra_id)
                : collect();

            $evalsByPeriodAndMitra = [];
            foreach ($evalGroups as $key => $group) {
                $evalsByPeriodAndMitra[$key] = $group->map(function (Evaluation $ev) {
                    $c = $ev->criterion;
                    $min = $c && $c->min_score !== null ? (float) $c->min_score : 60.0;
                    $score = (float) $ev->score;
                    $isFail = $c && (($c->attribute === 'benefit' && $score < $min) || ($c->attribute === 'cost' && $score > $min));

                    return [
                        'name' => $c?->name ?? 'Kriteria',
                        'score' => $score,
                        'min' => $min,
                        'is_fail' => $isFail,
                    ];
                })->values()->all();
            }

            $periodsArr = [];
            $evalMitraIdsByPeriod = [];
            $sawByPeriodAndMitra = [];

            foreach ($periodModels as $period) {
                if ($period->restrict_mitras) {
                    $ids = $period->assignedMitras->pluck('id')
                        ->merge($period->sawResults->pluck('mitra_id'))
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->values()
                        ->all();
                } else {
                    $ids = $period->sawResults->pluck('mitra_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
                    if (empty($ids)) {
                        $ids = Evaluation::query()
                            ->where('evaluation_period_id', $period->id)
                            ->distinct()
                            ->pluck('mitra_id')
                            ->map(fn ($id) => (int) $id)
                            ->values()
                            ->all();
                    }
                }

                $evalMitraIdsByPeriod[$period->id] = $ids;

                $periodsArr[] = [
                    'id' => (int) $period->id,
                    'year' => (int) $period->year,
                    'survey_name' => (string) $period->survey_name,
                    'start_date' => $period->start_date->format('Y-m-d'),
                    'end_date' => $period->end_date->format('Y-m-d'),
                    'restrict_mitras' => (bool) $period->restrict_mitras,
                    'participant_count' => $period->restrict_mitras ? $period->assignedMitras->count() : $period->sawResults->count(),
                ];

                foreach ($period->sawResults as $sr) {
                    $sawByPeriodAndMitra[$period->id.'_'.$sr->mitra_id] = [
                        'final_score' => (float) $sr->final_score,
                        'rank' => (int) $sr->rank,
                        'status' => (string) $sr->status,
                        'recommendation' => (string) $sr->recommendation,
                        'notes' => $sr->notes,
                    ];
                }
            }

            $masterMitrasArr = $mitraModels->map(fn (Mitra $m) => [
                'id' => (int) $m->id,
                'nik' => (string) $m->nik,
                'name' => (string) $m->name,
                'district' => $m->district,
            ])->all();

            return [
                'periods' => $periodsArr,
                'masterMitras' => $masterMitrasArr,
                'evalMitraIdsByPeriod' => $evalMitraIdsByPeriod,
                'sawByPeriodAndMitra' => $sawByPeriodAndMitra,
                'evalsByPeriodAndMitra' => $evalsByPeriodAndMitra,
            ];
        });

        $periods = collect($baseData['periods'])->map(fn (array $p) => (object) [
            'id' => $p['id'],
            'year' => $p['year'],
            'survey_name' => $p['survey_name'],
            'start_date' => Carbon::parse($p['start_date']),
            'end_date' => Carbon::parse($p['end_date']),
            'restrict_mitras' => $p['restrict_mitras'],
            'participant_count' => $p['participant_count'],
        ]);

        $masterMitras = collect($baseData['masterMitras'])->map(fn (array $m) => (object) $m);
        $evalMitraIdsByPeriod = collect($baseData['evalMitraIdsByPeriod'])->map(fn (array $ids) => collect($ids))->all();
        $sawByPeriodAndMitra = collect($baseData['sawByPeriodAndMitra'])->map(fn (array $s) => (object) $s)->all();
        $evalsByPeriodAndMitra = $baseData['evalsByPeriodAndMitra'];

        $masterMitrasById = $masterMitras->keyBy('id');
        $districts = $masterMitras->pluck('district')->filter()->unique()->sort()->values();

        // Filter Event Kalender per Nama Mitra (jika dipilih)
        $selectedMitraId = $request->filled('mitra_id') ? (int) $request->query('mitra_id') : null;
        $selectedMitra = $selectedMitraId ? $masterMitrasById->get($selectedMitraId) : null;

        // Deteksi irisan jadwal & partner irisan antar periode (untuk seluruh kegiatan tahun terpilih)
        [$overlapsByPeriod, $overlapPartnerMap, $overlapPairsCount] = $this->analyzeScheduleOverlaps(
            $periods,
            $evalMitraIdsByPeriod,
            $masterMitrasById
        );

        $timelineSourcePeriods = $selectedMitra
            ? $periods->filter(fn ($p) => ($evalMitraIdsByPeriod[$p->id] ?? collect())->contains($selectedMitra->id))->values()
            : $periods;

        [$timelineOverlapsByPeriod] = $selectedMitra
            ? $this->analyzeScheduleOverlaps($timelineSourcePeriods, $evalMitraIdsByPeriod, $masterMitrasById)
            : [$overlapsByPeriod];

        $timelinePeriods = $this->buildTimelineBars($timelineSourcePeriods, $selectedYear, $timelineOverlapsByPeriod);

        // Bangun matriks mapping per Master Mitra
        $allRows = $masterMitras->map(function (object $mitra) use ($periods, $evalMitraIdsByPeriod, $sawByPeriodAndMitra, $overlapPartnerMap) {
            $participatedPeriods = [];
            $mitraPeriodIds = [];
            $scoredValues = [];

            foreach ($periods as $period) {
                $participantSet = $evalMitraIdsByPeriod[$period->id] ?? collect();
                if (! $participantSet->contains($mitra->id)) {
                    continue;
                }

                $mitraPeriodIds[] = $period->id;
                /** @var SawResult|null $saw */
                $saw = $sawByPeriodAndMitra[$period->id.'_'.$mitra->id] ?? null;
                if ($saw) {
                    $scoredValues[] = (float) $saw->final_score;
                }

                $participatedPeriods[$period->id] = [
                    'assigned' => true,
                    'final_score' => $saw ? (float) $saw->final_score : null,
                    'rank' => $saw?->rank,
                    'status' => $saw?->status,
                    'recommendation' => $saw?->recommendation,
                    'notes' => $saw?->notes,
                    'is_conflict' => false,
                ];
            }

            // Tandai bentrok apabila mitra terlibat di dua periode yang jadwalnya beririsan
            $conflictPairs = 0;
            $countIds = count($mitraPeriodIds);
            for ($i = 0; $i < $countIds; $i++) {
                $pidA = $mitraPeriodIds[$i];
                for ($j = $i + 1; $j < $countIds; $j++) {
                    $pidB = $mitraPeriodIds[$j];
                    if (isset($overlapPartnerMap[$pidA][$pidB])) {
                        $conflictPairs++;
                        $participatedPeriods[$pidA]['is_conflict'] = true;
                        $participatedPeriods[$pidB]['is_conflict'] = true;
                    }
                }
            }

            $activityCount = count($participatedPeriods);
            $avgScore = ! empty($scoredValues)
                ? round(array_sum($scoredValues) / count($scoredValues), 3)
                : null;

            $loadCategory = match (true) {
                $activityCount > 5 => 'overload',
                $activityCount >= 3 => 'optimal',
                $activityCount >= 1 => 'light',
                default => 'unassigned',
            };

            return (object) [
                'mitra' => $mitra,
                'mitra_id' => $mitra->id,
                'activity_count' => $activityCount,
                'capacity_pct' => (int) min(round(($activityCount / 5) * 100), 100),
                'participated_periods' => $participatedPeriods,
                'conflict_count' => $conflictPairs,
                'avg_score' => $avgScore,
                'load_category' => $loadCategory,
            ];
        });

        $summary = [
            'total_mitras' => $allRows->count(),
            'total_periods' => $periods->count(),
            'overlap_pairs' => $overlapPairsCount,
            'overload_count' => $allRows->where('load_category', 'overload')->count(),
            'normal_count' => $allRows->filter(fn ($r) => $r->activity_count >= 1 && $r->activity_count <= 5)->count(),
            'unassigned_count' => $allRows->where('load_category', 'unassigned')->count(),
            'conflict_mitra_count' => $allRows->filter(fn ($r) => $r->conflict_count > 0)->count(),
        ];

        // Terapkan filter tabel mapping
        $search = $request->string('search')->trim()->toString();
        $selectedDistrict = $request->string('district')->trim()->toString();
        $loadStatus = $request->string('load_status')->trim()->toString() ?: 'all';

        $filtered = $allRows->filter(function ($row) use ($search, $selectedDistrict, $loadStatus) {
            if ($selectedDistrict !== '' && $row->mitra->district !== $selectedDistrict) {
                return false;
            }

            if ($search !== '') {
                $q = mb_strtolower($search);
                $matchName = str_contains(mb_strtolower($row->mitra->name), $q);
                $matchNik = str_contains(mb_strtolower($row->mitra->nik), $q);
                if (! $matchName && ! $matchNik) {
                    return false;
                }
            }

            return match ($loadStatus) {
                'overload' => $row->load_category === 'overload',
                'normal' => $row->activity_count >= 1 && $row->activity_count <= 5,
                'optimal' => $row->load_category === 'optimal',
                'light' => $row->load_category === 'light',
                'unassigned' => $row->load_category === 'unassigned',
                'conflict' => $row->conflict_count > 0,
                default => true,
            };
        });

        $sorted = $filtered->sort(function ($a, $b) {
            if ($a->activity_count !== $b->activity_count) {
                return $b->activity_count <=> $a->activity_count;
            }

            if ($a->conflict_count !== $b->conflict_count) {
                return $b->conflict_count <=> $a->conflict_count;
            }

            return strcasecmp($a->mitra->name, $b->mitra->name);
        })->values();

        $perPage = 50;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $pageItems = $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $mitraRows = new LengthAwarePaginator(
            $pageItems,
            $sorted->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $mitraHistories = $this->buildMitraHistories(
            $pageItems,
            $periods,
            $sawByPeriodAndMitra,
            $evalsByPeriodAndMitra,
            $selectedYear
        );

        $title = 'Kalender & Beban Kerja';

        return view('workloads.index', compact(
            'title',
            'years',
            'selectedYear',
            'periods',
            'timelinePeriods',
            'overlapsByPeriod',
            'summary',
            'districts',
            'selectedDistrict',
            'loadStatus',
            'search',
            'masterMitras',
            'selectedMitraId',
            'selectedMitra',
            'mitraRows',
            'mitraHistories'
        ));
    }

    /**
     * @return array{0: array<int, array<int, array<string, mixed>>>, 1: array<int, array<int, bool>>, 2: int}
     */
    protected function analyzeScheduleOverlaps(Collection $periods, array $participantIdsByPeriod, Collection $masterMitrasById): array
    {
        $overlapsByPeriod = [];
        $partnerMap = [];
        $overlapPairsCount = 0;

        foreach ($periods as $p1) {
            $overlapsByPeriod[$p1->id] = [];
            $partnerMap[$p1->id] = [];
            $p1Set = $participantIdsByPeriod[$p1->id] ?? collect();

            foreach ($periods as $p2) {
                if ($p1->id === $p2->id) {
                    continue;
                }

                if ($p1->start_date <= $p2->end_date && $p2->start_date <= $p1->end_date) {
                    if ($p1->id < $p2->id) {
                        $overlapPairsCount++;
                    }

                    $partnerMap[$p1->id][$p2->id] = true;
                    $overlapStart = $p1->start_date->gt($p2->start_date) ? $p1->start_date : $p2->start_date;
                    $overlapEnd = $p1->end_date->lt($p2->end_date) ? $p1->end_date : $p2->end_date;

                    $p2Set = $participantIdsByPeriod[$p2->id] ?? collect();
                    $sharedIds = $p1Set->intersect($p2Set)->values();
                    $sharedMitras = $sharedIds
                        ->map(fn ($id) => $masterMitrasById->get($id)?->name)
                        ->filter()
                        ->values()
                        ->all();

                    $overlapsByPeriod[$p1->id][] = [
                        'period_id' => $p2->id,
                        'name' => $p2->survey_name,
                        'overlap_range' => $overlapStart->translatedFormat('d M').' – '.$overlapEnd->translatedFormat('d M Y'),
                        'shared_mitras' => $sharedMitras,
                    ];
                }
            }
        }

        return [$overlapsByPeriod, $partnerMap, $overlapPairsCount];
    }

    protected function buildTimelineBars(Collection $periods, int $year, array $overlapsByPeriod): array
    {
        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd = Carbon::create($year, 12, 31)->endOfDay();
        $totalDays = $yearStart->diffInDays($yearEnd) + 1;

        $bars = [];
        foreach ($periods as $p) {
            $barStart = $p->start_date->copy()->startOfDay();
            if ($barStart->lt($yearStart)) {
                $barStart = $yearStart->copy();
            }

            $barEnd = $p->end_date->copy()->startOfDay();
            if ($barEnd->gt($yearEnd)) {
                $barEnd = $yearEnd->copy();
            }

            if ($barEnd->lt($barStart)) {
                $leftPct = 0.0;
                $widthPct = 4.0;
            } else {
                $startOffset = $yearStart->diffInDays($barStart);
                $spanDays = $barStart->diffInDays($barEnd) + 1;
                $leftPct = round(($startOffset / $totalDays) * 100, 2);
                $widthPct = max(round(($spanDays / $totalDays) * 100, 2), 2.5);
                if ($leftPct + $widthPct > 100) {
                    $widthPct = round(100 - $leftPct, 2);
                }
            }

            $bars[] = [
                'period' => $p,
                'left_pct' => $leftPct,
                'width_pct' => $widthPct,
                'overlaps' => $overlapsByPeriod[$p->id] ?? [],
            ];
        }

        return $bars;
    }

    protected function buildMitraHistories(
        Collection $rows,
        Collection $periods,
        array $sawByPeriodAndMitra,
        array $evalsByPeriodAndMitra,
        int $selectedYear
    ): array {
        $periodsById = $periods->keyBy('id');
        $histories = [];

        foreach ($rows as $row) {
            $mitra = $row->mitra;
            $items = [];

            foreach (array_keys($row->participated_periods) as $periodId) {
                $p = $periodsById->get($periodId);
                if (! $p) {
                    continue;
                }

                $saw = $sawByPeriodAndMitra[$periodId.'_'.$mitra->id] ?? null;
                $evals = $evalsByPeriodAndMitra[$periodId.'_'.$mitra->id] ?? [];
                $cell = $row->participated_periods[$periodId];

                $items[] = [
                    'period_id' => $p->id,
                    'year' => $p->year,
                    'survey_name' => $p->survey_name,
                    'date_range' => $p->start_date->translatedFormat('d M Y').' – '.$p->end_date->translatedFormat('d M Y'),
                    'is_conflict' => (bool) ($cell['is_conflict'] ?? false),
                    'rank' => $saw?->rank,
                    'final_score' => $saw ? number_format((float) $saw->final_score, 3) : 'Belum Diproses',
                    'status' => $saw?->status,
                    'recommendation' => $saw?->recommendation ?? 'Menunggu Perhitungan SAW',
                    'notes' => $saw?->notes,
                    'eval_url' => route('evaluations.index', ['period_id' => $p->id]),
                    'matrix_url' => route('calculations.show', $p->id),
                    'scores' => $evals,
                ];
            }

            $histories[$mitra->id] = [
                'mitra_id' => $mitra->id,
                'mitra_name' => $mitra->name,
                'mitra_nik' => $mitra->nik,
                'mitra_district' => $mitra->district,
                'year_label' => 'Tahun '.$selectedYear,
                'activities_count' => $row->activity_count,
                'conflict_count' => $row->conflict_count,
                'avg_score' => $row->avg_score !== null ? number_format((float) $row->avg_score, 3) : 'N/A',
                'items' => $items,
            ];
        }

        return $histories;
    }
}
