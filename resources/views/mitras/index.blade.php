@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-[#ebebeb]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">Mitra Statistik</h1>
            <p class="text-xs text-[#888888] mt-0.5">Directory of registered field statistical partners (total: {{ $totalAll }}).</p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('import-modal').classList.remove('hidden')"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md border border-[#ebebeb] bg-white hover:bg-[#fafafa] text-[#171717] text-xs font-medium transition">
                <span>Import CSV</span>
            </button>
            <a href="{{ route('mitras.create') }}"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium transition">
                <span>+ Add Mitra</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-lg p-3 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form method="GET" action="{{ route('mitras.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 text-xs">
            <div class="sm:col-span-5">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by NIK, name, district..."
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

            <div class="sm:col-span-2">
                <select name="status" class="w-full h-8 px-2 rounded-md border border-[#ebebeb] text-[#171717] bg-white focus:outline-none focus:border-black">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="trashed" {{ request('status') === 'trashed' ? 'selected' : '' }}>Trashed</option>
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="flex-1 h-8 rounded-md bg-black text-white text-xs font-medium hover:bg-neutral-800 transition">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'district', 'status']))
                    <a href="{{ route('mitras.index') }}" class="h-8 px-2.5 rounded-md border border-[#ebebeb] text-[#888888] hover:text-black hover:bg-[#fafafa] flex items-center justify-center transition">✕</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-lg border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-[#ebebeb] text-[#888888] uppercase tracking-wider font-mono text-[11px] bg-[#fafafa]">
                        <th class="py-2.5 px-4 w-12 text-center">#</th>
                        <th class="py-2.5 px-4 w-36">NIK</th>
                        <th class="py-2.5 px-4">Name</th>
                        <th class="py-2.5 px-4">District</th>
                        <th class="py-2.5 px-4 w-32">Phone</th>
                        <th class="py-2.5 px-4 text-center w-24">Status</th>
                        <th class="py-2.5 px-4 text-center w-28">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#ebebeb]">
                    @forelse($mitras as $index => $mitra)
                    <tr class="hover:bg-[#fafafa] transition {{ $mitra->trashed() ? 'opacity-40' : (! $mitra->is_active ? 'opacity-60' : '') }}">
                        <td class="py-3 px-4 text-center font-mono text-[#888888]">
                            {{ $mitras->firstItem() + $index }}
                        </td>
                        <td class="py-3 px-4 font-mono text-[#4d4d4d]">
                            {{ $mitra->nik }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="font-medium text-[#171717] block">{{ $mitra->name }}</span>
                            @if($mitra->address)
                                <span class="text-[11px] text-[#888888] truncate block max-w-sm">{{ $mitra->address }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-[#4d4d4d]">
                            {{ $mitra->district }}
                        </td>
                        <td class="py-3 px-4 font-mono text-[#888888]">
                            {{ $mitra->phone ?? '—' }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($mitra->trashed())
                                <span class="text-[10px] font-mono text-[#ee0000] border border-[#ee0000]/30 px-1.5 py-0.5 rounded">Trashed</span>
                            @else
                                <form action="{{ route('mitras.toggle-status', $mitra) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                        class="text-[11px] font-mono px-2 py-0.5 rounded border transition {{ $mitra->is_active ? 'border-[#ebebeb] bg-white text-black hover:bg-[#f5f5f5]' : 'border-dashed border-[#a1a1a1] text-[#888888]' }}">
                                        {{ $mitra->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                @if($mitra->trashed())
                                    <form action="{{ route('mitras.restore', $mitra->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs text-[#0070f3] hover:underline">Restore</button>
                                    </form>
                                @else
                                    <a href="{{ route('mitras.edit', $mitra) }}" class="text-xs text-[#666666] hover:text-black font-medium">Edit</a>
                                    <span class="text-[#ebebeb]">&bull;</span>
                                    <form action="{{ route('mitras.destroy', $mitra) }}" method="POST" onsubmit="return confirm('Soft-delete this partner?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-[#ee0000] hover:underline">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-xs text-[#888888]">
                            No mitra records match your filter criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mitras->hasPages())
        <div class="p-3 border-t border-[#ebebeb] bg-[#fafafa]">
            {{ $mitras->links() }}
        </div>
        @endif
    </div>

    <!-- Import CSV Modal -->
    <div id="import-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs hidden">
        <div class="bg-white rounded-lg p-6 max-w-md w-full shadow-lg border border-[#ebebeb] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#ebebeb]">
                <h3 class="text-sm font-semibold text-[#171717]">Import Partners from CSV</h3>
                <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')" class="text-[#888888] hover:text-black">✕</button>
            </div>

            <div class="flex items-center justify-between p-2.5 rounded-md bg-[#fafafa] border border-[#ebebeb] text-xs">
                <span class="text-[#666666]">Official format template:</span>
                <a href="{{ route('mitras.template') }}" class="font-mono text-[#0070f3] hover:underline">
                    Download .CSV
                </a>
            </div>

            <form action="{{ route('mitras.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-[#4d4d4d] mb-1.5">Select CSV File</label>
                    <input type="file" name="csv_file" accept=".csv,.txt" required
                        class="w-full text-xs text-[#4d4d4d] file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-[#ebebeb] file:text-xs file:font-medium file:bg-white file:text-[#171717] hover:file:bg-[#fafafa] border border-[#ebebeb] rounded-md p-1 bg-white">
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#ebebeb]">
                    <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden')"
                        class="h-8 px-3 rounded-md border border-[#ebebeb] text-[#666666] text-xs font-medium hover:bg-[#fafafa]">
                        Cancel
                    </button>
                    <button type="submit" class="h-8 px-3.5 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium">
                        Upload &amp; Process
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
