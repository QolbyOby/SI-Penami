@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-[#ebebeb]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">Kriteria & Pembobotan Otomatis (ROC)</h1>
            <p class="text-xs text-[#888888] mt-0.5">
                Evaluation criteria weights computed via Rank Order Centroid based on priority ordering.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs font-mono px-2.5 py-1 rounded-md border border-[#ebebeb] bg-white text-[#171717]">
                Total: <strong class="font-semibold">{{ number_format($totalActiveWeight * 100, 1) }}%</strong>
            </span>
            <a href="{{ route('criteria.create') }}"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium transition">
                <span>+ Add Criterion</span>
            </a>
        </div>
    </div>

    <!-- Criteria Table Card (Vercel Data Table style) -->
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] uppercase tracking-wider font-mono text-[11px] bg-[#fafafa]">
                        <th class="py-2.5 px-4 w-20 text-center">Rank</th>
                        <th class="py-2.5 px-4">Name</th>
                        <th class="py-2.5 px-4">Direction</th>
                        <th class="py-2.5 px-4 text-right">ROC Weight</th>
                        <th class="py-2.5 px-4 text-center">Status</th>
                        <th class="py-2.5 px-4 text-center w-28">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @forelse($criteria as $item)
                    <tr class="hover:bg-[#fafafa] transition {{ ! $item->is_active ? 'opacity-40' : '' }}">
                        <!-- Priority & Reorder Controls -->
                        <td class="py-3 px-4 text-center">
                            @if($item->is_active)
                            <div class="inline-flex items-center gap-1 font-mono">
                                <span class="font-semibold text-[#171717]">#{{ $item->priority_rank }}</span>
                                <div class="flex flex-col ml-1">
                                    <form action="{{ route('criteria.move-up', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Move Up" class="text-[#888888] hover:text-black disabled:opacity-20 leading-none" {{ $item->priority_rank <= 1 ? 'disabled' : '' }}>
                                            &utrif;
                                        </button>
                                    </form>
                                    <form action="{{ route('criteria.move-down', $item) }}" method="POST">
                                        @csrf
                                        <button type="submit" title="Move Down" class="text-[#888888] hover:text-black disabled:opacity-20 leading-none" {{ $item->priority_rank >= $activeCriteria->count() ? 'disabled' : '' }}>
                                            &dtrif;
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @else
                                <span class="text-[11px] text-[#888888] font-mono">—</span>
                            @endif
                        </td>

                        <!-- Name & Subcriteria -->
                        <td class="py-3 px-4">
                            <span class="text-sm font-medium text-[#171717] block">{{ $item->name }}</span>
                            @if($item->description)
                                <span class="text-xs text-[#888888] block truncate max-w-md">{{ $item->description }}</span>
                            @endif
                            @if($item->subCriteria->isNotEmpty())
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @foreach($item->subCriteria as $sub)
                                        <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[#f5f5f5] text-[#4d4d4d] border border-[#ebebeb]">
                                            {{ $sub->label }}: {{ $sub->value }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>

                        <!-- Direction Badge -->
                        <td class="py-3 px-4">
                            @if($item->attribute === 'benefit')
                                <span class="inline-flex items-center gap-1 text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] bg-[#fafafa] text-[#171717]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#0070f3]"></span>
                                    Tinggi = Baik
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[11px] font-mono px-2 py-0.5 rounded border border-[#ebebeb] bg-[#fafafa] text-[#4d4d4d]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#888888]"></span>
                                    Rendah = Baik
                                </span>
                            @endif
                        </td>

                        <!-- Weight -->
                        <td class="py-3 px-4 text-right font-mono">
                            <span class="text-xs font-semibold text-[#171717]">{{ $item->weight_percentage }}</span>
                            <span class="text-[10px] text-[#888888] block">({{ number_format((float) $item->weight, 4) }})</span>
                        </td>

                        <!-- Status -->
                        <td class="py-3 px-4 text-center">
                            <form action="{{ route('criteria.toggle-status', $item) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="text-[11px] font-mono px-2 py-0.5 rounded border transition {{ $item->is_active ? 'border-[#ebebeb] bg-white text-black hover:bg-[#f5f5f5]' : 'border-dashed border-[#a1a1a1] text-[#888888]' }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>

                        <!-- Actions -->
                        <td class="py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('criteria.edit', $item) }}" class="text-xs text-[#666666] hover:text-black font-medium">
                                    Edit
                                </a>
                                <span class="text-[#ebebeb]">&bull;</span>
                                <form action="{{ route('criteria.destroy', $item) }}" method="POST" onsubmit="return confirm('Delete criterion?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-[#ee0000] hover:underline">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-[#888888]">
                            No criteria defined yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
