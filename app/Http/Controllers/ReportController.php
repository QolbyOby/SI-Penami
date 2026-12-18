<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use App\Models\SpkSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $allPeriods = EvaluationPeriod::query()
            ->orderByDesc('year')
            ->orderByDesc('start_date')
            ->latest('id')
            ->get();

        $years = $allPeriods->pluck('year')->unique()->values();
        if ($years->isEmpty()) {
            $years = collect([(int) date('Y')]);
        }

        $requestedPeriodId = $request->query('period_id');
        $mode = ($request->query('mode') === 'period' || ($requestedPeriodId && $requestedPeriodId !== 'all' && $request->query('mode') !== 'cumulative'))
            ? 'period'
            : 'cumulative';
        if ($request->filled('year')) {
            $selectedYear = (string) $request->query('year');
        } elseif ($requestedPeriodId && $requestedPeriodId !== 'all') {
            $reqPeriod = $allPeriods->firstWhere('id', (int) $requestedPeriodId);
            $selectedYear = $reqPeriod ? (string) $reqPeriod->year : (string) ($years->first() ?? date('Y'));
        } else {
            $defaultOpen = $allPeriods->where('status', 'open')->first() ?? $allPeriods->first();
            $selectedYear = $defaultOpen ? (string) $defaultOpen->year : (string) ($years->first() ?? date('Y'));
        }

        // Filter daftar kegiatan di dropdown agar sesuai tahun terpilih
        $periods = $selectedYear === 'all'
            ? $allPeriods
            : $allPeriods->filter(fn (EvaluationPeriod $p) => (string) $p->year === $selectedYear)->values();

        // Pastikan periode aktif selalu termasuk dalam daftar periode tahun terpilih
        $period = ($requestedPeriodId && $requestedPeriodId !== 'all')
            ? $periods->firstWhere('id', (int) $requestedPeriodId)
            : null;
        if (! $period) {
            $period = $periods->where('status', 'open')->first() ?? $periods->first();
        }

        $minActivities = (string) $request->query('min_activities', '');

        $districts = Mitra::query()
            ->whereNotNull('district')
            ->distinct()
            ->pluck('district')
            ->sort()
            ->values();

        $settings = SpkSetting::current();
        $cacheVer = SpkSetting::cacheVersion();

        $allYearSawResults = $this->getCachedYearSawResults($selectedYear, $cacheVer);

        $sawResults = collect();
        $cumulativeRows = collect();
        $mitraIdsForHistory = collect();

        if ($mode === 'cumulative') {
            $sorted = $this->buildCumulativeRows($request, $allYearSawResults, $settings, $minActivities);

            $perPage = 25;
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $pageItems = $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values();

            $cumulativeRows = new LengthAwarePaginator(
                $pageItems,
                $sorted->count(),
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            $mitraIdsForHistory = $pageItems->pluck('mitra_id');
        } elseif ($period) {
            $query = SawResult::query()
                ->where('evaluation_period_id', $period->id)
                ->with('mitra');

            if ($request->filled('district')) {
                $query->whereHas('mitra', function ($q) use ($request) {
                    $q->where('district', $request->district);
                });
            }

            if ($request->filled('search')) {
                $search = $request->string('search')->trim();
                $query->whereHas('mitra', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            }

            if ($minActivities !== '') {
                $matchingMitraIds = $allYearSawResults
                    ->filter(fn ($group) => $this->matchesActivityCountFilter($group->count(), $minActivities))
                    ->keys()
                    ->all();

                if ($minActivities === '0') {
                    $query->whereNotIn('mitra_id', $allYearSawResults->keys()->all() ?: [0]);
                } else {
                    $query->whereIn('mitra_id', $matchingMitraIds ?: [0]);
                }
            }

            $sawResults = $query->orderBy('rank')->paginate(25)->withQueryString();
            $mitraIdsForHistory = $sawResults->pluck('mitra_id');
        }

        [$mitraHistories, $mitraNotesMap] = $this->buildMitraHistoriesAndNotes(
            $mitraIdsForHistory,
            $allYearSawResults,
            $selectedYear,
            $mode === 'period' ? $period?->id : null
        );

        $title = 'Perangkingan Akhir';

        return view('reports.index', compact(
            'title',
            'mode',
            'periods',
            'period',
            'years',
            'selectedYear',
            'minActivities',
            'sawResults',
            'cumulativeRows',
            'allYearSawResults',
            'mitraHistories',
            'mitraNotesMap',
            'settings',
            'districts'
        ));
    }

    public function print(EvaluationPeriod $period, Request $request): View
    {
        $sawResults = $this->filteredPeriodSawQuery($period, $request)->orderBy('rank')->get();

        $criteria = $period->criteria_snapshot
            ? collect($period->criteria_snapshot)
            : Criterion::query()->where('is_active', true)->orderBy('priority_rank')->get();

        $isCumulative = false;

        return view('reports.print', compact('isCumulative', 'period', 'sawResults', 'criteria'));
    }

    public function printCumulative(Request $request): View
    {
        $selectedYear = (string) $request->query('year', 'all');
        $minActivities = (string) $request->query('min_activities', '');
        $settings = SpkSetting::current();
        $cacheVer = SpkSetting::cacheVersion();

        $allYearSawResults = $this->getCachedYearSawResults($selectedYear, $cacheVer);
        $cumulativeRows = $this->buildCumulativeRows($request, $allYearSawResults, $settings, $minActivities);
        $criteria = Criterion::query()->where('is_active', true)->orderBy('priority_rank')->get();
        $isCumulative = true;
        $period = null;
        $sawResults = collect();

        return view('reports.print', compact(
            'isCumulative',
            'period',
            'sawResults',
            'cumulativeRows',
            'allYearSawResults',
            'selectedYear',
            'criteria'
        ));
    }

    public function exportCsv(EvaluationPeriod $period, Request $request): Response
    {
        $sawResults = $this->filteredPeriodSawQuery($period, $request)->orderBy('rank')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan_perangkingan_'.str($period->survey_name)->slug().'.csv"',
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Peringkat', 'NIK', 'Nama Mitra', 'Wilayah Tugas', 'Status Syarat Min', 'Catatan Evaluasi', 'Nilai Preferensi (V)', 'Rekomendasi']);

        foreach ($sawResults as $res) {
            fputcsv($handle, [
                $res->rank,
                $res->mitra->nik,
                $res->mitra->name,
                $res->mitra->district,
                $res->status === 'passed' ? 'Memenuhi Syarat' : 'Perlu Pembinaan',
                $res->notes ?: '-',
                number_format((float) $res->final_score, 3, ',', '.'),
                $res->recommendation,
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, $headers);
    }

    public function exportCumulativeCsv(Request $request): Response
    {
        $selectedYear = (string) $request->query('year', 'all');
        $minActivities = (string) $request->query('min_activities', '');
        $settings = SpkSetting::current();
        $cacheVer = SpkSetting::cacheVersion();

        $allYearSawResults = $this->getCachedYearSawResults($selectedYear, $cacheVer);
        $cumulativeRows = $this->buildCumulativeRows($request, $allYearSawResults, $settings, $minActivities);

        $yearSlug = $selectedYear === 'all' ? 'semua_tahun' : preg_replace('/[^0-9]/', '', $selectedYear);
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan_perangkingan_akumulatif_'.$yearSlug.'.csv"',
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Peringkat', 'NIK', 'Nama Mitra', 'Wilayah Tugas', 'Jumlah Kegiatan', 'Status Syarat Min', 'Catatan Evaluasi', 'Rata-rata Nilai V', 'Rekomendasi']);

        foreach ($cumulativeRows as $row) {
            $mitraNotes = $allYearSawResults->get($row->mitra_id, collect())
                ->filter(fn ($r) => filled($r->notes))
                ->map(fn ($r) => '['.$r->period_year.' '.$r->period_survey_name.'] '.trim((string) $r->notes))
                ->implode(' | ');

            $statusLabel = match ($row->status) {
                'na' => 'Belum Dinilai (N/A)',
                'failed_minimum' => 'Perlu Pembinaan ('.$row->failed_count.'x)',
                default => 'Memenuhi Syarat',
            };

            fputcsv($handle, [
                $row->rank ?? 'N/A',
                $row->mitra->nik,
                $row->mitra->name,
                $row->mitra->district,
                $row->activities_count,
                $statusLabel,
                $mitraNotes !== '' ? $mitraNotes : '-',
                $row->avg_final_score !== null ? number_format((float) $row->avg_final_score, 3, ',', '.') : 'N/A',
                $row->recommendation,
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, $headers);
    }

    protected function filteredPeriodSawQuery(EvaluationPeriod $period, Request $request)
    {
        $query = SawResult::query()
            ->where('evaluation_period_id', $period->id)
            ->with('mitra');

        if ($request->filled('district')) {
            $query->whereHas('mitra', fn ($q) => $q->where('district', $request->district));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->whereHas('mitra', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"));
        }

        $minActivities = (string) $request->query('min_activities', '');
        if ($minActivities !== '') {
            $yearKey = (string) $request->query('year', (string) $period->year);
            $allYearSawResults = $this->getCachedYearSawResults($yearKey, SpkSetting::cacheVersion());
            $matchingMitraIds = $allYearSawResults
                ->filter(fn ($group) => $this->matchesActivityCountFilter($group->count(), $minActivities))
                ->keys()
                ->all();

            if ($minActivities === '0') {
                $query->whereNotIn('mitra_id', $allYearSawResults->keys()->all() ?: [0]);
            } else {
                $query->whereIn('mitra_id', $matchingMitraIds ?: [0]);
            }
        }

        return $query;
    }

    protected function getCachedYearSawResults(string $selectedYear, int $cacheVer): Collection
    {
        // Hitung jumlah kegiatan per mitra pada tahun terpilih dengan cache array 30 menit (kompatibel Laravel 13 cache)
        $cachedSawRows = Cache::remember("spk:v{$cacheVer}:reports:saw:v3:{$selectedYear}", 1800, function () use ($selectedYear) {
            return DB::table('saw_results as sr')
                ->join('evaluation_periods as ep', 'ep.id', '=', 'sr.evaluation_period_id')
                ->when($selectedYear !== 'all', fn ($q) => $q->where('ep.year', (int) $selectedYear))
                ->get([
                    'sr.evaluation_period_id',
                    'sr.mitra_id',
                    'sr.final_score',
                    'sr.rank',
                    'sr.status',
                    'sr.recommendation',
                    'sr.notes',
                    'sr.failed_criteria_notes',
                    'ep.year as period_year',
                    'ep.survey_name as period_survey_name',
                    'ep.start_date as period_start_date',
                    'ep.end_date as period_end_date',
                ])
                ->map(function ($row) {
                    $failedNotes = $row->failed_criteria_notes ? json_decode((string) $row->failed_criteria_notes, true) : [];

                    return [
                        'evaluation_period_id' => (int) $row->evaluation_period_id,
                        'mitra_id' => (int) $row->mitra_id,
                        'final_score' => (float) $row->final_score,
                        'rank' => (int) $row->rank,
                        'status' => (string) $row->status,
                        'recommendation' => (string) $row->recommendation,
                        'notes' => $row->notes,
                        'failed_criteria_notes' => is_array($failedNotes) ? array_values($failedNotes) : [],
                        'period_year' => (int) $row->period_year,
                        'period_survey_name' => (string) $row->period_survey_name,
                        'period_start_date' => (string) $row->period_start_date,
                        'period_end_date' => (string) $row->period_end_date,
                    ];
                })
                ->all();
        });

        return collect($cachedSawRows)
            ->map(fn (array $row) => (object) $row)
            ->groupBy('mitra_id');
    }

    protected function buildCumulativeRows(
        Request $request,
        Collection $allYearSawResults,
        SpkSetting $settings,
        string $minActivities
    ): Collection {
        $mitrasQuery = Mitra::query()->orderBy('name');

        if ($request->filled('district')) {
            $mitrasQuery->where('district', $request->district);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $mitrasQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $rows = $mitrasQuery->get()->map(function (Mitra $mitra) use ($allYearSawResults, $settings) {
            $results = $allYearSawResults->get($mitra->id, collect());
            $activitiesCount = $results->count();
            $avgScore = $activitiesCount > 0 ? round((float) $results->avg('final_score'), 3) : null;
            $failedRows = $results->where('status', 'failed_minimum');
            $failedCount = $failedRows->count();
            $failedDetails = $failedRows
                ->sortByDesc(fn ($r) => $r->period_start_date ? Carbon::parse($r->period_start_date)->timestamp : 0)
                ->map(fn ($r) => [
                    'year' => $r->period_year,
                    'survey' => $r->period_survey_name ?: 'Kegiatan',
                    'notes' => is_array($r->failed_criteria_notes ?? null) ? $r->failed_criteria_notes : [],
                ])
                ->values()
                ->all();

            if ($activitiesCount === 0) {
                $status = 'na';
                $recommendation = 'Belum Dinilai';
            } elseif ($failedCount > 0) {
                $status = 'failed_minimum';
                $recommendation = 'Perlu Pembinaan';
            } elseif ($avgScore >= (float) $settings->excellent_cutoff) {
                $status = 'passed';
                $recommendation = 'Sangat Layak';
            } elseif ($avgScore >= (float) $settings->recommended_cutoff) {
                $status = 'passed';
                $recommendation = 'Layak';
            } else {
                $status = 'passed';
                $recommendation = 'Perlu Evaluasi';
            }

            return (object) [
                'mitra' => $mitra,
                'mitra_id' => $mitra->id,
                'activities_count' => $activitiesCount,
                'avg_final_score' => $avgScore,
                'failed_count' => $failedCount,
                'failed_details' => $failedDetails,
                'status' => $status,
                'recommendation' => $recommendation,
                'rank' => null,
            ];
        });

        if ($minActivities !== '') {
            $rows = $rows->filter(fn ($row) => $this->matchesActivityCountFilter($row->activities_count, $minActivities));
        }

        // Urutkan: mitra yang pernah dinilai didahulukan atas N/A; selanjutnya murni berdasar rata-rata Nilai V (tidak gugur)
        $sorted = $rows->sort(function ($a, $b) {
            $aHas = $a->activities_count > 0 ? 1 : 0;
            $bHas = $b->activities_count > 0 ? 1 : 0;
            if ($aHas !== $bHas) {
                return $bHas <=> $aHas;
            }

            if ($aHas === 0) {
                return strcasecmp($a->mitra->name, $b->mitra->name);
            }

            if ($a->avg_final_score !== $b->avg_final_score) {
                return $b->avg_final_score <=> $a->avg_final_score;
            }

            if ($a->activities_count !== $b->activities_count) {
                return $b->activities_count <=> $a->activities_count;
            }

            return strcasecmp($a->mitra->name, $b->mitra->name);
        })->values();

        $rankCounter = 1;
        $sorted->transform(function ($row) use (&$rankCounter) {
            if ($row->activities_count > 0) {
                $row->rank = $rankCounter++;
            }

            return $row;
        });

        return $sorted;
    }

    protected function matchesActivityCountFilter(int $count, string $filter): bool
    {
        return match ($filter) {
            '0' => $count === 0,
            'gt_0' => $count >= 1,
            'gte_3' => $count >= 3,
            'gt_5' => $count > 5,
            default => true,
        };
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    protected function buildMitraHistoriesAndNotes(
        Collection $mitraIds,
        Collection $allYearSawResults,
        string $selectedYear,
        ?int $focusPeriodId = null
    ): array {
        if ($mitraIds->isEmpty()) {
            return [[], []];
        }

        $periodIds = $mitraIds
            ->flatMap(fn ($id) => $allYearSawResults->get($id, collect())->pluck('evaluation_period_id'))
            ->unique()
            ->values();

        $evalsByMitraAndPeriod = $periodIds->isNotEmpty()
            ? Evaluation::query()
                ->whereIn('mitra_id', $mitraIds->all())
                ->whereIn('evaluation_period_id', $periodIds->all())
                ->with('criterion')
                ->get()
                ->groupBy(fn ($ev) => $ev->mitra_id.'_'.$ev->evaluation_period_id)
            : collect();

        $auditByMitraAndPeriod = $periodIds->isNotEmpty()
            ? DB::table('evaluation_period_mitra as epm')
                ->leftJoin('users as assessor', 'assessor.id', '=', 'epm.assessed_by')
                ->leftJoin('users as updater', 'updater.id', '=', 'epm.updated_by')
                ->whereIn('epm.mitra_id', $mitraIds->all())
                ->whereIn('epm.evaluation_period_id', $periodIds->all())
                ->get([
                    'epm.mitra_id',
                    'epm.evaluation_period_id',
                    'epm.assessed_at',
                    'epm.updated_at_score',
                    'assessor.name as assessed_by_name',
                    'updater.name as updated_by_name',
                ])
                ->keyBy(fn ($row) => $row->mitra_id.'_'.$row->evaluation_period_id)
            : collect();

        $mitrasMap = Mitra::query()
            ->whereIn('id', $mitraIds->all())
            ->get()
            ->keyBy('id');

        $histories = [];
        $notesMap = [];

        foreach ($mitraIds as $mId) {
            $mitra = $mitrasMap->get($mId);
            if (! $mitra) {
                continue;
            }

            $results = $allYearSawResults->get($mId, collect())
                ->sortByDesc(fn ($r) => $r->period_start_date ? Carbon::parse($r->period_start_date)->timestamp : 0)
                ->values();

            $items = $results->map(function (object $r) use ($evalsByMitraAndPeriod, $auditByMitraAndPeriod) {
                $evals = $evalsByMitraAndPeriod->get($r->mitra_id.'_'.$r->evaluation_period_id, collect());
                $audit = $auditByMitraAndPeriod->get($r->mitra_id.'_'.$r->evaluation_period_id);
                $dateRange = ($r->period_start_date && $r->period_end_date)
                    ? (Carbon::parse($r->period_start_date)->translatedFormat('d M Y').' – '.Carbon::parse($r->period_end_date)->translatedFormat('d M Y'))
                    : '—';

                return [
                    'period_id' => $r->evaluation_period_id,
                    'year' => $r->period_year,
                    'survey_name' => $r->period_survey_name ?: 'Kegiatan #'.$r->evaluation_period_id,
                    'date_range' => $dateRange,
                    'rank' => $r->rank,
                    'final_score' => number_format((float) $r->final_score, 3),
                    'status' => $r->status,
                    'recommendation' => $r->recommendation,
                    'notes' => $r->notes,
                    'assessed_by' => $audit?->assessed_by_name,
                    'assessed_at' => $audit?->assessed_at ? Carbon::parse($audit->assessed_at)->translatedFormat('d M Y H:i') : null,
                    'updated_by' => $audit?->updated_by_name,
                    'updated_at_score' => $audit?->updated_at_score ? Carbon::parse($audit->updated_at_score)->translatedFormat('d M Y H:i') : null,
                    'period_report_url' => route('reports.index', [
                        'mode' => 'period',
                        'year' => $r->period_year,
                        'period_id' => $r->evaluation_period_id,
                    ]),
                    'eval_url' => route('evaluations.index', ['period_id' => $r->evaluation_period_id]),
                    'matrix_url' => route('calculations.show', $r->evaluation_period_id),
                    'scores' => $evals->map(function (Evaluation $ev) {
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
                    })->values()->all(),
                ];
            })->all();

            $histories[$mId] = [
                'mitra_id' => $mitra->id,
                'mitra_name' => $mitra->name,
                'mitra_nik' => $mitra->nik,
                'mitra_district' => $mitra->district,
                'year_label' => $selectedYear === 'all' ? 'Semua Tahun' : 'Tahun '.$selectedYear,
                'activities_count' => $results->count(),
                'avg_score' => $results->isNotEmpty() ? number_format((float) $results->avg('final_score'), 3) : 'N/A',
                'items' => $items,
            ];

            // Gabungkan HANYA catatan non-kosong beserta label kegiatan asalnya
            $nonEmptyNotes = collect($items)
                ->when($focusPeriodId !== null, fn ($col) => $col->where('period_id', $focusPeriodId))
                ->filter(fn ($it) => trim((string) ($it['notes'] ?? '')) !== '')
                ->map(fn ($it) => [
                    'year' => $it['year'],
                    'survey_name' => $it['survey_name'],
                    'date_range' => $it['date_range'],
                    'notes' => $it['notes'],
                ])
                ->values()
                ->all();

            $notesMap[$mId] = [
                'mitra_name' => $mitra->name,
                'mitra_nik' => $mitra->nik,
                'mitra_district' => $mitra->district,
                'total_activities' => $focusPeriodId !== null ? 1 : $results->count(),
                'items' => $nonEmptyNotes,
            ];
        }

        return [$histories, $notesMap];
    }
}
