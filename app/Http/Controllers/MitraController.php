<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MitraController extends Controller
{
    public function index(Request $request): View
    {
        $query = Mitra::query()
            ->withCount('sawResults')
            ->withAvg('sawResults', 'final_score');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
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

        $mitras = $query->latest('id')->paginate(20)->withQueryString();

        $districts = Mitra::query()->whereNotNull('district')->distinct()->pluck('district')->sort()->values();
        $totalActive = Mitra::query()->where('is_active', true)->count();
        $totalAll = Mitra::query()->count();

        return view('mitras.index', compact('mitras', 'districts', 'totalActive', 'totalAll'));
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

    public function create(): View
    {
        return view('mitras.form', [
            'mitra' => new Mitra(['is_active' => true]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'unique:mitras,nik'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Mitra::create($validated);

        return redirect()->route('mitras.index')
            ->with('success', 'Data Mitra Statistik "'.$validated['name'].'" berhasil ditambahkan.');
    }

    public function edit(Mitra $mitra): View
    {
        return view('mitras.form', [
            'mitra' => $mitra,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Mitra $mitra): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'size:16', 'unique:mitras,nik,'.$mitra->id],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $mitra->update($validated);

        return redirect()->route('mitras.index')
            ->with('success', 'Data Mitra Statistik "'.$mitra->name.'" berhasil diperbarui.');
    }

    public function toggleStatus(Mitra $mitra): RedirectResponse
    {
        $mitra->update([
            'is_active' => ! $mitra->is_active,
        ]);

        $status = $mitra->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status mitra \"{$mitra->name}\" berhasil {$status}.");
    }

    public function destroy(Mitra $mitra): RedirectResponse
    {
        $name = $mitra->name;
        $mitra->delete();

        return redirect()->route('mitras.index')
            ->with('success', "Mitra \"{$name}\" berhasil dinonaktifkan (soft delete). Riwayat nilai tetap aman.");
    }

    public function restore(int $id): RedirectResponse
    {
        $mitra = Mitra::onlyTrashed()->findOrFail($id);
        $mitra->restore();

        return redirect()->route('mitras.index')
            ->with('success', "Data mitra \"{$mitra->name}\" berhasil dipulihkan.");
    }

    public function downloadTemplate(): Response
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_mitra_bps.csv"',
        ];

        $columns = ['nik', 'name', 'phone', 'district', 'address'];
        $exampleRow = ['3201010000000001', 'Ahmad Dahlan', '081234567890', 'Kecamatan Cibinong', 'Jl. Tegar Beriman No. 1'];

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

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row))) {
                continue;
            }

            $nik = trim($row[0] ?? '');
            $name = trim($row[1] ?? '');
            $phone = trim($row[2] ?? '');
            $district = trim($row[3] ?? '');
            $address = trim($row[4] ?? '');

            if (strlen($nik) !== 16 || empty($name) || empty($district)) {
                $skipped++;

                continue;
            }

            Mitra::updateOrCreate(
                ['nik' => $nik],
                [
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

        return redirect()->route('mitras.index')
            ->with('success', "Berhasil mengimpor {$imported} data Mitra Statistik. ({$skipped} baris dilewati karena format tidak sesuai)");
    }
}
