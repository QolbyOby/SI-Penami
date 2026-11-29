@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 ">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] flex items-center gap-3">
                <span>{{ $mitra->name }}</span>
                @if($mitra->is_active)
                    <span class="text-xs font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#171717] dark:text-[#ededed] font-normal">
                        Aktif
                    </span>
                @else
                    <span class="text-xs font-mono px-2 py-0.5 rounded border border-[#a1a1a1] dark:border-[#404040] text-[#888888] dark:text-[#707070] font-normal">
                        Nonaktif
                    </span>
                @endif
            </h1>
        </div>

        @if(Auth::user()->canManageMaster())
        <div class="flex items-center gap-2.5">
            <button type="button" onclick="openDrawer('edit-mitra-show-modal')"
                class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-sm font-medium text-[#171717] dark:text-[#ededed] flex items-center transition">
                Ubah Mitra
            </button>
        </div>
        @endif
    </div>

    <!-- Metric Cards: Historical Track Record -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- 1. Total Activities -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-mono  tracking-wider text-[#888888] dark:text-[#707070] block">Kegiatan Diikuti</span>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] font-mono">{{ $periodsCount }}</span>
                <span class="text-xs text-[#888888] dark:text-[#707070]">Survei / Sensus BPS</span>
            </div>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-2">
                {{ $periodsCount > 1 ? 'Mitra berpengalaman (jam terbang tinggi)' : ($periodsCount === 1 ? 'Mitra baru (1 kegiatan penugasan)' : 'Belum memiliki riwayat penugasan') }}
            </p>
        </div>

        <!-- 2. Rata-rata Skor Kinerja -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-mono  tracking-wider text-[#888888] dark:text-[#707070] block">Rata-rata Skor SAW</span>
            <div class="flex items-baseline gap-2 mt-2">
                @if($avgScore !== null)
                    <span class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] font-mono">{{ number_format($avgScore, 3) }}</span>
                    <span class="text-xs font-mono text-[#0070f3]">
                        {{ $avgScore >= 0.8 ? 'Sangat Baik' : ($avgScore >= 0.65 ? 'Baik' : 'Cukup') }}
                    </span>
                @else
                    <span class="text-3xl font-semibold tracking-tight text-[#888888] dark:text-[#707070] font-mono">—</span>
                    <span class="text-xs text-[#888888] dark:text-[#707070]">Belum Dinilai</span>
                @endif
            </div>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-2">
                Akumulasi rata-rata nilai preferensi di seluruh survei yang pernah diikuti.
            </p>
        </div>

        <!-- 3. Tingkat Kelulusan Syarat Minimum -->
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <span class="text-xs font-mono  tracking-wider text-[#888888] dark:text-[#707070] block">Kelulusan Syarat Minimum</span>
            <div class="flex items-baseline gap-2 mt-2">
                @if($periodsCount > 0)
                    <span class="text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed] font-mono">
                        {{ $passedCount }} / {{ $periodsCount }}
                    </span>
                    <span class="text-xs font-mono {{ $passedCount === $periodsCount ? 'text-[#0070f3]' : 'text-[#ee0000]' }}">
                        {{ round(($passedCount / $periodsCount) * 100) }}% Lolos
                    </span>
                @else
                    <span class="text-3xl font-semibold tracking-tight text-[#888888] dark:text-[#707070] font-mono">—</span>
                @endif
            </div>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-2">
                Frekuensi mitra memenuhi batas minimum Kualitas, Kapabilitas, dan Attitude.
            </p>
        </div>
    </div>

    <!-- Profil Detail & Informasi Kontak -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <h2 class="text-base font-semibold text-[#171717] dark:text-[#ededed] mb-3">Informasi Biodata Mitra</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">NIK</span>
                <span class="font-mono text-[#171717] dark:text-[#ededed] mt-0.5 block">{{ $mitra->nik }}</span>
            </div>
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">No. Telepon / WhatsApp</span>
                <span class="font-mono text-[#171717] dark:text-[#ededed] mt-0.5 block">{{ $mitra->phone ?? '—' }}</span>
            </div>
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Kecamatan / Wilayah Tugas</span>
                <span class="text-[#171717] dark:text-[#ededed] mt-0.5 block">{{ $mitra->district }}</span>
            </div>
            <div>
                <span class="text-xs font-mono text-[#888888] dark:text-[#707070] block">Alamat Domisili</span>
                <span class="text-[#171717] dark:text-[#ededed] mt-0.5 block truncate" title="{{ $mitra->address }}">{{ $mitra->address ?? '—' }}</span>
            </div>
        </div>
    </div>

    <!-- Table: Riwayat Kinerja Per Kegiatan Survei -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="px-5 py-3.5 rounded-t-lg border-b border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] flex items-center justify-between">
            <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Riwayat Penilaian Per Kegiatan Survei BPS</span>
        </div>

        <div class="overflow-x-auto lg:overflow-visible">
            <table class="w-full text-left border-separate border-spacing-0 text-sm">
                <thead>
                    <tr class="text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs [&_th]:sticky [&_th]:top-14 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Nama Kegiatan</th>
                        <th class="py-3 px-4 w-28 text-center">Tanggal</th>
                        <th class="py-3 px-4 text-center">Nilai Kriteria</th>
                        <th class="py-3 px-4 text-center w-24">Catatan</th>
                        <th class="py-3 px-4 text-right w-24">Skor SAW</th>
                        <th class="py-3 px-4 text-center w-20">Peringkat</th>
                        <th class="py-3 px-4 text-center w-40">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                    @forelse($mitra->sawResults as $index => $res)
                    @php
                        $periodEvals = $evaluationsByPeriod[$res->evaluation_period_id] ?? collect();
                        $detailRecVariant = match (true) {
                            $res->status === 'failed_minimum' => 'red',
                            $res->recommendation === 'Sangat Layak' => 'green',
                            $res->recommendation === 'Layak' => 'blue',
                            default => 'amber',
                        };
                        $failedCritNotes = is_array($res->failed_criteria_notes) ? $res->failed_criteria_notes : [];
                    @endphp
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                        <td class="py-3.5 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                            {{ $index + 1 }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-mono font-medium text-base text-[#171717] dark:text-[#ededed]">{{ $res->evaluationPeriod->survey_name }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono text-xs text-[#888888] dark:text-[#707070]">
                            {{ $res->calculated_at ? $res->calculated_at->format('d/m/Y') : '—' }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex flex-wrap gap-1.5 justify-center max-w-xs">
                                @foreach($periodEvals as $ev)
                                    @php
                                        $cMin = (float) ($ev->criterion->min_score ?? 60);
                                        $cScore = (float) $ev->score;
                                        $cFail = ($ev->criterion->attribute === 'benefit' && $cScore < $cMin) || ($ev->criterion->attribute === 'cost' && $cScore > $cMin);
                                    @endphp
                                    <x-badge size="xs"
                                        :variant="$cFail ? 'red' : 'neutral'"
                                        :label="Str::limit($ev->criterion->name, 10, '').': '.$cScore"
                                        :title="$ev->criterion->name.': '.$cScore.' (Min: '.$cMin.')'" />
                                @endforeach
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if(filled($res->notes))
                                <x-badge as="button" variant="blue" icon="note" label="1"
                                    onclick="openMitraDetailNoteModal({{ $res->id }})"
                                    title="Klik untuk membaca catatan evaluasi" />
                            @else
                                <span class="text-xs font-mono text-[#cccccc] dark:text-[#404040]">&mdash;</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right font-mono font-semibold text-base text-[#171717] dark:text-[#ededed]">
                            {{ number_format((float) $res->final_score, 3) }}
                        </td>
                        <td class="py-3.5 px-4 text-center font-mono font-semibold text-[#171717] dark:text-[#ededed]">
                            #{{ $res->rank }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($res->status === 'failed_minimum')
                                <x-tooltip align="right" class="inline-flex">
                                    <x-badge variant="red" :label="$res->recommendation"
                                        :count="count($failedCritNotes) > 0 ? count($failedCritNotes) : null"
                                        class="cursor-help" />
                                    <x-slot:content>
                                        <div class="pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
                                            <p class="text-xs font-semibold text-[#ee0000]">Catatan Batas Minimum</p>
                                            <p class="text-[11px] text-[#888888] dark:text-[#707070] mt-0.5">{{ $mitra->name }}</p>
                                        </div>
                                        <div class="mt-2.5 rounded border border-[#ee0000]/20 bg-[#f7d4d6]/20 dark:bg-[#ee0000]/10 px-2.5 py-2 text-xs">
                                            <div class="flex items-center gap-1.5 font-medium text-[#171717] dark:text-[#ededed]">
                                                <span class="shrink-0 px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[10px] font-mono leading-none">{{ $res->evaluationPeriod->year }}</span>
                                                <span class="truncate">{{ $res->evaluationPeriod->survey_name }}</span>
                                            </div>
                                            @if(!empty($failedCritNotes))
                                                <ul class="mt-1 space-y-0.5 text-[11px] font-mono text-[#ee0000]">
                                                    @foreach($failedCritNotes as $fn)
                                                        <li>&bull; {{ $fn }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="mt-1 text-[11px] font-mono text-[#ee0000]">Ada kriteria di bawah batas minimum.</p>
                                            @endif
                                        </div>
                                    </x-slot:content>
                                </x-tooltip>
                            @else
                                <x-badge :variant="$detailRecVariant" :label="$res->recommendation" />
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-sm text-[#888888] dark:text-[#707070]">
                            Mitra ini belum pernah mengikuti evaluasi kegiatan survei.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @php
        $mitraDetailNotesMap = $mitra->sawResults
            ->filter(fn ($res) => filled($res->notes))
            ->mapWithKeys(fn ($res) => [
                $res->id => [
                    'mitra_name' => $mitra->name,
                    'mitra_nik' => $mitra->nik,
                    'mitra_district' => $mitra->district,
                    'year' => $res->evaluationPeriod->year,
                    'survey_name' => $res->evaluationPeriod->survey_name,
                    'date_range' => ($res->evaluationPeriod->start_date && $res->evaluationPeriod->end_date)
                        ? $res->evaluationPeriod->start_date->format('d/m/Y').' - '.$res->evaluationPeriod->end_date->format('d/m/Y')
                        : ($res->calculated_at ? $res->calculated_at->format('d/m/Y') : '—'),
                    'notes' => $res->notes,
                ],
            ]);
    @endphp

    <!-- Modal Catatan Evaluasi Mitra -->
    <x-modal id="mitra-detail-note-modal" title="Catatan Narasi Mitra" title-id="mdn-title"
        subtitle-id="mdn-subtitle" max-width="max-w-2xl">
        <div id="mdn-body" class="space-y-2.5"></div>
        <div class="pt-3 flex justify-end border-t border-[#ebebeb] dark:border-[#262626]">
            <button type="button" onclick="closeModal('mitra-detail-note-modal')"
                class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">
                Tutup
            </button>
        </div>
    </x-modal>

    @if(Auth::user()->canManageMaster())
        <!-- Edit Mitra Drawer (Slide-over Kanan) -->
        <x-drawer id="edit-mitra-show-modal" title="Ubah Data Mitra"
            subtitle="Perbarui informasi profil mitra statistik.">
            <form action="{{ route('mitras.update', $mitra) }}" method="POST" class="flex-1 flex flex-col min-h-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="_drawer" value="edit-mitra-show-modal">
                <input type="hidden" name="redirect_to" value="show">

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    @if ($errors->any() && old('_drawer') === 'edit-mitra-show-modal')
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

                    <div>
                        <label for="show-edit-nik"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            NIK (Nomor Induk Kependudukan) <span class="text-[#ee0000]">*</span>
                        </label>
                        <input type="text" id="show-edit-nik" name="nik" value="{{ old('nik', $mitra->nik) }}"
                            required maxlength="16" minlength="16"
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                            placeholder="3201010000000001">
                        <span class="text-xs text-[#888888] dark:text-[#707070] font-mono mt-1 block">16 digit nomor induk
                            kependudukan unik.</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="show-edit-id-sobat"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                ID Sobat BPS
                            </label>
                            <input type="text" id="show-edit-id-sobat" name="id_sobat"
                                value="{{ old('id_sobat', $mitra->id_sobat) }}" maxlength="50"
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="SOBAT-3201-0001">
                        </div>

                        <div>
                            <label for="show-edit-email"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                Email Sobat
                            </label>
                            <input type="email" id="show-edit-email" name="email"
                                value="{{ old('email', $mitra->email) }}" maxlength="150"
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                                placeholder="nama@sobat.bps.go.id">
                        </div>
                    </div>

                    <div>
                        <label for="show-edit-name"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Nama Lengkap <span class="text-[#ee0000]">*</span>
                        </label>
                        <input type="text" id="show-edit-name" name="name" value="{{ old('name', $mitra->name) }}"
                            required
                            class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="show-edit-district"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                Kecamatan (Wilayah Tugas) <span class="text-[#ee0000]">*</span>
                            </label>
                            <input type="text" id="show-edit-district" name="district"
                                value="{{ old('district', $mitra->district) }}" required
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition">
                        </div>

                        <div>
                            <label for="show-edit-phone"
                                class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                                Telepon / WhatsApp
                            </label>
                            <input type="text" id="show-edit-phone" name="phone"
                                value="{{ old('phone', $mitra->phone) }}"
                                class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition">
                        </div>
                    </div>

                    <div>
                        <label for="show-edit-address"
                            class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                            Alamat Domisili
                        </label>
                        <textarea id="show-edit-address" name="address" rows="2"
                            class="w-full p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition">{{ old('address', $mitra->address) }}</textarea>
                    </div>

                    <div class="flex items-center gap-2.5 pt-1">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" id="show-edit-active" name="is_active" value="1"
                            {{ old('is_active', $mitra->is_active) ? 'checked' : '' }}
                            class="w-4.5 h-4.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                        <label for="show-edit-active"
                            class="text-sm text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Mitra aktif</label>
                    </div>
                </div>

                <div
                    class="shrink-0 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#0a0a0a]">
                    <button type="button" onclick="closeDrawer('edit-mitra-show-modal')"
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
    @endif
</div>

<script>
    const mitraDetailNotesData = @json($mitraDetailNotesMap);

    function escapeMdnHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function openMitraDetailNoteModal(resultId) {
        const data = mitraDetailNotesData[resultId];
        if (!data) return;

        document.getElementById('mdn-title').textContent = data.mitra_name;
        document.getElementById('mdn-subtitle').textContent =
            'NIK: ' + data.mitra_nik + ' • ' + data.mitra_district;

        document.getElementById('mdn-body').innerHTML = `
            <div class="p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
                <div class="flex items-center justify-between gap-2 text-xs font-mono text-[#0070f3] mb-1">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="px-1.5 py-0.5 rounded bg-[#efefef] dark:bg-[#262626] text-[#4d4d4d] dark:text-[#d4d4d4] text-[11px] leading-none">${escapeMdnHtml(data.year)}</span>
                        <span>${escapeMdnHtml(data.survey_name)}</span>
                    </span>
                    <span class="text-[#888888] dark:text-[#707070]">${escapeMdnHtml(data.date_range)}</span>
                </div>
                <p class="text-sm text-[#171717] dark:text-[#ededed] leading-relaxed">${escapeMdnHtml(data.notes)}</p>
            </div>
        `;

        openModal('mitra-detail-note-modal');
    }

    @if ($errors->any() && old('_drawer') === 'edit-mitra-show-modal')
        document.addEventListener('DOMContentLoaded', () => {
            openDrawer('edit-mitra-show-modal');
        });
    @endif
</script>
@endsection
