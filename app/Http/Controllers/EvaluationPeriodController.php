<?php

namespace App\Http\Controllers;

use App\Models\EvaluationPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EvaluationPeriodController extends Controller
{
    public function index(): View
    {
        $periods = EvaluationPeriod::query()
            ->withCount(['evaluations', 'sawResults'])
            ->latest('id')
            ->get();

        return view('periods.index', compact('periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'survey_name' => ['nullable', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:draft,open,closed'],
        ]);

        EvaluationPeriod::create($validated);

        return redirect()->route('periods.index')
            ->with('success', 'Periode penilaian "'.$validated['name'].'" berhasil dibuat.');
    }

    public function update(Request $request, EvaluationPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'survey_name' => ['nullable', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:draft,open,closed'],
        ]);

        $period->update($validated);

        return redirect()->route('periods.index')
            ->with('success', 'Periode penilaian "'.$period->name.'" berhasil diperbarui.');
    }

    public function toggleStatus(EvaluationPeriod $period): RedirectResponse
    {
        $newStatus = $period->status === 'open' ? 'closed' : 'open';
        $period->update(['status' => $newStatus]);

        return back()->with('success', "Status periode berhasil diubah menjadi {$newStatus}.");
    }

    public function destroy(EvaluationPeriod $period): RedirectResponse
    {
        $name = $period->name;
        $period->delete();

        return redirect()->route('periods.index')
            ->with('success', "Periode \"{$name}\" berhasil dihapus.");
    }
}
