<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Services\SawCalculationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SawCalculationController extends Controller
{
    public function __construct(
        protected SawCalculationService $sawService
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $periods = EvaluationPeriod::query()->orderByDesc('year')->latest('id')->get();

        if ($periods->isEmpty()) {
            return redirect()->route('periods.index')
                ->with('error', 'Silakan buat periode penilaian terlebih dahulu.');
        }

        $activePeriodId = $request->query('period_id', $periods->where('status', 'open')->first()?->id ?? $periods->first()->id);
        $period = EvaluationPeriod::findOrFail($activePeriodId);

        return $this->show($period);
    }

    public function show(EvaluationPeriod $period): View
    {
        $periods = EvaluationPeriod::query()->orderByDesc('year')->latest('id')->get();

        // Ambil hasil SAW yang sudah tersimpan
        $sawResults = $period->sawResults()->with('mitra')->orderBy('rank')->get();

        // Ambil raw matrix X (di-key berdasarkan mitra_id, lalu criterion_id agar sesuai dengan akses di view)
        $evaluations = Evaluation::query()
            ->where('evaluation_period_id', $period->id)
            ->with(['mitra', 'criterion'])
            ->get()
            ->groupBy('mitra_id')
            ->map(fn ($group) => $group->keyBy('criterion_id'));

        // Gunakan snapshot jika ada, atau master kriteria aktif
        $criteria = $period->criteria_snapshot
            ? collect($period->criteria_snapshot)
            : Criterion::query()->where('is_active', true)->orderBy('priority_rank')->get();

        // Hitung nilai Max & Min per kriteria untuk Matriks X dari mitra yang masuk perhitungan SAW
        $maxPerCriterion = [];
        $minPerCriterion = [];
        $evaluatedMitraIds = $sawResults->isNotEmpty()
            ? $sawResults->pluck('mitra_id')
            : $evaluations->keys();

        foreach ($criteria as $c) {
            $cid = is_array($c) ? $c['id'] : $c->id;
            $scores = $evaluatedMitraIds
                ->map(fn ($mitraId) => $evaluations->get($mitraId)?->get($cid)?->score)
                ->filter(fn ($score) => $score !== null);

            $maxPerCriterion[$cid] = $scores->max() ?? 0;
            $minPerCriterion[$cid] = $scores->min() ?? 0;
        }

        $title = 'Matriks SAW';

        return view('calculations.show', compact(
            'title',
            'periods',
            'period',
            'sawResults',
            'evaluations',
            'criteria',
            'maxPerCriterion',
            'minPerCriterion'
        ));
    }

    public function process(EvaluationPeriod $period): RedirectResponse
    {
        try {
            $calculation = $this->sawService->calculateForPeriod($period);

            return redirect()->route('calculations.show', $period)
                ->with('success', "Perhitungan SAW berhasil diselesaikan dalam {$calculation['execution_time']} detik untuk ".count($calculation['results']).' mitra.');
        } catch (Exception $e) {
            return back()->with('error', 'Gagal memproses perhitungan: '.$e->getMessage());
        }
    }
}
