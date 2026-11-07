<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $periods = EvaluationPeriod::query()->latest('id')->get();

        if ($periods->isEmpty()) {
            return redirect()->route('periods.index')
                ->with('error', 'Silakan buat Periode Penilaian terlebih dahulu sebelum menginput nilai.');
        }

        $activePeriodId = $request->query('period_id', $periods->where('status', 'open')->first()?->id ?? $periods->first()->id);
        $period = EvaluationPeriod::findOrFail($activePeriodId);

        $criteria = Criterion::query()
            ->where('is_active', true)
            ->orderBy('priority_rank')
            ->orderBy('id')
            ->get();

        $query = Mitra::query()->where('is_active', true);

        if ($request->filled('district')) {
            $query->where('district', $request->district);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $mitras = $query->orderBy('name')->paginate(30)->withQueryString();

        // Ambil nilai yang sudah tersimpan untuk periode ini
        $evaluations = Evaluation::query()
            ->where('evaluation_period_id', $period->id)
            ->get()
            ->groupBy('mitra_id')
            ->map(fn ($group) => $group->keyBy('criterion_id'));

        $districts = Mitra::query()->whereNotNull('district')->distinct()->pluck('district')->sort()->values();

        // Hitung statistik kelengkapan nilai
        $totalMitras = Mitra::query()->where('is_active', true)->count();
        $mitraWithCompleteScores = Evaluation::query()
            ->where('evaluation_period_id', $period->id)
            ->select('mitra_id')
            ->groupBy('mitra_id')
            ->havingRaw('count(distinct criterion_id) >= ?', [max($criteria->count(), 1)])
            ->count();

        return view('evaluations.index', compact(
            'periods',
            'period',
            'criteria',
            'mitras',
            'evaluations',
            'districts',
            'totalMitras',
            'mitraWithCompleteScores'
        ));
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $periodId = $request->input('evaluation_period_id');
        $period = EvaluationPeriod::findOrFail($periodId);

        $scoresData = $request->input('scores', []);

        if (empty($scoresData)) {
            return back()->with('error', 'Tidak ada data nilai yang dikirim.');
        }

        $records = [];
        $now = now();
        $savedCount = 0;

        foreach ($scoresData as $mitraId => $criteriaScores) {
            foreach ($criteriaScores as $criterionId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }

                $scoreVal = (float) $score;
                if ($scoreVal <= 0) {
                    return back()->with('error', 'Seluruh nilai penilaian wajib lebih besar dari 0 (minimal 1) untuk mencegah error matematis.');
                }

                $records[] = [
                    'evaluation_period_id' => $period->id,
                    'mitra_id' => (int) $mitraId,
                    'criterion_id' => (int) $criterionId,
                    'score' => $scoreVal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $savedCount++;
            }
        }

        if (! empty($records)) {
            DB::transaction(function () use ($records) {
                Evaluation::upsert(
                    $records,
                    ['evaluation_period_id', 'mitra_id', 'criterion_id'],
                    ['score', 'updated_at']
                );
            });
        }

        return back()->with('success', "Berhasil menyimpan {$savedCount} entri penilaian mitra.");
    }

    public function downloadTemplate(EvaluationPeriod $period): Response
    {
        $criteria = Criterion::query()->where('is_active', true)->orderBy('priority_rank')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_nilai_'.str($period->name)->slug().'.csv"',
        ];

        $columns = ['nik', 'nama'];
        foreach ($criteria as $c) {
            $columns[] = 'kriteria_'.$c->id.'_'.str($c->name)->slug('_');
        }

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $columns);

        $mitras = Mitra::query()->where('is_active', true)->limit(10)->get();
        foreach ($mitras as $mitra) {
            $row = [$mitra->nik, $mitra->name];
            foreach ($criteria as $c) {
                $row[] = '85';
            }
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, $headers);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'evaluation_period_id' => ['required', 'exists:evaluation_periods,id'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $period = EvaluationPeriod::findOrFail($request->evaluation_period_id);
        $criteria = Criterion::query()->where('is_active', true)->orderBy('priority_rank')->get();

        if ($criteria->isEmpty()) {
            return back()->with('error', 'Tidak ada kriteria aktif.');
        }

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (! $header || count($header) < 3) {
            return back()->with('error', 'Format CSV tidak valid.');
        }

        // Map column index to criterion_id
        $colToCriterionMap = [];
        foreach ($header as $colIdx => $colName) {
            if ($colIdx < 2) {
                continue;
            }
            if (preg_match('/kriteria_(\d+)/i', $colName, $matches)) {
                $colToCriterionMap[$colIdx] = (int) $matches[1];
            } else {
                // Default urutkan sesuai posisi kriteria aktif
                $criteriaIndex = $colIdx - 2;
                if (isset($criteria[$criteriaIndex])) {
                    $colToCriterionMap[$colIdx] = $criteria[$criteriaIndex]->id;
                }
            }
        }

        $records = [];
        $now = now();
        $importedRows = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row))) {
                continue;
            }

            $nik = trim($row[0] ?? '');
            $mitra = Mitra::where('nik', $nik)->first();

            if (! $mitra) {
                continue;
            }

            foreach ($colToCriterionMap as $colIdx => $criterionId) {
                $score = trim($row[$colIdx] ?? '');
                if ($score === '' || ! is_numeric($score) || (float) $score <= 0) {
                    continue;
                }

                $records[] = [
                    'evaluation_period_id' => $period->id,
                    'mitra_id' => $mitra->id,
                    'criterion_id' => $criterionId,
                    'score' => (float) $score,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $importedRows++;
        }

        fclose($handle);

        if (! empty($records)) {
            DB::transaction(function () use ($records) {
                Evaluation::upsert(
                    $records,
                    ['evaluation_period_id', 'mitra_id', 'criterion_id'],
                    ['score', 'updated_at']
                );
            });
        }

        return back()->with('success', "Berhasil mengimpor nilai untuk {$importedRows} mitra.");
    }
}
