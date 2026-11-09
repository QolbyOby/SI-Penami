@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Mitra Statistik</h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">Directory of registered field statistical partners (total: {{ $totalAll }}).</p>
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" onclick="document.getElementById('import-modal').classList.remove('hidden')"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-sm font-medium transition">
                <span>Import CSV</span>
            </button>
            <a href="{{ route('mitras.create') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                <span>+ Add Mitra</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-3.5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form method="GET" action="{{ route('mitras.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-sm">
            <div class="sm:col-span-5">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by NIK, name, district..."
                    class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white text-sm">
            </div>

            <div class="sm:col-span-3">
                <select name="district" class="w-full h-9 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white text-sm">
                    <option value="">All Districts</option>
                    @foreach($districts as $d)
                        <option value="{{ $d }}" {{ request('district') === $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <select name="status" class="w-full h-9 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white text-sm">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="trashed" {{ request('status') === 'trashed' ? 'selected' : '' }}>Trashed</option>
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="flex-1 h-9 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'district', 'status']))
                    <a href="{{ route('mitras.index') }}" class="h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white hover:bg-[#fafafa] dark:hover:bg-[#141414] flex items-center justify-center transition">✕</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs bg-[#fafafa] dark:bg-[#141414]">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4 w-36">NIK</th>
                        <th class="py-3 px-4">Name</th>
                        <th class="py-3 px-4">District</th>
                        <th class="py-3 px-4 text-center">Kegiatan</th>
                        <th class="py-3 px-4 text-right">Rata-rata Skor</th>
                        <th class="py-3 px-4 text-center w-28">Status</th>
                        <th class="py-3 px-4 text-center w-36">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @forelse($mitras as $index => $mitra)
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition {{ $mitra->trashed() ? 'opacity-40' : (! $mitra->is_active ? 'opacity-60' : '') }}">
                        <td class="py-3.5 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                            {{ $mitras->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-[#4d4d4d] dark:text-[#a1a1a1]">
                            {{ $mitra->nik }}
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-medium text-base text-[#171717] dark:text-[#ededed] block">{{ $mitra->name }}</span>
                            @if($mitra->address)
                                <span class="text-xs text-[#888888] dark:text-[#707070] truncate block max-w-sm mt-0.5">{{ $mitra->address }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-[#4d4d4d] dark:text-[#a1a1a1]">
                            {{ $mitra->district }}
                        </td>
                        <!-- Kegiatan Diikuti -->
                        <td class="py-3.5 px-4 text-center font-mono">
                            @if(($mitra->saw_results_count ?? 0) > 0)
                                <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#171717] dark:text-[#ededed] font-medium">
                                    {{ $mitra->saw_results_count }} Kegiatan
                                </span>
                            @else
                                <span class="text-xs text-[#888888] dark:text-[#707070]">Baru (0)</span>
                            @endif
                        </td>
                        <!-- Rata-rata Skor Kinerja -->
                        <td class="py-3.5 px-4 text-right font-mono">
                            @if($mitra->saw_results_avg_final_score !== null)
                                <span class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">
                                    {{ number_format((float) $mitra->saw_results_avg_final_score, 3) }}
                                </span>
                            @else
                                <span class="text-xs text-[#888888] dark:text-[#707070]">—</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($mitra->trashed())
                                <span class="text-xs font-mono text-[#ee0000] border border-[#ee0000]/30 px-2 py-0.5 rounded">Trashed</span>
                            @else
                                <form action="{{ route('mitras.toggle-status', $mitra) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                        class="text-xs font-mono px-2.5 py-1 rounded border transition {{ $mitra->is_active ? 'border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414] text-black dark:text-white hover:bg-[#f5f5f5] dark:hover:bg-[#262626]' : 'border-dashed border-[#a1a1a1] dark:border-[#404040] text-[#888888] dark:text-[#707070]' }}">
                                        {{ $mitra->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('mitras.show', $mitra) }}" class="text-xs font-mono px-2 py-1 rounded bg-[#f5f5f5] dark:bg-[#141414] hover:bg-black hover:text-white dark:hover:bg-white dark:hover:text-black border border-[#ebebeb] dark:border-[#262626] transition font-medium" title="Lihat Riwayat &amp; Nilai Rata-rata">
                                    Riwayat
                                </a>
                                @if($mitra->trashed())
                                    <form action="{{ route('mitras.restore', $mitra->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-sm text-[#0070f3] hover:underline font-medium">Restore</button>
                                    </form>
                                @else
                                    <a href="{{ route('mitras.edit', $mitra) }}" class="text-sm text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white font-medium">Edit</a>
                                    <span class="text-[#ebebeb] dark:text-[#333333]">&bull;</span>
                                    <form action="{{ route('mitras.destroy', $mitra) }}" method="POST" onsubmit="return confirm('Soft-delete this partner?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-[#ee0000] hover:underline font-medium">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                            No mitra records match your filter criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mitras->hasPages())
        <div class="p-4 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
            {{ $mitras->links() }}
        </div>
        @endif
    </div>

    <!-- Import CSV Modal -->
    <div id="import-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs hidden">
        <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-6 max-w-md w-full shadow-lg border border-[#ebebeb] dark:border-[#262626] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
                <h3 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Import Partners from CSV</h3>
                <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')" class="text-[#888888] dark:text-[#707070] hover:text-black dark:hover:text-white">✕</button>
            </div>

            <div class="flex items-center justify-between p-3 rounded-md bg-[#fafafa] dark:bg-[#141414] border border-[#ebebeb] dark:border-[#262626] text-sm">
                <span class="text-[#666666] dark:text-[#a1a1a1]">Official format template:</span>
                <a href="{{ route('mitras.template') }}" class="font-mono text-[#0070f3] hover:underline font-medium">
                    Download .CSV
                </a>
            </div>

            <form action="{{ route('mitras.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">Select CSV File</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                        class="w-full text-sm text-[#4d4d4d] dark:text-[#a1a1a1] file:mr-3 file:py-2 file:px-3.5 file:rounded-md file:border file:border-[#ebebeb] dark:file:border-[#262626] file:text-sm file:font-medium file:bg-white dark:file:bg-[#141414] file:text-[#171717] dark:file:text-[#ededed] hover:file:bg-[#fafafa] dark:hover:file:bg-[#262626] border border-[#ebebeb] dark:border-[#262626] rounded-md p-1.5 bg-white dark:bg-[#141414]">
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-[#ebebeb] dark:border-[#262626]">
                    <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')"
                        class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#666666] dark:text-[#a1a1a1] text-sm font-medium hover:bg-[#fafafa] dark:hover:bg-[#141414]">
                        Cancel
                    </button>
                    <button type="submit" class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium">
                        Upload &amp; Process
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
