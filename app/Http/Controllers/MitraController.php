<?php

namespace App\Http\Controllers;

use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SpkSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MitraController extends Controller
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

        $selectedYear = (string) $request->query('year', 'all');
        $minActivities = (string) $request->query('min_activities', '');

        $periodFilter = function ($q) use ($selectedYear) {
            if ($selectedYear !== 'all') {
                $q->whereHas('evaluationPeriod', fn ($pq) => $pq->where('year', (int) $selectedYear));
            }
        };

        $query = Mitra::query()
            ->withCount(['sawResults' => $periodFilter])
            ->withAvg(['sawResults' => $periodFilter], 'final_score');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('id_sobat', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%");
            });
        }

        if ($request->filled('district')) {
            $query->where('district', $request->district);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($request->status === 'trashed') {
                $query->onlyTrashed();
            }
        }

        if ($minActivities !== '') {
            if ($minActivities === '0') {
                $query->whereDoesntHave('sawResults', $periodFilter);
            } elseif ($minActivities === 'gt_0') {
                $query->whereHas('sawResults', $periodFilter, '>=', 1);
            } elseif ($minActivities === 'gte_3') {
                $query->whereHas('sawResults', $periodFilter, '>=', 3);
            } elseif ($minActivities === 'gt_5') {
                $query->whereHas('sawResults', $periodFilter, '>', 5);
            }
        }

        $mitras = $query->latest('id')->paginate(20)->withQueryString();

        // Muat histori survei untuk modal pop-up pada mitra yang tampil
        $mitras->load([
            'sawResults' => function ($q) use ($selectedYear) {
                $q->with('evaluationPeriod');
                if ($selectedYear !== 'all') {
                    $q->whereHas('evaluationPeriod', fn ($pq) => $pq->where('year', (int) $selectedYear));
                }
                $q->orderByDesc('calculated_at');
            },
            'evaluations.criterion',
        ]);

        $mitraHistories = [];
        foreach ($mitras as $m) {
            $evalsByPeriod = $m->evaluations->groupBy('evaluation_period_id');
            $items = $m->sawResults->map(function ($r) use ($evalsByPeriod) {
                $p = $r->evaluationPeriod;
                $evals = $evalsByPeriod->get($r->evaluation_period_id, collect());

                return [
                    'period_id' => $r->evaluation_period_id,
                    'year' => $p?->year,
                    'survey_name' => $p?->survey_name ?? 'Kegiatan #'.$r->evaluation_period_id,
                    'date_range' => $p ? ($p->start_date->translatedFormat('d M Y').' – '.$p->end_date->translatedFormat('d M Y')) : '—',
                    'rank' => $r->rank,
                    'final_score' => number_format((float) $r->final_score, 3),
                    'status' => $r->status,
                    'recommendation' => $r->recommendation,
                    'notes' => $r->notes,
                    'eval_url' => route('evaluations.index', ['period_id' => $r->evaluation_period_id]),
                    'matrix_url' => route('calculations.show', $r->evaluation_period_id),
                    'scores' => $evals->map(function ($ev) {
                        $c = $ev->criterion;
                        $min = $c && $c->min_score !== null ? (float) $c->min_score : 60.0;
                        $score = (float) $ev->score;
                        $isFail = $c && (($c->attribute === 'benefit' && $score < $min) || ($c->attribute === 'cost' && $score > $min));

                        return [
                            'name' => $c?->name ?? 'Kriteria',
                            'score' => $score,
                            'is_fail' => $isFail,
                        ];
                    })->values()->all(),
                ];
            })->values()->all();

            $mitraHistories[$m->id] = [
                'mitra_name' => $m->name,
                'mitra_nik' => $m->nik,
                'mitra_district' => $m->district,
                'year_label' => $selectedYear === 'all' ? 'Semua Tahun' : 'Tahun '.$selectedYear,
                'activities_count' => $m->sawResults->count(),
                'avg_score' => $m->sawResults->isNotEmpty() ? number_format((float) $m->sawResults->avg('final_score'), 3) : 'N/A',
                'items' => $items,
            ];
        }

        $districts = Mitra::query()->whereNotNull('district')->distinct()->pluck('district')->sort()->values();
        $totalActive = Mitra::query()->where('is_active', true)->count();
        $totalAll = Mitra::query()->count();
        $title = 'Mitra Statistik';

        return view('mitras.index', compact(
            'title',
            'mitras',
            'districts',
            'totalActive',
            'totalAll',
            'years',
            'selectedYear',
            'minActivities',
            'mitraHistories'
        ));
    }

    public function show(Mitra $mitra): View
    {
        $mitra->load([
            'sawResults' => function ($q) {
                $q->with('evaluationPeriod')->orderByDesc('calculated_at');
            },
            'evaluations.criterion',
            'evaluations.evaluationPeriod',
        ]);

        $evaluationsByPeriod = $mitra->evaluations->groupBy('evaluation_period_id');
        $periodsCount = $mitra->sawResults->count();
        $avgScore = $periodsCount > 0 ? round((float) $mitra->sawResults->avg('final_score'), 3) : null;
        $passedCount = $mitra->sawResults->where('status', 'passed')->count();

        return view('mitras.show', compact('mitra', 'evaluationsByPeriod', 'periodsCount', 'avgScore', 'passedCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'unique:mitras,nik'],
            'id_sobat' => ['nullable', 'string', 'max:50', 'unique:mitras,id_sobat'],
            'email' => ['nullable', 'email', 'max:150', 'unique:mitras,email'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['id_sobat'] = ! empty($validated['id_sobat']) ? trim($validated['id_sobat']) : null;
        $validated['email'] = ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null;
        $validated['is_active'] = $request->boolean('is_active');

        Mitra::create($validated);
        SpkSetting::bumpCacheVersion();

        return redirect()->route('mitras.index')
            ->with('success', 'Data Mitra Statistik "'.$validated['name'].'" berhasil ditambahkan.');
    }

    public function update(Request $request, Mitra $mitra): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'unique:mitras,nik,'.$mitra->id],
            'id_sobat' => ['nullable', 'string', 'max:50', 'unique:mitras,id_sobat,'.$mitra->id],
            'email' => ['nullable', 'email', 'max:150', 'unique:mitras,email,'.$mitra->id],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['id_sobat'] = ! empty($validated['id_sobat']) ? trim($validated['id_sobat']) : null;
        $validated['email'] = ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null;
        $validated['is_active'] = $request->boolean('is_active');

        $mitra->update($validated);
        SpkSetting::bumpCacheVersion();

        if ($request->input('redirect_to') === 'show') {
            return redirect()->route('mitras.show', $mitra)
                ->with('success', 'Data Mitra Statistik "'.$mitra->name.'" berhasil diperbarui.');
        }

        return redirect()->route('mitras.index')
            ->with('success', 'Data Mitra Statistik "'.$mitra->name.'" berhasil diperbarui.');
    }

    public function toggleStatus(Mitra $mitra): RedirectResponse
    {
        $mitra->update([
            'is_active' => ! $mitra->is_active,
        ]);
        SpkSetting::bumpCacheVersion();

        $status = $mitra->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status mitra \"{$mitra->name}\" berhasil {$status}.");
    }

    public function destroy(Mitra $mitra): RedirectResponse
    {
        $name = $mitra->name;
        $mitra->delete();
        SpkSetting::bumpCacheVersion();

        return redirect()->route('mitras.index')
            ->with('success', "Mitra \"{$name}\" berhasil dinonaktifkan (soft delete). Riwayat nilai tetap aman.");
    }

    public function restore(int $id): RedirectResponse
    {
        $mitra = Mitra::onlyTrashed()->findOrFail($id);
        $mitra->restore();
        SpkSetting::bumpCacheVersion();

        return redirect()->route('mitras.index')
            ->with('success', "Data mitra \"{$mitra->name}\" berhasil dipulihkan.");
    }

    public function downloadTemplate(): Response
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_mitra_bps.csv"',
        ];

        $columns = ['nik', 'id_sobat', 'email', 'name', 'phone', 'district', 'address'];
        $exampleRow = ['3329090000000001', 'SOBAT-3329-0001', 'ahmad.dahlan@sobat.bps.go.id', 'Ahmad Dahlan', '081234567890', 'Kecamatan Brebes', 'Jl. Jenderal Sudirman No. 1'];

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, $columns);
        fputcsv($handle, $exampleRow);
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, $headers);
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (! $header || count($header) < 4) {
            return back()->with('error', 'Format template CSV tidak sesuai. Pastikan memiliki kolom nik, name, phone, district.');
        }

        $headerMap = [];
        foreach ($header as $idx => $col) {
            $headerMap[strtolower(trim((string) $col))] = $idx;
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row))) {
                continue;
            }

            $hasNamedCols = isset($headerMap['name']) && isset($headerMap['district']);
            if ($hasNamedCols) {
                $nik = trim((string) ($row[$headerMap['nik'] ?? -1] ?? ''));
                $idSobat = trim((string) ($row[$headerMap['id_sobat'] ?? -1] ?? ''));
                $email = strtolower(trim((string) ($row[$headerMap['email'] ?? -1] ?? '')));
                $name = trim((string) ($row[$headerMap['name']] ?? ''));
                $phone = trim((string) ($row[$headerMap['phone'] ?? -1] ?? ''));
                $district = trim((string) ($row[$headerMap['district']] ?? ''));
                $address = trim((string) ($row[$headerMap['address'] ?? -1] ?? ''));
            } else {
                $nik = trim($row[0] ?? '');
                $idSobat = '';
                $email = '';
                $name = trim($row[1] ?? '');
                $phone = trim($row[2] ?? '');
                $district = trim($row[3] ?? '');
                $address = trim($row[4] ?? '');
            }

            if (strlen($nik) !== 16 || empty($name) || empty($district)) {
                $skipped++;

                continue;
            }

            Mitra::updateOrCreate(
                ['nik' => $nik],
                [
                    'id_sobat' => $idSobat !== '' ? $idSobat : null,
                    'email' => $email !== '' ? $email : null,
                    'name' => $name,
                    'phone' => $phone ?: null,
                    'district' => $district,
                    'address' => $address ?: null,
                    'is_active' => true,
                ]
            );

            $imported++;
        }

        fclose($handle);
        SpkSetting::bumpCacheVersion();

        return redirect()->route('mitras.index')
            ->with('success', "Berhasil mengimpor {$imported} data Mitra Statistik. ({$skipped} baris dilewati karena format tidak sesuai)");
    }
}
