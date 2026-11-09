<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\SubCriterion;
use App\Services\RocWeightService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CriterionController extends Controller
{
    public function __construct(
        protected RocWeightService $rocService
    ) {}

    public function index(): View
    {
        $criteria = Criterion::query()
            ->with('subCriteria')
            ->orderBy('is_active', 'desc')
            ->orderBy('priority_rank')
            ->orderBy('id')
            ->get();

        $activeCriteria = $criteria->where('is_active', true);
        $totalActiveWeight = (float) $activeCriteria->sum('weight');

        return view('criteria.index', compact('criteria', 'activeCriteria', 'totalActiveWeight'));
    }

    public function create(): View
    {
        $activeCount = Criterion::query()->where('is_active', true)->count();
        $nextPriority = $activeCount + 1;

        return view('criteria.form', [
            'criterion' => new Criterion([
                'priority_rank' => $nextPriority,
                'attribute' => 'benefit',
                'is_active' => true,
            ]),
            'isEdit' => false,
            'maxPriority' => $nextPriority,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'priority_rank' => ['required', 'integer', 'min:1'],
            'attribute' => ['required', 'in:benefit,cost'],
            'min_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        // Geser prioritas kriteria lain jika disisipkan di tengah
        if ($validated['is_active']) {
            Criterion::query()
                ->where('is_active', true)
                ->where('priority_rank', '>=', $validated['priority_rank'])
                ->increment('priority_rank');
        }

        Criterion::create($validated);

        $this->rocService->recalculateActiveWeights();

        return redirect()->route('criteria.index')
            ->with('success', 'Kriteria "'.$validated['name'].'" berhasil ditambahkan dan bobot ROC otomatis dihitung ulang.');
    }

    public function edit(Criterion $criterion): View
    {
        $activeCount = Criterion::query()->where('is_active', true)->count();

        return view('criteria.form', [
            'criterion' => $criterion,
            'isEdit' => true,
            'maxPriority' => max($activeCount, 1),
        ]);
    }

    public function update(Request $request, Criterion $criterion): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'priority_rank' => ['required', 'integer', 'min:1'],
            'attribute' => ['required', 'in:benefit,cost'],
            'min_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $criterion->update($validated);

        $this->rocService->recalculateActiveWeights();

        return redirect()->route('criteria.index')
            ->with('success', 'Kriteria "'.$criterion->name.'" berhasil diperbarui dan bobot ROC otomatis disesuaikan.');
    }

    public function toggleStatus(Criterion $criterion): RedirectResponse
    {
        $criterion->update([
            'is_active' => ! $criterion->is_active,
        ]);

        $this->rocService->recalculateActiveWeights();

        $statusText = $criterion->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Kriteria \"{$criterion->name}\" berhasil {$statusText}.");
    }

    public function moveUp(Criterion $criterion): RedirectResponse
    {
        if ($criterion->priority_rank <= 1 || ! $criterion->is_active) {
            return back();
        }

        $previous = Criterion::query()
            ->where('is_active', true)
            ->where('priority_rank', $criterion->priority_rank - 1)
            ->first();

        if ($previous) {
            $previous->update(['priority_rank' => $criterion->priority_rank]);
            $criterion->update(['priority_rank' => $criterion->priority_rank - 1]);
            $this->rocService->recalculateActiveWeights();
        }

        return back()->with('success', "Prioritas kriteria \"{$criterion->name}\" berhasil dinaikkan.");
    }

    public function moveDown(Criterion $criterion): RedirectResponse
    {
        if (! $criterion->is_active) {
            return back();
        }

        $next = Criterion::query()
            ->where('is_active', true)
            ->where('priority_rank', $criterion->priority_rank + 1)
            ->first();

        if ($next) {
            $next->update(['priority_rank' => $criterion->priority_rank]);
            $criterion->update(['priority_rank' => $criterion->priority_rank + 1]);
            $this->rocService->recalculateActiveWeights();
        }

        return back()->with('success', "Prioritas kriteria \"{$criterion->name}\" berhasil diturunkan.");
    }

    public function destroy(Criterion $criterion): RedirectResponse
    {
        $name = $criterion->name;
        $criterion->delete();

        $this->rocService->recalculateActiveWeights();

        return redirect()->route('criteria.index')
            ->with('success', "Kriteria \"{$name}\" berhasil dihapus.");
    }

    public function storeSubCriterion(Request $request, Criterion $criterion): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'value' => ['required', 'numeric', 'min:0.01'],
        ]);

        $criterion->subCriteria()->create($validated);

        return back()->with('success', 'Panduan sub-kriteria berhasil ditambahkan.');
    }

    public function destroySubCriterion(SubCriterion $subCriterion): RedirectResponse
    {
        $subCriterion->delete();

        return back()->with('success', 'Panduan sub-kriteria berhasil dihapus.');
    }
}
