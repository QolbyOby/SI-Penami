@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Header -->
        <div
            class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
            <div>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Penilaian Mitra
                    </h1>
                <p class="text-sm text-[#888888] dark:text-[#707070] mt-1 flex flex-wrap items-center gap-1.5">
                    <span>{{ $period->survey_name }} </span>
                </p>
            </div>

            <!-- Period Selector -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-2.5 w-full lg:w-auto min-w-0">
                <span class="text-xs sm:text-sm text-[#888888] dark:text-[#707070] font-mono shrink-0">Kegiatan:</span>
                <div class="w-full sm:w-auto text-left min-w-0" data-action-menu>
                    <button type="button" data-action-menu-trigger aria-haspopup="menu" aria-expanded="false"
                        class="inline-flex items-center justify-between gap-2 h-9 px-3 w-full sm:w-auto sm:max-w-[360px] rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414] hover:border-[#a1a1a1] dark:hover:border-[#404040] text-sm font-medium text-[#171717] dark:text-[#ededed] transition">
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $period->year }}</span>
                            <span class="truncate">{{ $period->survey_name }}</span>
                        </span>
                        <svg class="w-4 h-4 text-[#888888] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    <div data-action-menu-panel role="menu"
                        class="fixed z-50 hidden max-h-72 overflow-y-auto min-w-[260px] max-w-[calc(100vw-2rem)] sm:max-w-md py-1.5 rounded-lg bg-white dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] shadow-lg text-left opacity-0 scale-95 -translate-y-1 transition duration-150 ease-out origin-top-right">
                        @foreach ($periods as $p)
                            <a href="{{ route('evaluations.index', ['period_id' => $p->id]) }}" role="menuitem"
                                class="flex items-center justify-between gap-3 w-full px-3 py-2 text-xs transition {{ $p->id == $period->id ? 'bg-[#fafafa] dark:bg-[#1f1f1f] font-semibold text-[#171717] dark:text-white' : 'text-[#4d4d4d] dark:text-[#a1a1a1] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] hover:text-[#171717] dark:hover:text-white' }}">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $p->year }}</span>
                                    <span class="truncate">{{ $p->survey_name }}</span>
                                </span>
                                <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[10px] font-mono leading-none {{ $p->status === 'open' ? 'text-[#0070f3]' : 'text-[#666666] dark:text-[#a1a1a1]' }}">
                                    {{ $p->status === 'open' ? 'Aktif' : ($p->status === 'draft' ? 'Draf' : 'Ditutup') }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Toolbar -->
        <div
            class="bg-white dark:bg-[#0a0a0a] rounded-lg p-3.5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-sm">
                <span class="text-[#888888] dark:text-[#707070]">Kelengkapan:</span>
                <span class="font-mono font-medium text-[#171717] dark:text-[#ededed]">
                    {{ $mitraWithCompleteScores }} / {{ $totalMitras }} selesai
                </span>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                @if (Auth::user()->canManageParticipants())
                    <button type="button"
                        onclick="openEvalAssignModal()"
                        class="inline-flex items-center justify-center gap-2 h-9 px-3 sm:px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-xs sm:text-sm font-medium text-[#171717] dark:text-[#ededed] transition">
                        <span class="truncate">Pilih Peserta Mitra</span>
                        <span
                            class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none shrink-0">{{ $assignedMitraIds->count() }}</span>
                    </button>
                @endif
                <button type="button" onclick="openEvalHistoryDrawer()"
                    class="inline-flex items-center justify-center gap-2 h-9 px-3 sm:px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-xs sm:text-sm font-medium text-[#171717] dark:text-[#ededed] transition">
                    <span>Riwayat</span>
                    <span
                        class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-xs font-mono leading-none shrink-0">{{ $totalPeriodLogs }}</span>
                </button>

                @if (Auth::user()->canEvaluate())
                    <button type="submit" form="eval-form" data-loading-text="Menyimpan..."
                        class="h-9 px-3 sm:px-3.5 inline-flex items-center justify-center gap-2 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-xs sm:text-sm font-medium text-[#171717] dark:text-[#ededed] transition">
                        Simpan Perubahan
                    </button>

                    <button type="submit" form="eval-form" name="run_saw" value="1" data-loading-text="Memproses SAW..."
                        class="col-span-2 sm:col-span-1 h-9 px-4 inline-flex items-center justify-center gap-2 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-xs sm:text-sm font-medium transition">
                        Simpan & Proses SAW
                    </button>
                @else
                    <span
                        class="col-span-2 sm:col-span-1 text-center text-xs font-mono px-3 py-1.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#888888] dark:text-[#707070]">
                        Mode Lihat (Read-Only)
                    </span>
                @endif
            </div>
        </div>

        @php
            $criteriaWithScales = $criteria->filter(fn($c) => $c->subCriteria->isNotEmpty());
        @endphp
        @if ($criteriaWithScales->isNotEmpty())
            <!-- Panduan Skala Sub-Kriteria (Ringkas & Dapat Dibuka/Tutup) -->
            <details
                class="group bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
                <summary
                    class="px-4 py-2.5 flex items-center justify-between gap-2 cursor-pointer select-none list-none hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                    <div class="flex items-center gap-2 text-xs">
                        <svg class="w-4 h-4 text-[#0070f3] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8"
                            viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01" />
                        </svg>
                        <span class="font-medium text-[#171717] dark:text-[#ededed]">Panduan Skala Sub-Kriteria Penilaian</span>
                        <span
                            class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] font-mono leading-none">{{ $criteriaWithScales->count() }}</span>
                    </div>
                    <svg class="w-4 h-4 text-[#888888] transition-transform duration-150 group-open:rotate-180 shrink-0"
                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                </summary>
                <div
                    class="px-4 pb-3.5 pt-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa]/60 dark:bg-[#141414]/60 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($criteriaWithScales as $sc)
                        <div
                            class="rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] p-3">
                            <div
                                class="flex items-center justify-between gap-2 pb-1.5 mb-2 border-b border-[#ebebeb] dark:border-[#262626]">
                                <span
                                    class="text-xs font-semibold text-[#171717] dark:text-[#ededed] truncate">{{ $sc->name }}</span>
                                <span
                                    class="text-[11px] font-mono text-[#0070f3] shrink-0">{{ $sc->weight_percentage }}</span>
                            </div>
                            <div class="space-y-1">
                                @foreach ($sc->subCriteria as $sub)
                                    <div class="flex items-center justify-between text-xs gap-2">
                                        <span
                                            class="text-[#4d4d4d] dark:text-[#a1a1a1] truncate">{{ $sub->label }}</span>
                                        <span
                                            class="font-mono font-semibold text-[#171717] dark:text-[#ededed] shrink-0">{{ rtrim(rtrim(number_format((float) $sub->value, 2, '.', ''), '0'), '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif

        <!-- Dynamic Scoring Grid -->
        <div
            class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <form action="{{ route('evaluations.store-bulk') }}" method="POST" id="eval-form">
                @csrf
                <input type="hidden" name="evaluation_period_id" value="{{ $period->id }}">

                @foreach ($criteriaWithScales as $sc)
                    <datalist id="scale-criterion-{{ $sc->id }}">
                        @foreach ($sc->subCriteria as $sub)
                            @php $fmtVal = rtrim(rtrim(number_format((float) $sub->value, 2, '.', ''), '0'), '.'); @endphp
                            <option value="{{ $fmtVal }}">{{ $sub->label }} ({{ $fmtVal }})</option>
                        @endforeach
                    </datalist>
                @endforeach

                <div tabindex="0" role="region" aria-label="Tabel Penilaian Mitra" class="overflow-x-auto">
                    <table data-sticky-scroll-header class="w-full text-left border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr
                                class="text-[#888888] dark:text-[#707070] font-mono text-xs [&_th]:sticky [&_th]:top-0 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                                <th class="py-3 px-3.5 w-12 text-center uppercase tracking-wider rounded-tl-lg">#</th>
                                <th class="py-3 px-3.5 min-w-[210px] uppercase tracking-wider">Kandidat Mitra (Master)</th>

                                <!-- Dynamic Criteria Headers -->
                                @foreach ($criteria as $c)
                                    <th class="py-2.5 px-3.5 min-w-[155px] border-l border-[#ebebeb] dark:border-[#262626]">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span
                                                class="font-medium text-[#171717] dark:text-[#ededed] font-sans text-sm truncate">{{ $c->name }}</span>
                                            <span
                                                class="text-xs font-mono text-[#0070f3] shrink-0">{{ $c->weight_percentage }}</span>
                                        </div>
                                        <div
                                            class="flex items-center justify-between gap-1.5 text-xs text-[#888888] dark:text-[#707070] font-mono mt-0.5">
                                            <span>{{ $c->attribute === 'benefit' ? 'Tinggi=Baik' : 'Rendah=Baik' }}</span>
                                            @if ($c->min_score !== null)
                                                <span class="text-[#ee0000] font-medium"
                                                    title="Batas Nilai Minimum Kelulusan">&ge;{{ number_format((float) $c->min_score, 0) }}</span>
                                            @endif
                                        </div>
                                    </th>
                                @endforeach

                                <!-- Open-Text Narrative Note Column -->
                                <th class="py-2.5 px-3.5 w-28 text-center border-l border-[#ebebeb] dark:border-[#262626] rounded-tr-lg">
                                    <span
                                        class="font-medium text-[#171717] dark:text-[#ededed] font-sans text-sm block">Catatan</span>
                                    <span
                                        class="text-xs text-[#888888] dark:text-[#707070] font-mono block mt-0.5">Narasi</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                            @forelse($mitras as $index => $mitra)
                                <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                                    <td class="py-3 px-3.5 text-center font-mono text-[#888888] dark:text-[#707070]">
                                        {{ $mitras->firstItem() + $index }}
                                    </td>
                                    <td class="py-3 px-3.5">
                                        <span
                                            class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $mitra->name }}</span>
                                        <span
                                            class="text-xs font-mono text-[#888888] dark:text-[#707070] block">{{ $mitra->district }}</span>
                                    </td>

                                    <!-- Score Inputs -->
                                    @foreach ($criteria as $c)
                                        @php
                                            $currentScore = $evaluations[$mitra->id][$c->id]->score ?? '';
                                            $val = old("scores.{$mitra->id}.{$c->id}", $currentScore);
                                            $minThreshold = (float) ($c->min_score ?? 60);
                                            $isFailing =
                                                $val !== '' &&
                                                $val !== null &&
                                                (($c->attribute === 'benefit' && (float) $val < $minThreshold) ||
                                                    ($c->attribute === 'cost' &&
                                                        $c->min_score !== null &&
                                                        (float) $val > $minThreshold));
                                        @endphp
                                        <td
                                            class="py-2 px-3.5 border-l border-[#ebebeb] dark:border-[#262626]>
                                            <div class="relative">
                                                <input type="number" step="0.01" min="1" max="100"
                                                    name="scores[{{ $mitra->id }}][{{ $c->id }}]"
                                                    value="{{ $val }}"
                                                    @if ($c->subCriteria->isNotEmpty()) list="scale-criterion-{{ $c->id }}" @endif
                                                    data-min-score="{{ $minThreshold }}"
                                                    data-attribute="{{ $c->attribute }}"
                                                    oninput="checkScoreThreshold(this)"
                                                    {{ Auth::user()->canEvaluate() ? '' : 'disabled' }}
                                                    class="w-full h-9 px-2.5 rounded border font-mono text-sm text-center transition focus:outline-none {{ $isFailing ? 'border-[#ee0000] text-[#ee0000] bg-[#f7d4d6]/30 dark:bg-[#ee0000]/20 focus:border-[#ee0000] focus:ring-1 focus:ring-[#ee0000]' : 'border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:border-[#767676] focus:ring-1 focus:ring-[#767676]' }}">

                                            </div>
                                        </td>
                                    @endforeach

                                    <!-- Open-Text Narrative Note Trigger (Modal) -->
                                    @php
                                        $noteVal = (string) old("notes.{$mitra->id}", $periodNotes[$mitra->id] ?? '');
                                        $hasNote = trim($noteVal) !== '';
                                    @endphp
                                    <td class="py-2 px-3.5 text-center border-l border-[#ebebeb] dark:border-[#262626]">
                                        <input type="hidden" id="eval-note-input-{{ $mitra->id }}"
                                            name="notes[{{ $mitra->id }}]" value="{{ $noteVal }}"
                                            {{ Auth::user()->canEvaluate() ? '' : 'disabled' }}>
                                        @if ($hasNote || Auth::user()->canEvaluate())
                                            <x-badge as="button" id="eval-note-btn-{{ $mitra->id }}"
                                                :variant="$hasNote ? 'blue' : 'neutral'" icon="note"
                                                :label="$hasNote ? 'Ada' : 'Tulis'"
                                                data-mitra-name="{{ $mitra->name }}"
                                                data-mitra-district="{{ $mitra->district }}"
                                                onclick="toggleEvalNotePopover({{ $mitra->id }}, event)"
                                                :title="$hasNote ? \Illuminate\Support\Str::limit($noteVal, 120) : 'Tulis catatan evaluasi'" />
                                        @else
                                            <span class="text-xs font-mono text-[#cccccc] dark:text-[#404040]">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 3 + $criteria->count() }}"
                                        class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                                        Tidak ada peserta mitra untuk kegiatan ini. Klik <strong>Pilih Peserta
                                            Mitra</strong> untuk mengambil petugas dari Master Data.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($mitras->hasPages())
                    <div class="p-4 rounded-b-lg border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                        {{ $mitras->links() }}
                    </div>
                @endif
            </form>
        </div>

        <!-- Floating Popover Input Catatan (Atas-Kiri Tombol, GPU-Composited) -->
        <div id="eval-note-popover" data-note-pop data-open="false" data-side="top" role="dialog"
            aria-label="Catatan Evaluasi" aria-hidden="true"
            class="fixed z-[60] w-72 sm:w-80 p-2.5 rounded-lg bg-white dark:bg-[#0A0A0A] text-[#171717] dark:text-[#ededed] border border-[#ebebeb] dark:border-[#333333] shadow-lg">
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span id="eval-note-title" class="text-xs font-medium text-[#171717] dark:text-[#ededed] truncate"></span>
                <div class="flex items-center gap-1.5 shrink-0">
                    <span id="eval-note-char" class="text-[10px] font-mono text-[#888888] dark:text-[#707070]">0/1000</span>
                    <button type="button" onclick="closeEvalNotePopover()"
                        class="p-0.5 rounded text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white leading-none"
                        aria-label="Tutup">✕</button>
                </div>
            </div>
            <textarea id="eval-note-textarea" rows="3" maxlength="1000"
                placeholder="Tulis catatan evaluasi..."
                oninput="syncEvalNoteInput()"
                onkeydown="if (event.key === 'Escape' || ((event.ctrlKey || event.metaKey) && event.key === 'Enter')) { event.preventDefault(); closeEvalNotePopover(); }"
                {{ Auth::user()->canEvaluate() ? '' : 'readonly' }}
                class="w-full p-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs leading-relaxed text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-[#767676] focus:bg-white dark:focus:bg-[#141414] transition-colors resize-y"></textarea>
            <div class="mt-1.5 flex items-center justify-between gap-2">
                @if (Auth::user()->canEvaluate())
                    <button type="button" id="eval-note-clear-btn" onclick="clearEvalNoteTextarea()"
                        class="text-[11px] font-mono text-[#ee0000] hover:underline hidden">
                        Kosongkan
                    </button>
                    <button type="button" onclick="closeEvalNotePopover()"
                        class="ml-auto h-7 px-2.5 rounded bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-xs font-medium transition-colors">
                        Selesai
                    </button>
                @else
                    <span class="text-[11px] font-mono text-[#888888] dark:text-[#707070]">Mode baca</span>
                    <button type="button" onclick="closeEvalNotePopover()"
                        class="h-7 px-2.5 rounded bg-[#171717] text-white dark:bg-white dark:text-black text-xs font-medium">
                        Tutup
                    </button>
                @endif
            </div>
        </div>

        <!-- Assign Mitras from Master Drawer (Slide-over Kanan) -->
        <x-drawer id="assign-eval-mitras-modal" title="Pilih Peserta Mitra dari Master Data">
            <x-slot:headerSubtitle>
                <p class="text-xs font-mono text-[#888888] dark:text-[#707070] mt-1 flex items-center gap-1.5 min-w-0">
                    <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] leading-none">{{ $period->year }}</span>
                    <span class="truncate">{{ $period->survey_name }}</span>
                </p>
            </x-slot:headerSubtitle>

            <form action="{{ route('periods.assign-mitras', $period) }}" method="POST"
                class="flex-1 flex flex-col min-h-0">
                @csrf
                <div class="flex-1 flex flex-col min-h-0 px-6 py-5 space-y-3">
                    <div class="shrink-0 flex items-center justify-between gap-2">
                        <span class="text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1]">Daftar Mitra Aktif</span>
                        <label for="eval-assign-select-all"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] hover:text-[#171717] dark:hover:text-white cursor-pointer select-none">
                            <input type="checkbox" id="eval-assign-select-all"
                                onchange="toggleAllEvalMitras(this.checked)"
                                class="w-3.5 h-3.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white bg-white dark:bg-[#141414]">
                            <span>Pilih Semua</span>
                        </label>
                    </div>

                    <input type="text" id="eval-assign-search" placeholder="Cari nama atau kecamatan di Master..."
                        oninput="filterEvalMitras(this)"
                        class="shrink-0 w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-[#767676]">

                    <div id="eval-assign-list"
                        class="flex-1 min-h-0 overflow-y-auto divide-y divide-[#ebebeb] dark:divide-[#262626] border border-[#ebebeb] dark:border-[#262626] rounded-md bg-[#fafafa] dark:bg-[#141414]">
                        @php $assignedLookup = $assignedMitraIds->flip(); @endphp
                        @foreach ($masterMitras as $mm)
                            <label data-search="{{ strtolower($mm->name . ' ' . $mm->district) }}"
                                class="flex items-center gap-3 px-3.5 py-2.5 text-sm cursor-pointer hover:bg-white dark:hover:bg-[#1c1c1c]">
                                <input type="checkbox" name="mitra_ids[]" value="{{ $mm->id }}"
                                    onchange="updateEvalAssignCounter()"
                                    {{ $assignedLookup->has($mm->id) ? 'checked' : '' }}
                                    class="w-4 h-4 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white bg-white dark:bg-[#141414]">
                                <div class="min-w-0 flex-1">
                                    <span
                                        class="font-medium text-[#171717] dark:text-[#ededed] block truncate">{{ $mm->name }}</span>
                                    <span class="text-xs font-mono text-[#888888] dark:text-[#707070]">{{ $mm->district }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div
                    class="shrink-0 px-6 py-4 flex items-center justify-between gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                    <span id="eval-assign-counter" class="text-xs font-mono text-[#0070f3]">0 dipilih</span>
                    <div class="flex items-center gap-2.5">
                        <button type="button" onclick="closeDrawer('assign-eval-mitras-modal')"
                            class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                            Terapkan Peserta
                        </button>
                    </div>
                </div>
            </form>
        </x-drawer>
    </div>

    <!-- Drawer Riwayat Log Perubahan Penilaian (Slide-over Kanan) -->
    <x-drawer id="eval-history-drawer" title="Riwayat Perubahan Penilaian">
        <x-slot:headerSubtitle>
            <p class="text-xs font-mono text-[#888888] dark:text-[#707070] mt-1 flex items-center gap-1.5 min-w-0">
                <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] leading-none">{{ $period->year }}</span>
                <span class="truncate">{{ $period->survey_name }}</span>
            </p>
        </x-slot:headerSubtitle>

        <!-- Filter Cepat di dalam Drawer -->
        <div
            class="shrink-0 px-6 py-3 border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center gap-2">
            <input type="text" id="eval-hist-search" placeholder="Cari nama mitra, kriteria, atau pengubah..."
                oninput="renderEvalHistoryList()"
                class="flex-1 h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#0a0a0a] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-[#767676]">
            <select id="eval-hist-action" onchange="renderEvalHistoryList()"
                class="h-9 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs font-medium text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#0a0a0a] focus:outline-none focus:border-[#767676]">
                <option value="all">Semua</option>
                <option value="updated">Diubah</option>
                <option value="created">Input Awal</option>
            </select>
        </div>

        <div id="eval-hist-body" class="flex-1 overflow-y-auto px-6 py-4 space-y-3"></div>

        <div
            class="shrink-0 px-6 py-3.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a] flex items-center justify-between">
            <span id="eval-hist-count"
                class="text-xs font-mono text-[#888888] dark:text-[#707070]">{{ $totalPeriodLogs }} catatan
                riwayat</span>
            <button type="button" onclick="closeDrawer('eval-history-drawer')"
                class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                Tutup
            </button>
        </div>
    </x-drawer>

    <style>
        [data-note-pop] {
            visibility: hidden;
            pointer-events: none;
            opacity: 0;
            transform-origin: bottom right;
            transform: translate3d(0, 6px, 0) scale(0.97);
            will-change: opacity, transform;
            transition:
                opacity 120ms ease-in,
                transform 120ms ease-in,
                visibility 0s linear 120ms;
        }
        [data-note-pop][data-side="bottom"] {
            transform-origin: top right;
            transform: translate3d(0, -6px, 0) scale(0.97);
        }
        [data-note-pop][data-open="true"] {
            visibility: visible;
            pointer-events: auto;
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
            transition:
                opacity 160ms cubic-bezier(0.16, 1, 0.3, 1),
                transform 160ms cubic-bezier(0.16, 1, 0.3, 1),
                visibility 0s linear 0s;
        }
    </style>

    <script>
        const periodEvalLogs = @json($periodEvaluationLogs);
        const totalPeriodEvalLogs = @json($totalPeriodLogs);

        function escEvalHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function renderEvalHistoryList() {
            const body = document.getElementById('eval-hist-body');
            const countEl = document.getElementById('eval-hist-count');
            const q = (document.getElementById('eval-hist-search')?.value || '').toLowerCase().trim();
            const act = document.getElementById('eval-hist-action')?.value || 'all';

            const items = periodEvalLogs.filter((item) => {
                if (act !== 'all' && item.action !== act) return false;
                if (q !== '') {
                    const hay =
                        `${item.mitra_name} ${item.mitra_district} ${item.field_name} ${item.actor} ${item.actor_role}`
                        .toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });

            if (countEl) {
                const suffix = totalPeriodEvalLogs > periodEvalLogs.length ?
                    ` (menampilkan ${periodEvalLogs.length} terbaru dari ${totalPeriodEvalLogs})` : '';
                countEl.textContent = items.length + ' catatan riwayat' + suffix;
            }

            if (items.length === 0) {
                body.innerHTML =
                    '<p class="text-sm text-[#888888] dark:text-[#707070] text-center py-10">Belum ada riwayat perubahan yang sesuai.</p>';
                return;
            }

            body.innerHTML = items.map((item) => {
                const isUpdate = item.action === 'updated';
                const badgeCls = isUpdate ?
                    'bg-[#d3e5ff]/40 dark:bg-[#0070f3]/20 text-[#0070f3] border-[#0070f3]/30' :
                    'bg-[#f5f5f5] dark:bg-[#1a1a1a] text-[#4d4d4d] dark:text-[#a1a1a1] border-[#ebebeb] dark:border-[#333333]';
                const badgeText = isUpdate ? 'Diubah' : 'Input Awal';

                const oldDisp = item.old_value !== null && item.old_value !== '' ? escEvalHtml(item.old_value) :
                    '<em class="opacity-60">Kosong</em>';
                const newDisp = item.new_value !== null && item.new_value !== '' ? escEvalHtml(item.new_value) :
                    '<em class="opacity-60">Kosong</em>';

                const diffHtml = isUpdate ?
                    `<div class="mt-2 flex flex-wrap items-center gap-2 text-xs font-mono">
                    <span class="text-[#666666] dark:text-[#a1a1a1]">${escEvalHtml(item.field_name)}:</span>
                    <span class="px-2 py-0.5 rounded bg-[#f7d4d6]/30 dark:bg-[#ee0000]/15 text-[#ee0000] line-through">${oldDisp}</span>
                    <span class="text-[#888888]">&rarr;</span>
                    <span class="px-2 py-0.5 rounded bg-[#d3e5ff]/35 dark:bg-[#0070f3]/20 text-[#0070f3] font-semibold">${newDisp}</span>
               </div>` :
                    `<div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs font-mono text-[#171717] dark:text-[#ededed]">
                    <span class="text-[#666666] dark:text-[#a1a1a1]">${escEvalHtml(item.field_name)}:</span>
                    <span class="px-2 py-0.5 rounded bg-white dark:bg-[#0a0a0a] border border-[#ebebeb] dark:border-[#262626] font-semibold">${newDisp}</span>
               </div>`;

                const roleTag = item.actor_role ?
                    `<span class="text-[10px] px-1.5 py-0.5 rounded bg-white dark:bg-[#0a0a0a] border border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070]">${escEvalHtml(item.actor_role)}</span>` :
                    '';

                return `
            <div class="p-3.5 rounded-lg border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="shrink-0 text-[10px] font-mono font-medium px-1.5 py-0.5 rounded border ${badgeCls}">${badgeText}</span>
                            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed] truncate">${escEvalHtml(item.mitra_name)}</span>
                        </div>
                        ${item.mitra_district ? `<span class="text-[11px] font-mono text-[#888888] dark:text-[#707070] block mt-0.5">${escEvalHtml(item.mitra_district)}</span>` : ''}
                    </div>
                    <span class="shrink-0 text-[11px] font-mono text-[#888888] dark:text-[#707070]">${escEvalHtml(item.created_at)}</span>
                </div>
                ${diffHtml}
                <div class="mt-2.5 pt-2 border-t border-[#ebebeb]/70 dark:border-[#262626]/70 flex items-center gap-1.5 text-xs text-[#666666] dark:text-[#a1a1a1]">
                    <span>Oleh: <strong class="text-[#171717] dark:text-[#ededed]">${escEvalHtml(item.actor)}</strong></span>
                    ${roleTag}
                </div>
            </div>
        `;
            }).join('');
        }

        function openEvalHistoryDrawer() {
            renderEvalHistoryList();
            openDrawer('eval-history-drawer');
        }

        function checkScoreThreshold(el) {
            const val = parseFloat(el.value);
            const min = parseFloat(el.dataset.minScore);
            const attr = el.dataset.attribute;
            const isFail = !isNaN(val) && (attr === 'benefit' ? val < min : val > min);

            if (isFail) {
                el.className =
                    'w-full h-9 px-2.5 rounded border font-mono text-sm text-center transition focus:outline-none border-[#ee0000] text-[#ee0000] bg-[#f7d4d6]/30 dark:bg-[#ee0000]/20 focus:border-[#ee0000] focus:ring-1 focus:ring-[#ee0000]';
            } else {
                el.className =
                    'w-full h-9 px-2.5 rounded border font-mono text-sm text-center transition focus:outline-none border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:border-[#767676] focus:ring-1 focus:ring-[#767676]';
            }
        }

        function updateEvalAssignCounter() {
            const selectAll = document.getElementById('eval-assign-select-all');
            const visible = Array.from(document.querySelectorAll('#eval-assign-list label:not(.hidden) input[type="checkbox"]'));
            const count = document.querySelectorAll('#eval-assign-list input[type="checkbox"]:checked').length;

            if (selectAll) {
                const visibleChecked = visible.filter(cb => cb.checked).length;
                selectAll.checked = visible.length > 0 && visibleChecked === visible.length;
                selectAll.indeterminate = visibleChecked > 0 && visibleChecked < visible.length;
            }

            const el = document.getElementById('eval-assign-counter');
            if (el) {
                el.textContent = count > 0 ? `${count} mitra dipilih` : '0 mitra dipilih';
                el.className = count > 0
                    ? 'text-xs font-mono text-[#0070f3]'
                    : 'text-xs font-mono text-[#888888] dark:text-[#707070]';
            }
        }

        let evalPreSelectAllSet = null;

        function openEvalAssignModal() {
            evalPreSelectAllSet = null;
            const search = document.getElementById('eval-assign-search');
            if (search) search.value = '';
            document.querySelectorAll('#eval-assign-list label').forEach(label => {
                label.classList.remove('hidden');
                const cb = label.querySelector('input[type="checkbox"]');
                if (cb) cb.checked = cb.defaultChecked;
            });
            updateEvalAssignCounter();
            openDrawer('assign-eval-mitras-modal');
        }

        function filterEvalMitras(input) {
            const q = input.value.toLowerCase().trim();
            document.querySelectorAll('#eval-assign-list label').forEach(label => {
                const text = label.getAttribute('data-search') || '';
                label.classList.toggle('hidden', q !== '' && !text.includes(q));
            });
            updateEvalAssignCounter();
        }

        function toggleAllEvalMitras(checked) {
            const checkboxes = Array.from(document.querySelectorAll('#eval-assign-list label:not(.hidden) input[type="checkbox"]'));
            if (checked) {
                evalPreSelectAllSet = new Set(
                    checkboxes.filter(cb => cb.checked).map(cb => Number(cb.value))
                );
                checkboxes.forEach(cb => {
                    cb.checked = true;
                });
            } else if (evalPreSelectAllSet && evalPreSelectAllSet.size > 0) {
                checkboxes.forEach(cb => {
                    cb.checked = evalPreSelectAllSet.has(Number(cb.value));
                });
                evalPreSelectAllSet = null;
            } else {
                checkboxes.forEach(cb => {
                    cb.checked = false;
                });
                evalPreSelectAllSet = null;
            }
            updateEvalAssignCounter();
        }

        let activeEvalNoteMitraId = null;
        const evalNoteCanEdit = @json(Auth::user()->canEvaluate());
        const evalNoteBlueClasses = ['border-[#0070f3]/15', 'bg-[#d3e5ff]/25', 'dark:bg-[#0070f3]/15', 'text-[#0070f3]'];
        const evalNoteNeutralClasses = ['border-[#171717]/10', 'dark:border-white/10', 'bg-[#f0f0f0]/80', 'dark:bg-[#1e1e1e]', 'text-[#4d4d4d]', 'dark:text-[#a1a1a1]'];

        const evalNotePop = document.getElementById('eval-note-popover');
        if (evalNotePop) document.body.appendChild(evalNotePop);

        function positionEvalNotePopover(btn) {
            if (!evalNotePop || !btn) return;
            const rect = btn.getBoundingClientRect();
            const popW = evalNotePop.offsetWidth || 320;
            const popH = evalNotePop.offsetHeight || 160;
            const pad = 12;
            const gap = 8;

            const spaceAbove = rect.top - pad;
            const spaceBelow = window.innerHeight - rect.bottom - pad;
            const placeAbove = spaceAbove >= popH + gap || (spaceBelow < popH + gap && spaceAbove >= spaceBelow);

            let top = placeAbove ? rect.top - popH - gap : rect.bottom + gap;
            top = Math.min(Math.max(top, pad), Math.max(pad, window.innerHeight - popH - pad));

            const desiredLeft = rect.left - popW + Math.min(rect.width, 32);
            const left = Math.min(Math.max(desiredLeft, pad), Math.max(pad, window.innerWidth - popW - pad));

            evalNotePop.dataset.side = placeAbove ? 'top' : 'bottom';
            evalNotePop.style.top = `${Math.round(top)}px`;
            evalNotePop.style.left = `${Math.round(left)}px`;
        }

        function updateEvalNoteUiState(val) {
            const counter = document.getElementById('eval-note-char');
            if (counter) counter.textContent = `${val.length}/1000`;
            const clearBtn = document.getElementById('eval-note-clear-btn');
            if (clearBtn) clearBtn.classList.toggle('hidden', val.trim() === '');
        }

        function syncEvalNoteInput() {
            if (activeEvalNoteMitraId === null) return;
            const ta = document.getElementById('eval-note-textarea');
            const input = document.getElementById(`eval-note-input-${activeEvalNoteMitraId}`);
            const btn = document.getElementById(`eval-note-btn-${activeEvalNoteMitraId}`);
            if (!ta || !input || !btn) return;

            const raw = ta.value;
            updateEvalNoteUiState(raw);
            if (!evalNoteCanEdit) return;

            const trimmed = raw.trim();
            input.value = trimmed;
            const hasNote = trimmed !== '';
            btn.classList.remove(...(hasNote ? evalNoteNeutralClasses : evalNoteBlueClasses));
            btn.classList.add(...(hasNote ? evalNoteBlueClasses : evalNoteNeutralClasses));
            const labelSpan = btn.querySelector('span');
            if (labelSpan) labelSpan.textContent = hasNote ? 'Ada' : 'Tulis';
            btn.title = hasNote ? (trimmed.length > 120 ? trimmed.slice(0, 120) + '…' : trimmed) : 'Tulis catatan evaluasi';
        }

        function closeEvalNotePopover() {
            if (!evalNotePop || activeEvalNoteMitraId === null) return;
            activeEvalNoteMitraId = null;
            evalNotePop.dataset.open = 'false';
            evalNotePop.setAttribute('aria-hidden', 'true');
            const ta = document.getElementById('eval-note-textarea');
            if (ta && document.activeElement === ta) ta.blur();
        }

        function toggleEvalNotePopover(mitraId, event) {
            if (event) event.stopPropagation();
            if (!evalNotePop) return;

            if (activeEvalNoteMitraId === mitraId && evalNotePop.dataset.open === 'true') {
                closeEvalNotePopover();
                return;
            }

            const input = document.getElementById(`eval-note-input-${mitraId}`);
            const btn = document.getElementById(`eval-note-btn-${mitraId}`);
            const ta = document.getElementById('eval-note-textarea');
            if (!input || !btn || !ta) return;

            activeEvalNoteMitraId = mitraId;
            document.getElementById('eval-note-title').textContent = btn.dataset.mitraName || 'Catatan Evaluasi';
            ta.value = input.value || '';
            updateEvalNoteUiState(ta.value);

            positionEvalNotePopover(btn);
            evalNotePop.setAttribute('aria-hidden', 'false');
            evalNotePop.dataset.open = 'true';

            if (evalNoteCanEdit) {
                requestAnimationFrame(() => {
                    if (activeEvalNoteMitraId !== mitraId) return;
                    ta.focus({ preventScroll: true });
                    ta.setSelectionRange(ta.value.length, ta.value.length);
                });
            }
        }

        function clearEvalNoteTextarea() {
            const ta = document.getElementById('eval-note-textarea');
            if (!ta) return;
            ta.value = '';
            syncEvalNoteInput();
            ta.focus();
        }

        document.addEventListener('click', (e) => {
            if (activeEvalNoteMitraId === null || !evalNotePop) return;
            const activeBtn = document.getElementById(`eval-note-btn-${activeEvalNoteMitraId}`);
            if (!evalNotePop.contains(e.target) && (!activeBtn || !activeBtn.contains(e.target))) {
                closeEvalNotePopover();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && activeEvalNoteMitraId !== null) closeEvalNotePopover();
        });

        window.addEventListener('scroll', (e) => {
            if (activeEvalNoteMitraId === null || !evalNotePop) return;
            if (e.target === evalNotePop || evalNotePop.contains(e.target)) return;
            const activeBtn = document.getElementById(`eval-note-btn-${activeEvalNoteMitraId}`);
            if (!activeBtn) return closeEvalNotePopover();
            const r = activeBtn.getBoundingClientRect();
            if (r.bottom < 0 || r.top > window.innerHeight) {
                closeEvalNotePopover();
            } else {
                positionEvalNotePopover(activeBtn);
            }
        }, true);

        window.addEventListener('resize', () => {
            if (activeEvalNoteMitraId === null) return;
            const activeBtn = document.getElementById(`eval-note-btn-${activeEvalNoteMitraId}`);
            if (activeBtn) positionEvalNotePopover(activeBtn);
        });
    </script>
@endsection
