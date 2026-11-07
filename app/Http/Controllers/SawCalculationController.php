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
        $periods = EvaluationPeriod::query()->latest('id')->get();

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
        $periods = EvaluationPeriod::query()->latest('id')->get();

        // Ambil hasil SAW yang sudah tersimpan
        $sawResults = $period->sawResults()->with('mitra')->orderBy('rank')->get();

        // Ambil raw matrix X
        $evaluations = Evaluation::query()
            ->where('evaluation_period_id', $period->id)
            ->with(['mitra', 'criterion'])
            ->get()
            ->groupBy('mitra_id');

        // Gunakan snapshot jika ada, atau master kriteria aktif
        $criteria = $period->criteria_snapshot
            ? collect($period->criteria_snapshot)
            : Criterion::query()->where('is_active', true)->orderBy('priority_rank')->get();

        // Hitung nilai Max & Min per kriteria untuk Matriks X
        $maxPerCriterion = [];
        $minPerCriterion = [];

        foreach ($criteria as $c) {
            $cid = is_array($c) ? $c['id'] : $c->id;
            $scores = $evaluations->map(fn ($group) => $group->where('criterion_id', $cid)->first()?->score)->filter();
            $maxPerCriterion[$cid] = $scores->max() ?: 0;
            $minPerCriterion[$cid] = $scores->min() ?: 0;
        }

        return view('calculations.show', compact(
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
