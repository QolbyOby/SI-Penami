<?php

namespace App\Http\Controllers;

use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SpkSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EvaluationPeriodController extends Controller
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

        $selectedYear = $request->query('year', 'all');

        $periods = EvaluationPeriod::query()
            ->with([
                'assignedMitras:id,name,district',
                'sawResults:id,evaluation_period_id,mitra_id',
            ])
            ->withCount(['evaluations', 'sawResults', 'assignedMitras'])
            ->when($selectedYear !== 'all', fn ($q) => $q->where('year', (int) $selectedYear))
            ->orderByDesc('year')
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        $masterMitras = Mitra::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'district']);

        $overlapsByPeriod = $this->detectScheduleOverlaps($periods);

        $timelineYear = $selectedYear !== 'all'
            ? (int) $selectedYear
            : (int) ($years->first() ?? date('Y'));

        $timelinePeriods = $this->buildTimelineBars(
            $periods->where('year', $timelineYear)->values(),
            $timelineYear,
            $overlapsByPeriod
        );

        $title = 'Periode & Kalender Kegiatan';

        return view('periods.index', compact(
            'title',
            'periods',
            'years',
            'selectedYear',
            'timelineYear',
            'timelinePeriods',
            'masterMitras',
            'overlapsByPeriod'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'survey_name' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:draft,open,closed'],
            'mitra_ids' => ['nullable', 'array'],
            'mitra_ids.*' => ['integer', 'exists:mitras,id'],
        ]);

        $validated['year'] = ! empty($validated['year'])
            ? (int) $validated['year']
            : Carbon::parse($validated['start_date'])->year;

        $this->assertDatesMatchYear($validated['year'], $validated['start_date'], $validated['end_date']);

        $mitraIds = $validated['mitra_ids'] ?? [];
        unset($validated['mitra_ids']);

        $period = EvaluationPeriod::create($validated);

        if (! empty($mitraIds)) {
            $this->syncAssignedMitrasPreservingNotes($period, $mitraIds);
        }

        SpkSetting::bumpCacheVersion();

        return redirect()->route('periods.index')
            ->with('success', 'Kegiatan "'.$validated['survey_name'].'" berhasil dibuat.');
    }

    public function update(Request $request, EvaluationPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'survey_name' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:draft,open,closed'],
            'mitra_ids' => ['nullable', 'array'],
            'mitra_ids.*' => ['integer', 'exists:mitras,id'],
        ]);

        $validated['year'] = ! empty($validated['year'])
            ? (int) $validated['year']
            : Carbon::parse($validated['start_date'])->year;

        $this->assertDatesMatchYear($validated['year'], $validated['start_date'], $validated['end_date']);

        $mitraIds = $validated['mitra_ids'] ?? [];
        unset($validated['mitra_ids']);

        $period->update($validated);

        if ($request->boolean('sync_mitras') || $request->has('mitra_ids')) {
            $this->syncAssignedMitrasPreservingNotes($period, $mitraIds);
        }

        SpkSetting::bumpCacheVersion();

        return redirect()->route('periods.index')
            ->with('success', 'Kegiatan "'.$period->survey_name.'" berhasil diperbarui.');
    }

    public function assignMitras(Request $request, EvaluationPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'mitra_ids' => ['nullable', 'array'],
            'mitra_ids.*' => ['integer', 'exists:mitras,id'],
        ]);

        $mitraIds = $validated['mitra_ids'] ?? [];
        $this->syncAssignedMitrasPreservingNotes($period, $mitraIds);
        SpkSetting::bumpCacheVersion();

        $countText = count($mitraIds) > 0
            ? count($mitraIds).' mitra terpilih dari Master Data'
            : 'mengikuti seluruh mitra aktif Master Data';

        return back()->with('success', "Daftar peserta untuk kegiatan \"{$period->survey_name}\" diperbarui ({$countText}).");
    }

    public function toggleStatus(EvaluationPeriod $period): RedirectResponse
    {
        $newStatus = $period->status === 'open' ? 'closed' : 'open';
        $period->update(['status' => $newStatus]);
        SpkSetting::bumpCacheVersion();

        $label = $newStatus === 'open' ? 'Aktif' : 'Ditutup';

        return back()->with('success', "Status kegiatan \"{$period->survey_name}\" berhasil diubah menjadi {$label}.");
    }

    public function destroy(EvaluationPeriod $period): RedirectResponse
    {
        $name = $period->survey_name;
        $period->delete();
        SpkSetting::bumpCacheVersion();

        return redirect()->route('periods.index')
            ->with('success', "Kegiatan \"{$name}\" berhasil dihapus.");
    }

    protected function syncAssignedMitrasPreservingNotes(EvaluationPeriod $period, array $mitraIds): void
    {
        $mitraIds = array_values(array_unique(array_map('intval', $mitraIds)));

        $existingNotes = DB::table('evaluation_period_mitra')
            ->where('evaluation_period_id', $period->id)
            ->pluck('notes', 'mitra_id');

        DB::transaction(function () use ($period, $mitraIds, $existingNotes) {
            $period->update(['restrict_mitras' => count($mitraIds) > 0]);

            // Reset status assignment pada peserta sebelumnya: hapus yg catatan kosong, sisanya tandai is_assigned = false
            DB::table('evaluation_period_mitra')
                ->where('evaluation_period_id', $period->id)
                ->whereNotIn('mitra_id', $mitraIds ?: [0])
                ->whereNull('notes')
                ->delete();

            DB::table('evaluation_period_mitra')
                ->where('evaluation_period_id', $period->id)
                ->whereNotIn('mitra_id', $mitraIds ?: [0])
                ->update(['is_assigned' => false, 'updated_at' => now()]);

            if (! empty($mitraIds)) {
                $now = now();
                $rows = [];
                foreach ($mitraIds as $id) {
                    $rows[] = [
                        'evaluation_period_id' => $period->id,
                        'mitra_id' => $id,
                        'is_assigned' => true,
                        'notes' => $existingNotes[$id] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('evaluation_period_mitra')->upsert(
                    $rows,
                    ['evaluation_period_id', 'mitra_id'],
                    ['is_assigned', 'notes', 'updated_at']
                );
            }
        });
    }

    protected function detectScheduleOverlaps($periods): array
    {
        $overlaps = [];

        foreach ($periods as $p1) {
            $overlaps[$p1->id] = [];
            $p1Mitras = $p1->assignedMitras->keyBy('id');

            foreach ($periods as $p2) {
                if ($p1->id === $p2->id || (int) $p1->year !== (int) $p2->year) {
                    continue;
                }

                if ($p1->start_date <= $p2->end_date && $p2->start_date <= $p1->end_date) {
                    $overlapStart = $p1->start_date->gt($p2->start_date) ? $p1->start_date : $p2->start_date;
                    $overlapEnd = $p1->end_date->lt($p2->end_date) ? $p1->end_date : $p2->end_date;

                    $p2MitraIds = $p2->assignedMitras->pluck('id');
                    $sharedMitras = $p1Mitras->only($p2MitraIds->all())->pluck('name')->values()->all();

                    $overlaps[$p1->id][] = [
                        'period_id' => $p2->id,
                        'name' => $p2->survey_name,
                        'overlap_range' => $overlapStart->translatedFormat('d M').' – '.$overlapEnd->translatedFormat('d M Y'),
                        'shared_mitras' => $sharedMitras,
                    ];
                }
            }
        }

        return $overlaps;
    }

    protected function buildTimelineBars($periods, int $year, array $overlapsByPeriod): array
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

    protected function assertDatesMatchYear(int $year, string $startDate, string $endDate): void
    {
        $errors = [];

        if (Carbon::parse($startDate)->year !== $year) {
            $errors['start_date'] = "Tanggal mulai harus berada pada tahun {$year}.";
        }

        if (Carbon::parse($endDate)->year !== $year) {
            $errors['end_date'] = "Tanggal selesai harus berada pada tahun {$year}.";
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }
}
