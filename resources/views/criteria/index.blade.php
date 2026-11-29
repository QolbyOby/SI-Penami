@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 ">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Kriteria & Pembobotan Otomatis (ROC)</h1>
        </div>

        <div class="flex items-center gap-2.5">
            <span class="text-sm font-mono px-3 py-1.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-[#171717] dark:text-[#ededed]">
                Total: <strong class="font-semibold">{{ number_format($totalActiveWeight * 100, 1) }}%</strong>
            </span>
            @if(Auth::user()->canManageMaster())
            <button type="button" onclick="openDrawer('create-criterion-modal')"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                <span>+ Tambah Kriteria</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Criteria Table Card (Vercel Data Table style) -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="w-full text-left border-separate border-spacing-0 text-sm">
                <thead>
                    <tr class="text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs [&_th]:sticky [&_th]:top-14 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                        <th class="py-3 px-4 w-20 text-center rounded-tl-lg">Prioritas</th>
                        <th class="py-3 px-4">Nama Kriteria</th>
                        <th class="py-3 px-4">Arah Penilaian</th>
                        <th class="py-3 px-4 text-center">Batas Min</th>
                        <th class="py-3 px-4 text-right">Bobot ROC</th>
                        <th class="py-3 px-4 text-center {{ Auth::user()->canManageMaster() ? '' : 'rounded-tr-lg' }}">Status</th>
                        @if(Auth::user()->canManageMaster())
                        <th class="py-3 px-4 text-center w-16 rounded-tr-lg">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                    @forelse($criteria as $item)
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition {{ ! $item->is_active ? 'opacity-40' : '' }}">
                        <!-- Priority & Reorder Controls -->
                        <td class="py-3.5 px-4 text-center">
                            @if($item->is_active)
                            <div class="inline-flex items-center gap-1 font-mono">
                                <span class="font-semibold text-sm text-[#171717] dark:text-[#ededed]">#{{ $item->priority_rank }}</span>
                                @if(Auth::user()->canManageMaster())
                                <div class="flex flex-col ml-1">
                                    <form action="{{ route('criteria.move-up', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Naikkan Prioritas" class="text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white disabled:opacity-20 leading-none text-xs" {{ $item->priority_rank <= 1 ? 'disabled' : '' }}>
                                            &utrif;
                                        </button>
                                    </form>
                                    <form action="{{ route('criteria.move-down', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Turunkan Prioritas" class="text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white disabled:opacity-20 leading-none text-xs" {{ $item->priority_rank >= $activeCriteria->count() ? 'disabled' : '' }}>
                                            &dtrif;
                                        </button>
                                    </form>
                                </div>
                                @endif
                            </div>
                            @else
                                <span class="text-xs text-[#888888] dark:text-[#707070] font-mono">—</span>
                            @endif
                        </td>

                        <!-- Name (Deskripsi & Skala muncul lewat Tooltip saat Hover) -->
                        <td class="py-3.5 px-4">
                            @php
                                $hasTooltipInfo = filled($item->description) || $item->subCriteria->isNotEmpty();
                            @endphp
                            @if($hasTooltipInfo)
                                <x-tooltip data-crit-tip-trigger class="inline-flex items-center gap-2 max-w-full">
                                    <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] cursor-help underline decoration-dotted decoration-[#a1a1a1] dark:decoration-[#555555] underline-offset-4">
                                        {{ $item->name }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 shrink-0 text-[11px] font-mono px-1.5 py-0.5 rounded bg-white dark:bg-[#0a0a0a] text-[#666666] dark:text-[#a1a1a1] border border-[#ebebeb] dark:border-[#262626] cursor-help">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01" />
                                        </svg>
                                        @if($item->subCriteria->isNotEmpty())
                                            <span>Skala</span>
                                            <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[10px] font-mono leading-none">{{ $item->subCriteria->count() }}</span>
                                        @else
                                            <span>Info</span>
                                        @endif
                                    </span>

                                    <x-slot:content>
                                        <div class="pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
                                            <p class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">{{ $item->name }}</p>
                                            @if($item->description)
                                                <p class="text-xs text-[#666666] dark:text-[#a1a1a1] mt-1 leading-relaxed">{{ $item->description }}</p>
                                            @endif
                                        </div>
                                        @if($item->subCriteria->isNotEmpty())
                                            <div class="mt-2.5 space-y-1.5">
                                                <span class="text-[11px] font-mono uppercase tracking-wider text-[#888888] dark:text-[#707070] block">Panduan Skala Sub-Kriteria</span>
                                                <div class="divide-y divide-[#ebebeb]/70 dark:divide-[#262626]/70 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                                                    @foreach($item->subCriteria as $sub)
                                                        <div class="flex items-center justify-between gap-3 px-2.5 py-1.5 text-xs">
                                                            <span class="text-[#171717] dark:text-[#ededed] font-medium">{{ $sub->label }}</span>
                                                            <span class="font-mono font-semibold text-[#0070f3]">{{ rtrim(rtrim(number_format((float) $sub->value, 2, '.', ''), '0'), '.') }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </x-slot:content>
                                </x-tooltip>
                            @else
                                <span class="text-sm font-medium text-[#171717] dark:text-[#ededed]">
                                    {{ $item->name }}
                                </span>
                            @endif
                        </td>

                        <!-- Direction Badge -->
                        <td class="py-3.5 px-4">
                            @if($item->attribute === 'benefit')
                                <x-badge variant="blue" icon="arrow-up" label="Tinggi = Baik" />
                            @else
                                <x-badge variant="amber" icon="arrow-down" label="Rendah = Baik" />
                            @endif
                        </td>

                        <!-- Batas Minimum -->
                        <td class="py-3.5 px-4 text-center font-mono">
                            @if($item->min_score !== null)
                                <x-badge variant="neutral">&ge; {{ number_format((float) $item->min_score, 1) }}</x-badge>
                            @else
                                <span class="text-xs text-[#888888] dark:text-[#707070]">—</span>
                            @endif
                        </td>

                        <!-- Weight -->
                        <td class="py-3.5 px-4 text-right font-mono">
                            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">{{ $item->weight_percentage }}</span>
                            <span class="text-xs text-[#888888] dark:text-[#707070] block mt-0.5">({{ number_format((float) $item->weight, 4) }})</span>
                        </td>

                        <!-- Status Switch Toggle -->
                        <td class="py-3.5 px-4 text-center">
                            <x-status-switch
                                :action="route('criteria.toggle-status', $item)"
                                :active="(bool) $item->is_active"
                                :title="'Klik untuk '.($item->is_active ? 'menonaktifkan' : 'mengaktifkan').' kriteria'"
                                :can-toggle="Auth::user()->canManageMaster()" />
                        </td>

                        <!-- Actions -->
                        @if(Auth::user()->canManageMaster())
                        <td class="py-3.5 px-4 text-center">
                            <x-action-menu>
                                <button type="button" onclick="openEditCriterionModal({{ $item->id }})" role="menuitem"
                                    class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#171717] dark:text-[#ededed] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                    <svg class="w-4 h-4 shrink-0 text-[#888888] dark:text-[#707070]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487Z" />
                                    </svg>
                                    <span>Ubah Kriteria</span>
                                </button>
                                <div class="my-1 border-t border-[#ebebeb] dark:border-[#262626]"></div>
                                <form action="{{ route('criteria.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus kriteria ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" role="menuitem"
                                        class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#ee0000] hover:bg-[#f7d4d6]/25 dark:hover:bg-[#ee0000]/10 transition">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" />
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </x-action-menu>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ Auth::user()->canManageMaster() ? 7 : 6 }}" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                            Belum ada kriteria yang ditentukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pengaturan Cut-Off Rekomendasi -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
            <div>
                <h2 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Pengaturan Cut-Off Rekomendasi SAW</h2>
                <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">
                    Batas skor preferensi (V) untuk kategori <strong>Sangat Layak</strong> dan <strong>Layak</strong>. 
                </p>
            </div>
        </div>

        <form action="{{ route('criteria.cutoffs.update') }}" method="POST" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-mono text-[#888888] dark:text-[#707070] mb-1">Cut-Off Sangat Layak (&ge; V)</label>
                <input type="number" step="0.001" min="0.100" max="1.000" name="excellent_cutoff"
                    value="{{ old('excellent_cutoff', number_format((float) $settings->excellent_cutoff, 3, '.', '')) }}"
                    {{ Auth::user()->canManageMaster() ? '' : 'disabled' }}
                    class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] font-mono text-sm text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414]">
            </div>
            <div>
                <label class="block text-xs font-mono text-[#888888] dark:text-[#707070] mb-1">Cut-Off Layak (&ge; V)</label>
                <input type="number" step="0.001" min="0.050" max="0.990" name="recommended_cutoff"
                    value="{{ old('recommended_cutoff', number_format((float) $settings->recommended_cutoff, 3, '.', '')) }}"
                    {{ Auth::user()->canManageMaster() ? '' : 'disabled' }}
                    class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] font-mono text-sm text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414]">
            </div>
            @if(Auth::user()->canManageMaster())
            <div>
                <button type="submit"
                    class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    Simpan Cut-Off Rekomendasi
                </button>
            </div>
            @endif
        </form>
    </div>

    @if (Auth::user()->canManageMaster())
        @php
            $maxCreatePriority = $activeCriteria->count() + 1;
            $oldSubCriteria = old('sub_criteria', [['label' => '', 'value' => '']]);
            if (!is_array($oldSubCriteria) || count($oldSubCriteria) === 0) {
                $oldSubCriteria = [['label' => '', 'value' => '']];
            }
        @endphp

        <!-- Create Criterion Drawer (Slide-over Kanan) -->
        <x-drawer id="create-criterion-modal" title="Tambah Kriteria Baru"
            subtitle="Tentukan prioritas ROC, arah penilaian, batas minimum, dan panduan skala." max-width="max-w-xl">
            <form action="{{ route('criteria.store') }}" method="POST" class="flex-1 flex flex-col min-h-0">
                @csrf
                <input type="hidden" name="_drawer" value="create-criterion-modal">

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    @if ($errors->any() && old('_drawer') === 'create-criterion-modal')
                        <div
                            class="p-3 rounded-md bg-[#f7d4d6]/30 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-xs text-[#ee0000] space-y-1">
                            <span class="font-semibold">Kesalahan validasi:</span>
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- 1. Name -->
                    <div>
                        <label for="create-criterion-name"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Nama Kriteria <span class="text-[#ee0000]">*</span>
                        </label>
                        <input type="text" id="create-criterion-name" name="name" value="{{ old('name') }}" required
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                            placeholder="Contoh: Kualitas & Kelengkapan Data">
                    </div>

                    <!-- 2. Priority Rank (ROC) -->
                    <div>
                        <label for="create-criterion-priority"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Urutan Prioritas (Peringkat ROC) <span class="text-[#ee0000]">*</span>
                        </label>
                        <select id="create-criterion-priority" name="priority_rank" required
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition font-mono">
                            @for ($p = 1; $p <= $maxCreatePriority; $p++)
                                <option value="{{ $p }}"
                                    {{ (int) old('priority_rank', $maxCreatePriority) === $p ? 'selected' : '' }}>
                                    #{{ $p }} {{ $p === 1 ? '— Prioritas Tertinggi (Bobot Terbesar)' : '' }}
                                </option>
                            @endfor
                        </select>
                        <p class="text-xs text-[#888888] dark:text-[#707070] font-mono mt-1.5">Bobot akan dihitung ulang
                            otomatis menggunakan rumus metode ROC.</p>
                    </div>

                    <!-- 3. Direction (Segmented Radio) -->
                    <div>
                        <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Arah Penilaian <span class="text-[#ee0000]">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                class="flex items-center gap-3 p-3.5 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                                <input type="radio" name="attribute" value="benefit"
                                    {{ old('attribute', 'benefit') === 'benefit' ? 'checked' : '' }}
                                    class="w-4.5 h-4.5 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                                <div>
                                    <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] block">Tinggi = Baik
                                        (Benefit)</span>
                                    <span class="text-xs text-[#888888] dark:text-[#707070]">Nilai lebih tinggi menghasilkan
                                        skor lebih baik</span>
                                </div>
                            </label>

                            <label
                                class="flex items-center gap-3 p-3.5 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                                <input type="radio" name="attribute" value="cost"
                                    {{ old('attribute', 'benefit') === 'cost' ? 'checked' : '' }}
                                    class="w-4.5 h-4.5 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                                <div>
                                    <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] block">Rendah = Baik
                                        (Cost)</span>
                                    <span class="text-xs text-[#888888] dark:text-[#707070]">Nilai lebih rendah (error,
                                        keterlambatan) lebih baik</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- 4. Batas Nilai Minimum -->
                    <div>
                        <label for="create-criterion-min-score"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Batas Nilai Minimum (Passing Grade)
                        </label>
                        <input type="number" step="0.01" min="0" max="100" id="create-criterion-min-score"
                            name="min_score" value="{{ old('min_score', 60.0) }}"
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition font-mono"
                            placeholder="60.00">
                    </div>

                    <!-- 5. Description -->
                    <div>
                        <label for="create-criterion-description"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Deskripsi (Opsional)
                        </label>
                        <textarea id="create-criterion-description" name="description" rows="2"
                            class="w-full p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                            placeholder="Panduan singkat penilaian kriteria...">{{ old('description') }}</textarea>
                    </div>

                    <!-- 6. Status -->
                    <div class="flex items-center gap-2.5 pt-1">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" id="create-criterion-active" name="is_active" value="1"
                            {{ old('is_active', true) ? 'checked' : '' }}
                            class="w-4.5 h-4.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                        <label for="create-criterion-active"
                            class="text-sm text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Kriteria aktif</label>
                    </div>

                    <!-- 7. Panduan Skala Sub-Kriteria -->
                    <div class="pt-4 border-t border-[#ebebeb] dark:border-[#262626] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <label class="block text-sm font-medium text-[#171717] dark:text-[#ededed]">
                                    Panduan Skala Sub-Kriteria (Opsional)
                                </label>
                                <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">
                                    Acuan skor untuk penilai di halaman Penilaian (tidak memengaruhi rumus SAW).
                                </p>
                            </div>
                            <button type="button" onclick="addSubCriterionRow('create-sub-criteria-rows')"
                                class="shrink-0 h-8 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] hover:border-black dark:hover:border-white text-xs font-medium text-[#171717] dark:text-[#ededed] transition">
                                + Tambah Skala
                            </button>
                        </div>

                        <div id="create-sub-criteria-rows" data-sub-container class="space-y-2">
                            @foreach ($oldSubCriteria as $idx => $row)
                                <div class="grid grid-cols-12 gap-2 items-center" data-sub-row>
                                    <div class="col-span-7">
                                        <input type="text" name="sub_criteria[{{ $idx }}][label]"
                                            value="{{ old('_drawer') === 'create-criterion-modal' ? ($row['label'] ?? '') : '' }}" placeholder="Label (mis. Sangat Baik)"
                                            class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                                    </div>
                                    <div class="col-span-4">
                                        <input type="number" step="0.01" min="0.01" max="100"
                                            name="sub_criteria[{{ $idx }}][value]"
                                            value="{{ old('_drawer') === 'create-criterion-modal' ? ($row['value'] ?? '') : '' }}" placeholder="Skor (1–100)"
                                            class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                                    </div>
                                    <div class="col-span-1 flex justify-end">
                                        <button type="button" onclick="removeSubCriterionRow(this)" title="Hapus baris"
                                            class="h-9 w-8 inline-flex items-center justify-center rounded-md text-[#888888] hover:text-[#ee0000] hover:bg-[#f7d4d6]/25 dark:hover:bg-[#ee0000]/15 transition">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div
                    class="shrink-0 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                    <button type="button" onclick="closeDrawer('create-criterion-modal')"
                        class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                        Simpan Kriteria
                    </button>
                </div>
            </form>
        </x-drawer>

        @php
            $maxEditPriority = max($activeCriteria->count(), 1);
            $editOldSubCriteria = old('_drawer') === 'edit-criterion-modal'
                ? old('sub_criteria', [['label' => '', 'value' => '']])
                : [['label' => '', 'value' => '']];
            if (!is_array($editOldSubCriteria) || count($editOldSubCriteria) === 0) {
                $editOldSubCriteria = [['label' => '', 'value' => '']];
            }

            $criteriaEditMap = $criteria->mapWithKeys(fn ($c) => [
                $c->id => [
                    'update_url' => route('criteria.update', $c),
                    'name' => $c->name,
                    'priority_rank' => (int) $c->priority_rank,
                    'attribute' => $c->attribute,
                    'min_score' => $c->min_score !== null ? (string) rtrim(rtrim(number_format((float) $c->min_score, 2, '.', ''), '0'), '.') : '',
                    'description' => $c->description ?? '',
                    'is_active' => (bool) $c->is_active,
                    'sub_criteria' => $c->subCriteria->map(fn ($sub) => [
                        'label' => $sub->label,
                        'value' => rtrim(rtrim(number_format((float) $sub->value, 2, '.', ''), '0'), '.'),
                    ])->values()->all(),
                ],
            ]);
        @endphp

        <!-- Edit Criterion Drawer (Slide-over Kanan) -->
        <x-drawer id="edit-criterion-modal" title="Ubah Kriteria"
            subtitle="Perbarui prioritas ROC, arah penilaian, batas minimum, dan panduan skala." max-width="max-w-xl">
            <form id="edit-criterion-form"
                action="{{ old('_drawer') === 'edit-criterion-modal' ? old('_edit_action', '') : '' }}"
                method="POST" class="flex-1 flex flex-col min-h-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="_drawer" value="edit-criterion-modal">
                <input type="hidden" name="_edit_action" id="edit-criterion-action"
                    value="{{ old('_drawer') === 'edit-criterion-modal' ? old('_edit_action', '') : '' }}">
                <input type="hidden" name="sync_sub_criteria" value="1">

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    @if ($errors->any() && old('_drawer') === 'edit-criterion-modal')
                        <div
                            class="p-3 rounded-md bg-[#f7d4d6]/30 dark:bg-[#ee0000]/10 border border-[#ee0000]/20 text-xs text-[#ee0000] space-y-1">
                            <span class="font-semibold">Kesalahan validasi:</span>
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- 1. Name -->
                    <div>
                        <label for="edit-criterion-name"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Nama Kriteria <span class="text-[#ee0000]">*</span>
                        </label>
                        <input type="text" id="edit-criterion-name" name="name"
                            value="{{ old('_drawer') === 'edit-criterion-modal' ? old('name') : '' }}" required
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                            placeholder="Contoh: Kualitas & Kelengkapan Data">
                    </div>

                    <!-- 2. Priority Rank (ROC) -->
                    <div>
                        <label for="edit-criterion-priority"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Urutan Prioritas (Peringkat ROC) <span class="text-[#ee0000]">*</span>
                        </label>
                        <select id="edit-criterion-priority" name="priority_rank" required
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition font-mono">
                            @for ($p = 1; $p <= max($maxEditPriority, $criteria->count()); $p++)
                                <option value="{{ $p }}"
                                    {{ old('_drawer') === 'edit-criterion-modal' && (int) old('priority_rank') === $p ? 'selected' : '' }}>
                                    #{{ $p }} {{ $p === 1 ? '— Prioritas Tertinggi (Bobot Terbesar)' : '' }}
                                </option>
                            @endfor
                        </select>
                        <p class="text-xs text-[#888888] dark:text-[#707070] font-mono mt-1.5">Bobot akan dihitung ulang
                            otomatis menggunakan rumus metode ROC.</p>
                    </div>

                    <!-- 3. Direction (Segmented Radio) -->
                    <div>
                        <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Arah Penilaian <span class="text-[#ee0000]">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                class="flex items-center gap-3 p-3.5 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                                <input type="radio" id="edit-criterion-attr-benefit" name="attribute" value="benefit"
                                    {{ old('_drawer') === 'edit-criterion-modal' && old('attribute') === 'cost' ? '' : 'checked' }}
                                    class="w-4.5 h-4.5 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                                <div>
                                    <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] block">Tinggi = Baik
                                        (Benefit)</span>
                                    <span class="text-xs text-[#888888] dark:text-[#707070]">Nilai lebih tinggi menghasilkan
                                        skor lebih baik</span>
                                </div>
                            </label>

                            <label
                                class="flex items-center gap-3 p-3.5 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                                <input type="radio" id="edit-criterion-attr-cost" name="attribute" value="cost"
                                    {{ old('_drawer') === 'edit-criterion-modal' && old('attribute') === 'cost' ? 'checked' : '' }}
                                    class="w-4.5 h-4.5 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                                <div>
                                    <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] block">Rendah = Baik
                                        (Cost)</span>
                                    <span class="text-xs text-[#888888] dark:text-[#707070]">Nilai lebih rendah (error,
                                        keterlambatan) lebih baik</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- 4. Batas Nilai Minimum -->
                    <div>
                        <label for="edit-criterion-min-score"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Batas Nilai Minimum (Passing Grade)
                        </label>
                        <input type="number" step="0.01" min="0" max="100" id="edit-criterion-min-score"
                            name="min_score"
                            value="{{ old('_drawer') === 'edit-criterion-modal' ? old('min_score') : '' }}"
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition font-mono"
                            placeholder="60.00">
                    </div>

                    <!-- 5. Description -->
                    <div>
                        <label for="edit-criterion-description"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Deskripsi (Opsional)
                        </label>
                        <textarea id="edit-criterion-description" name="description" rows="2"
                            class="w-full p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                            placeholder="Panduan singkat penilaian kriteria...">{{ old('_drawer') === 'edit-criterion-modal' ? old('description') : '' }}</textarea>
                    </div>

                    <!-- 6. Status -->
                    <div class="flex items-center gap-2.5 pt-1">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" id="edit-criterion-active" name="is_active" value="1"
                            {{ old('_drawer') === 'edit-criterion-modal' ? (old('is_active') ? 'checked' : '') : 'checked' }}
                            class="w-4.5 h-4.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                        <label for="edit-criterion-active"
                            class="text-sm text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Kriteria aktif</label>
                    </div>

                    <!-- 7. Panduan Skala Sub-Kriteria -->
                    <div class="pt-4 border-t border-[#ebebeb] dark:border-[#262626] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <label class="block text-sm font-medium text-[#171717] dark:text-[#ededed]">
                                    Panduan Skala Sub-Kriteria (Opsional)
                                </label>
                                <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">
                                    Perubahan skala akan langsung tersimpan saat klik Simpan Perubahan.
                                </p>
                            </div>
                            <button type="button" onclick="addSubCriterionRow('edit-sub-criteria-rows')"
                                class="shrink-0 h-8 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] hover:border-black dark:hover:border-white text-xs font-medium text-[#171717] dark:text-[#ededed] transition">
                                + Tambah Skala
                            </button>
                        </div>

                        <div id="edit-sub-criteria-rows" data-sub-container class="space-y-2">
                            @foreach ($editOldSubCriteria as $idx => $row)
                                <div class="grid grid-cols-12 gap-2 items-center" data-sub-row>
                                    <div class="col-span-7">
                                        <input type="text" name="sub_criteria[{{ $idx }}][label]"
                                            value="{{ $row['label'] ?? '' }}" placeholder="Label (mis. Sangat Baik)"
                                            class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                                    </div>
                                    <div class="col-span-4">
                                        <input type="number" step="0.01" min="0.01" max="100"
                                            name="sub_criteria[{{ $idx }}][value]"
                                            value="{{ $row['value'] ?? '' }}" placeholder="Skor (1–100)"
                                            class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                                    </div>
                                    <div class="col-span-1 flex justify-end">
                                        <button type="button" onclick="removeSubCriterionRow(this)" title="Hapus baris"
                                            class="h-9 w-8 inline-flex items-center justify-center rounded-md text-[#888888] hover:text-[#ee0000] hover:bg-[#f7d4d6]/25 dark:hover:bg-[#ee0000]/15 transition">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div
                    class="shrink-0 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                    <button type="button" onclick="closeDrawer('edit-criterion-modal')"
                        class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-white dark:hover:bg-[#141414] transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="h-9 px-4.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-drawer>

        <script>
            const criteriaEditMap = @json($criteriaEditMap);
            let subCriterionRowIndex = {{ max(count($oldSubCriteria), count($editOldSubCriteria)) }};

            function addSubCriterionRow(containerId, label = '', value = '', shouldFocus = true) {
                const container = document.getElementById(containerId);
                if (!container) return;
                const idx = subCriterionRowIndex++;
                const row = document.createElement('div');
                row.className = 'grid grid-cols-12 gap-2 items-center';
                row.setAttribute('data-sub-row', '');
                row.innerHTML = `
                    <div class="col-span-7">
                        <input type="text" name="sub_criteria[${idx}][label]" placeholder="Label (mis. Baik)"
                            class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                    </div>
                    <div class="col-span-4">
                        <input type="number" step="0.01" min="0.01" max="100" name="sub_criteria[${idx}][value]" placeholder="Skor (1–100)"
                            class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
                    </div>
                    <div class="col-span-1 flex justify-end">
                        <button type="button" onclick="removeSubCriterionRow(this)" title="Hapus baris"
                            class="h-9 w-8 inline-flex items-center justify-center rounded-md text-[#888888] hover:text-[#ee0000] hover:bg-[#f7d4d6]/25 dark:hover:bg-[#ee0000]/15 transition">
                            ✕
                        </button>
                    </div>
                `;
                const inputs = row.querySelectorAll('input');
                inputs[0].value = label ?? '';
                inputs[1].value = value ?? '';
                container.appendChild(row);
                if (shouldFocus) inputs[0].focus();
            }

            function removeSubCriterionRow(btn) {
                const container = btn.closest('[data-sub-container]');
                if (!container) return;
                const rows = container.querySelectorAll('[data-sub-row]');
                if (rows.length <= 1) {
                    rows[0].querySelectorAll('input').forEach(i => i.value = '');
                    return;
                }
                btn.closest('[data-sub-row]')?.remove();
            }

            function openEditCriterionModal(criterionId) {
                const c = criteriaEditMap[criterionId];
                if (!c) return;

                document.getElementById('edit-criterion-form').action = c.update_url;
                document.getElementById('edit-criterion-action').value = c.update_url;
                document.getElementById('edit-criterion-name').value = c.name || '';
                document.getElementById('edit-criterion-priority').value = String(c.priority_rank || 1);
                document.getElementById('edit-criterion-attr-benefit').checked = c.attribute !== 'cost';
                document.getElementById('edit-criterion-attr-cost').checked = c.attribute === 'cost';
                document.getElementById('edit-criterion-min-score').value = c.min_score ?? '';
                document.getElementById('edit-criterion-description').value = c.description || '';
                document.getElementById('edit-criterion-active').checked = Boolean(c.is_active);

                const subContainer = document.getElementById('edit-sub-criteria-rows');
                subContainer.innerHTML = '';
                const subs = Array.isArray(c.sub_criteria) && c.sub_criteria.length > 0
                    ? c.sub_criteria
                    : [{ label: '', value: '' }];
                subs.forEach(s => addSubCriterionRow('edit-sub-criteria-rows', s.label, s.value, false));

                openDrawer('edit-criterion-modal');
            }

            @if ($errors->any() && in_array(old('_drawer'), ['create-criterion-modal', 'edit-criterion-modal'], true))
                document.addEventListener('DOMContentLoaded', () => {
                    openDrawer(@json(old('_drawer')));
                });
            @endif
        </script>
    @endif
</div>
@endsection
