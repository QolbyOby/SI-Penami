@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Laporan &amp; Perangkingan Akhir</h1>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">
                Mitra performance rankings ordered by SAW preference value (V).
            </p>
        </div>

        @if($period)
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.export-csv', $period) }}"
                class="h-8 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] hover:bg-[#fafafa] dark:hover:bg-[#141414] text-[#171717] dark:text-[#ededed] text-xs font-medium flex items-center transition">
                Export CSV
            </a>
            <a href="{{ route('reports.print', $period) }}" target="_blank"
                class="h-8 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-xs font-medium flex items-center transition">
                Print Official PDF &rarr;
            </a>
        </div>
        @endif
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-3 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 text-xs">
            <div class="sm:col-span-4">
                <select name="period_id" onchange="this.form.submit()" class="w-full h-8 px-2 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] font-medium focus:outline-none focus:border-black dark:focus:border-white">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $period && $period->id == $p->id ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search candidate name or NIK..."
                    class="w-full h-8 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white">
            </div>

            <div class="sm:col-span-3">
                <select name="district" class="w-full h-8 px-2 rounded-md border border-[#ebebeb] dark:border-[#262626] text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
                    <option value="">All Districts</option>
                    @foreach($districts as $d)
                        <option value="{{ $d }}" {{ request('district') === $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-1 flex items-center gap-1">
                <button type="submit" class="w-full h-8 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-xs font-medium transition">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Ranked Table -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] dark:border-[#262626] text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-[11px] bg-[#fafafa] dark:bg-[#141414]">
                        <th class="py-2.5 px-4 w-16 text-center">Rank</th>
                        <th class="py-2.5 px-4 w-36">NIK</th>
                        <th class="py-2.5 px-4">Name</th>
                        <th class="py-2.5 px-4">District</th>
                        <th class="py-2.5 px-4 text-right">V Score</th>
                        <th class="py-2.5 px-4 text-center w-40">Recommendation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb] dark:divide-[#262626]">
                    @forelse($sawResults as $res)
                    <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                        <td class="py-3 px-4 text-center font-mono font-medium text-[#171717] dark:text-[#ededed]">
                            #{{ $res->rank }}
                        </td>
                        <td class="py-3 px-4 font-mono text-[#888888] dark:text-[#707070]">
                            {{ $res->mitra->nik }}
                        </td>
                        <td class="py-3 px-4 font-medium text-[#171717] dark:text-[#ededed]">
                            {{ $res->mitra->name }}
                        </td>
                        <td class="py-3 px-4 text-[#666666] dark:text-[#a1a1a1]">
                            {{ $res->mitra->district }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-semibold text-[#171717] dark:text-[#ededed]">
                            {{ number_format((float) $res->final_score, 3) }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414] text-[#4d4d4d] dark:text-[#a1a1a1]">
                                {{ $res->recommendation }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-[#888888] dark:text-[#707070]">
                            No ranking data available for this query.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sawResults instanceof \Illuminate\Pagination\LengthAwarePaginator && $sawResults->hasPages())
        <div class="p-3 border-t border-[#ebebeb] dark:border-[#262626] bg-[#fafafa] dark:bg-[#141414]">
            {{ $sawResults->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
