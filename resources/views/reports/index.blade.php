@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-2 border-b border-[#ebebeb]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">Laporan &amp; Perangkingan Akhir</h1>
            <p class="text-xs text-[#888888] mt-0.5">
                Mitra performance rankings ordered by SAW preference value (V).
            </p>
        </div>

        @if($period)
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.export-csv', $period) }}"
                class="h-8 px-3 rounded-md border border-[#ebebeb] bg-white hover:bg-[#fafafa] text-[#171717] text-xs font-medium flex items-center transition">
                Export CSV
            </a>
            <a href="{{ route('reports.print', $period) }}" target="_blank"
                class="h-8 px-3.5 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium flex items-center transition">
                Print Official PDF &rarr;
            </a>
        </div>
        @endif
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-lg p-3 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 text-xs">
            <div class="sm:col-span-4">
                <select name="period_id" onchange="this.form.submit()" class="w-full h-8 px-2 rounded-md border border-[#ebebeb] text-[#171717] bg-white font-medium focus:outline-none focus:border-black">
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $period && $period->id == $p->id ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-4">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search candidate name or NIK..."
                    class="w-full h-8 px-2.5 rounded-md border border-[#ebebeb] text-[#171717] bg-white placeholder-[#888888] focus:outline-none focus:border-black">
            </div>

            <div class="sm:col-span-3">
                <select name="district" class="w-full h-8 px-2 rounded-md border border-[#ebebeb] text-[#171717] bg-white focus:outline-none focus:border-black">
                    <option value="">All Districts</option>
                    @foreach($districts as $d)
                        <option value="{{ $d }}" {{ request('district') === $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-1 flex items-center gap-1">
                <button type="submit" class="w-full h-8 rounded-md bg-black text-white text-xs font-medium hover:bg-neutral-800 transition">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Ranked Table -->
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] uppercase tracking-wider font-mono text-[11px] bg-[#fafafa]">
                        <th class="py-2.5 px-4 w-16 text-center">Rank</th>
                        <th class="py-2.5 px-4 w-36">NIK</th>
                        <th class="py-2.5 px-4">Name</th>
                        <th class="py-2.5 px-4">District</th>
                        <th class="py-2.5 px-4 text-right">V Score</th>
                        <th class="py-2.5 px-4 text-center w-40">Recommendation</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @forelse($sawResults as $res)
                    <tr class="hover:bg-[#fafafa] transition">
                        <td class="py-3 px-4 text-center font-mono font-medium text-[#171717]">
                            #{{ $res->rank }}
                        </td>
                        <td class="py-3 px-4 font-mono text-[#888888]">
                            {{ $res->mitra->nik }}
                        </td>
                        <td class="py-3 px-4 font-medium text-[#171717]">
                            {{ $res->mitra->name }}
                        </td>
                        <td class="py-3 px-4 text-[#666666]">
                            {{ $res->mitra->district }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-semibold text-[#171717]">
                            {{ number_format((float) $res->final_score, 3) }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] bg-[#fafafa] text-[#4d4d4d]">
                                {{ $res->recommendation }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-[#888888]">
                            No ranking data available for this query.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sawResults instanceof \Illuminate\Pagination\LengthAwarePaginator && $sawResults->hasPages())
        <div class="p-3 border-t border-[#ebebeb] bg-[#fafafa]">
            {{ $sawResults->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
