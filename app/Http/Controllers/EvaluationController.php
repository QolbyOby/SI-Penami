<?php

namespace App\Http\Controllers;

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationLog;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use App\Models\SpkSetting;
use App\Services\SawCalculationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $periods = EvaluationPeriod::query()
            ->orderByDesc('year')
            ->latest('id')
            ->get();

        if ($periods->isEmpty()) {
            return redirect()->route('periods.index')
                ->with('error', 'Silakan buat Periode Penilaian terlebih dahulu sebelum menginput nilai.');
        }

        $activePeriodId = $request->query('period_id', $periods->where('status', 'open')->first()?->id ?? $periods->first()->id);
        $period = EvaluationPeriod::findOrFail($activePeriodId);

        $criteria = Criterion::query()
            ->with('subCriteria')
            ->where('is_active', true)
            ->orderBy('priority_rank')
            ->orderBy('id')
            ->get();

        $hasAssignedSubset = (bool) $period->restrict_mitras;
        $assignedMitraIds = $hasAssignedSubset
            ? DB::table('evaluation_period_mitra')
                ->where('evaluation_period_id', $period->id)
                ->where('is_assigned', true)
                ->pluck('mitra_id')
            : collect();

        $query = Mitra::query()->where('is_active', true);

        if ($hasAssignedSubset) {
            $query->whereIn('id', $assignedMitraIds->isNotEmpty() ? $assignedMitraIds : [0]);
        }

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

        $pivotAuditRows = DB::table('evaluation_period_mitra as epm')
            ->leftJoin('users as assessor', 'assessor.id', '=', 'epm.assessed_by')
            ->leftJoin('users as updater', 'updater.id', '=', 'epm.updated_by')
            ->where('epm.evaluation_period_id', $period->id)
            ->get([
                'epm.mitra_id',
                'epm.notes',
                'epm.assessed_at',
                'epm.updated_at_score',
                'assessor.name as assessed_by_name',
                'updater.name as updated_by_name',
            ])
            ->keyBy('mitra_id');

        $periodNotes = $pivotAuditRows->pluck('notes', 'mitra_id');
        $auditLogs = $pivotAuditRows->map(fn ($row) => [
            'assessed_by_name' => $row->assessed_by_name,
            'assessed_at' => $row->assessed_at ? Carbon::parse($row->assessed_at)->translatedFormat('d M Y H:i') : null,
            'updated_by_name' => $row->updated_by_name,
            'updated_at_score' => $row->updated_at_score ? Carbon::parse($row->updated_at_score)->translatedFormat('d M Y H:i') : null,
        ]);

        // Ambil seluruh log riwayat perubahan untuk kegiatan/periode ini (terbaru di atas)
        $logsQuery = EvaluationLog::query()->where('evaluation_period_id', $period->id);
        $totalPeriodLogs = (clone $logsQuery)->count();
        $periodEvaluationLogs = $logsQuery
            ->with(['user:id,name,role', 'mitra:id,name,district'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(250)
            ->get()
            ->map(fn (EvaluationLog $l) => [
                'mitra_name' => $l->mitra?->name ?? 'Mitra #'.$l->mitra_id,
                'mitra_district' => $l->mitra?->district ?? '',
                'actor' => $l->user?->name ?? 'Sistem',
                'actor_role' => $l->user?->roleLabel() ?? '',
                'action' => $l->action,
                'field_name' => $l->field_name,
                'is_note' => $l->criterion_id === null,
                'old_value' => $l->old_value,
                'new_value' => $l->new_value,
                'created_at' => $l->created_at?->translatedFormat('d M Y H:i') ?? '-',
            ])
            ->values()
            ->all();

        $districts = Mitra::query()->whereNotNull('district')->distinct()->pluck('district')->sort()->values();

        // Hitung statistik kelengkapan nilai sesuai peserta kegiatan
        $totalMitras = $hasAssignedSubset
            ? Mitra::query()->where('is_active', true)->whereIn('id', $assignedMitraIds->isNotEmpty() ? $assignedMitraIds : [0])->count()
            : Mitra::query()->where('is_active', true)->count();

        $mitraWithCompleteScores = Evaluation::query()
            ->where('evaluation_period_id', $period->id)
            ->when($hasAssignedSubset, fn ($q) => $q->whereIn('mitra_id', $assignedMitraIds->isNotEmpty() ? $assignedMitraIds : [0]))
            ->select('mitra_id')
            ->groupBy('mitra_id')
            ->havingRaw('count(distinct criterion_id) >= ?', [max($criteria->count(), 1)])
            ->get()
            ->count();

        $masterMitras = Mitra::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'district']);

        $title = 'Penilaian Mitra';

        return view('evaluations.index', compact(
            'title',
            'periods',
            'period',
            'criteria',
            'mitras',
            'evaluations',
            'districts',
            'totalMitras',
            'mitraWithCompleteScores',
            'hasAssignedSubset',
            'assignedMitraIds',
            'periodNotes',
            'auditLogs',
            'periodEvaluationLogs',
            'totalPeriodLogs',
            'masterMitras'
        ));
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $periodId = $request->input('evaluation_period_id');
        $period = EvaluationPeriod::findOrFail($periodId);

        $scoresData = $request->input('scores', []);
        $notesData = $request->input('notes', []);

        if (empty($scoresData) && empty($notesData)) {
            return back()->with('error', 'Tidak ada data nilai atau catatan yang dikirim.');
        }

        $records = [];
        $now = now();
        $actorId = Auth::id();
        $savedCount = 0;

        $existingScores = Evaluation::query()
            ->where('evaluation_period_id', $period->id)
            ->get()
            ->groupBy('mitra_id')
            ->map(fn ($group) => $group->pluck('score', 'criterion_id'));

        $existingPivotRows = DB::table('evaluation_period_mitra')
            ->where('evaluation_period_id', $period->id)
            ->get()
            ->keyBy('mitra_id');

        $criteriaNames = Criterion::withTrashed()->pluck('name', 'id');
        $fmtScore = fn (float $v): string => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

        $changedMitras = [];
        $logRows = [];

        foreach ($scoresData as $mitraId => $criteriaScores) {
            $mId = (int) $mitraId;
            $mitraExisting = $existingScores->get($mId, collect());

            foreach ($criteriaScores as $criterionId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }

                $scoreVal = (float) $score;
                if ($scoreVal <= 0) {
                    return back()->with('error', 'Seluruh nilai penilaian wajib lebih besar dari 0 (minimal 1) untuk mencegah error matematis.');
                }

                $cid = (int) $criterionId;
                $isNewScore = ! $mitraExisting->has($cid);
                $isUpdatedScore = ! $isNewScore && abs((float) $mitraExisting[$cid] - $scoreVal) > 0.0001;

                if ($isNewScore || $isUpdatedScore) {
                    $changedMitras[$mId] = true;
                    $logRows[] = [
                        'evaluation_period_id' => $period->id,
                        'mitra_id' => $mId,
                        'user_id' => $actorId,
                        'criterion_id' => $cid,
                        'field_name' => (string) ($criteriaNames[$cid] ?? 'Kriteria #'.$cid),
                        'action' => $isNewScore ? 'created' : 'updated',
                        'old_value' => $isNewScore ? null : $fmtScore((float) $mitraExisting[$cid]),
                        'new_value' => $fmtScore($scoreVal),
                        'created_at' => $now,
                    ];
                }

                $records[] = [
                    'evaluation_period_id' => $period->id,
                    'mitra_id' => $mId,
                    'criterion_id' => $cid,
                    'score' => $scoreVal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $savedCount++;
            }
        }

        // Siapkan upsert catatan narasi & audit trail per mitra pada kegiatan ini
        $pivotUpserts = [];
        $notesSavedCount = 0;
        $touchedMitraIds = array_unique(array_merge(
            array_map('intval', array_keys($scoresData)),
            array_map('intval', array_keys($notesData))
        ));

        foreach ($touchedMitraIds as $mId) {
            $existingPivot = $existingPivotRows->get($mId);
            $hasNoteInput = array_key_exists($mId, $notesData);
            $rawNote = $hasNoteInput ? $notesData[$mId] : ($existingPivot?->notes);
            $noteText = $rawNote !== null ? trim((string) $rawNote) : null;
            $noteText = ($noteText === '') ? null : $noteText;

            $noteChanged = $hasNoteInput && ($noteText !== ($existingPivot?->notes));
            $hasChange = isset($changedMitras[$mId]) || $noteChanged;

            if (! $hasChange && ! $existingPivot) {
                continue;
            }

            if ($noteChanged) {
                if ($noteText !== null) {
                    $notesSavedCount++;
                }

                $logRows[] = [
                    'evaluation_period_id' => $period->id,
                    'mitra_id' => $mId,
                    'user_id' => $actorId,
                    'criterion_id' => null,
                    'field_name' => 'Catatan Evaluasi',
                    'action' => $existingPivot?->notes === null ? 'created' : 'updated',
                    'old_value' => $existingPivot?->notes,
                    'new_value' => $noteText,
                    'created_at' => $now,
                ];
            }

            $hadPriorScores = $existingScores->has($mId) && $existingScores->get($mId)->isNotEmpty();
            $assessedBy = $existingPivot?->assessed_by;
            $assessedAt = $existingPivot?->assessed_at;
            $updatedBy = $existingPivot?->updated_by;
            $updatedAtScore = $existingPivot?->updated_at_score;

            if ($hasChange && $actorId) {
                if (! $assessedBy && ! $hadPriorScores) {
                    $assessedBy = $actorId;
                    $assessedAt = $now;
                } else {
                    $updatedBy = $actorId;
                    $updatedAtScore = $now;
                }
            }

            $pivotUpserts[] = [
                'evaluation_period_id' => $period->id,
                'mitra_id' => $mId,
                'is_assigned' => $existingPivot ? (bool) $existingPivot->is_assigned : false,
                'notes' => $noteText,
                'assessed_by' => $assessedBy,
                'assessed_at' => $assessedAt,
                'updated_by' => $updatedBy,
                'updated_at_score' => $updatedAtScore,
                'created_at' => $existingPivot?->created_at ?? $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($period, $records, $pivotUpserts, $logRows) {
            if (! empty($records)) {
                Evaluation::upsert(
                    $records,
                    ['evaluation_period_id', 'mitra_id', 'criterion_id'],
                    ['score', 'updated_at']
                );
            }

            if (! empty($pivotUpserts)) {
                DB::table('evaluation_period_mitra')->upsert(
                    $pivotUpserts,
                    ['evaluation_period_id', 'mitra_id'],
                    ['notes', 'assessed_by', 'assessed_at', 'updated_by', 'updated_at_score', 'updated_at']
                );

                foreach ($pivotUpserts as $nr) {
                    SawResult::query()
                        ->where('evaluation_period_id', $period->id)
                        ->where('mitra_id', $nr['mitra_id'])
                        ->update(['notes' => $nr['notes']]);
                }
            }

            if (! empty($logRows)) {
                EvaluationLog::insert($logRows);
            }
        });

        SpkSetting::bumpCacheVersion();

        if ($request->boolean('run_saw')) {
            try {
                $calculation = app(SawCalculationService::class)->calculateForPeriod($period);

                return redirect()->route('calculations.show', $period)
                    ->with('success', "Nilai disimpan dan perhitungan SAW diselesaikan dalam {$calculation['execution_time']} detik untuk ".count($calculation['results']).' mitra.');
            } catch (Exception $e) {
                return back()->with('error', 'Perubahan tersimpan, namun kalkulasi SAW gagal: '.$e->getMessage());
            }
        }

        return back()->with('success', "Berhasil menyimpan {$savedCount} entri nilai dan {$notesSavedCount} catatan evaluasi mitra.");
    }
}
