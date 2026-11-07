<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $periods = EvaluationPeriod::query()->latest('id')->get();
        $activePeriodId = $request->query('period_id', $periods->where('status', 'open')->first()?->id ?? $periods->first()?->id);

        $period = $activePeriodId ? EvaluationPeriod::find($activePeriodId) : null;
        $sawResults = collect();
        $districts = collect();

        if ($period) {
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

            $sawResults = $query->orderBy('rank')->paginate(25)->withQueryString();

            $districts = Mitra::query()->whereNotNull('district')->distinct()->pluck('district')->sort()->values();
        }

        return view('reports.index', compact('periods', 'period', 'sawResults', 'districts'));
    }

    public function print(EvaluationPeriod $period, Request $request): View
    {
        $query = SawResult::query()
            ->where('evaluation_period_id', $period->id)
            ->with('mitra');

        if ($request->filled('district')) {
            $query->whereHas('mitra', function ($q) use ($request) {
                $q->where('district', $request->district);
            });
        }

        $sawResults = $query->orderBy('rank')->get();

        $criteria = $period->criteria_snapshot
            ? collect($period->criteria_snapshot)
            : Criterion::query()->where('is_active', true)->orderBy('priority_rank')->get();

        return view('reports.print', compact('period', 'sawResults', 'criteria'));
    }

    public function exportCsv(EvaluationPeriod $period): Response
    {
        $sawResults = SawResult::query()
            ->where('evaluation_period_id', $period->id)
            ->with('mitra')
            ->orderBy('rank')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan_perangkingan_'.str($period->name)->slug().'.csv"',
        ];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Peringkat', 'NIK', 'Nama Mitra', 'Wilayah Tugas', 'Nilai Preferensi (V)', 'Rekomendasi']);

        foreach ($sawResults as $res) {
            fputcsv($handle, [
                $res->rank,
                $res->mitra->nik,
                $res->mitra->name,
                $res->mitra->district,
                number_format((float) $res->final_score, 3, ',', '.'),
                $res->recommendation,
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, $headers);
    }
}
