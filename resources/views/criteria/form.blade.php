@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between pb-2 border-b border-[#ebebeb]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717]">
                {{ $isEdit ? 'Edit Criterion' : 'New Criterion' }}
            </h1>
            <p class="text-xs text-[#888888] mt-0.5">
                Define the criterion name, priority ranking for ROC, and measurement direction.
            </p>
        </div>
        <a href="{{ route('criteria.index') }}" class="text-xs font-medium text-[#666666] hover:text-black transition">
            &larr; Back
        </a>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-lg p-6 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form action="{{ $isEdit ? route('criteria.update', $criterion) : route('criteria.store') }}" method="POST" class="space-y-5">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Name -->
            <div>
                <label for="name" class="block text-xs font-medium text-[#4d4d4d] mb-1.5">
                    Criterion Name <span class="text-[#ee0000]">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $criterion->name) }}" required
                    class="w-full h-10 px-3 rounded-md border border-[#ebebeb] text-sm text-[#171717] bg-white placeholder-[#888888] focus:outline-none focus:border-black focus:ring-1 focus:ring-black transition"
                    placeholder="e.g. Kualitas & Kelengkapan Data">
            </div>

            <!-- 2. Priority Rank (ROC) -->
            <div>
                <label for="priority_rank" class="block text-xs font-medium text-[#4d4d4d] mb-1.5">
                    Priority Order (ROC Rank) <span class="text-[#ee0000]">*</span>
                </label>
                <select id="priority_rank" name="priority_rank" required
                    class="w-full h-10 px-3 rounded-md border border-[#ebebeb] text-sm text-[#171717] bg-white focus:outline-none focus:border-black focus:ring-1 focus:ring-black transition font-mono">
                    @for($p = 1; $p <= $maxPriority; $p++)
                        <option value="{{ $p }}" {{ old('priority_rank', $criterion->priority_rank) == $p ? 'selected' : '' }}>
                            #{{ $p }} {{ $p === 1 ? '— Highest Priority (Largest Weight)' : '' }}
                        </option>
                    @endfor
                </select>
                <p class="text-[11px] text-[#888888] font-mono mt-1">Weight will be recalculated automatically using the ROC formula.</p>
            </div>

            <!-- 3. Direction (Segmented Radio) -->
            <div>
                <label class="block text-xs font-medium text-[#4d4d4d] mb-1.5">
                    Evaluation Direction <span class="text-[#ee0000]">*</span>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2.5 p-3 rounded-md border cursor-pointer transition select-none has-checked:border-black has-checked:bg-[#fafafa] border-[#ebebeb] hover:border-[#a1a1a1]">
                        <input type="radio" name="attribute" value="benefit" {{ old('attribute', $criterion->attribute) === 'benefit' ? 'checked' : '' }}
                            class="w-4 h-4 text-black focus:ring-black border-[#ebebeb]">
                        <div>
                            <span class="text-xs font-medium text-[#171717] block">Tinggi = Baik (Benefit)</span>
                            <span class="text-[11px] text-[#888888]">Higher values earn higher scores</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 rounded-md border cursor-pointer transition select-none has-checked:border-black has-checked:bg-[#fafafa] border-[#ebebeb] hover:border-[#a1a1a1]">
                        <input type="radio" name="attribute" value="cost" {{ old('attribute', $criterion->attribute) === 'cost' ? 'checked' : '' }}
                            class="w-4 h-4 text-black focus:ring-black border-[#ebebeb]">
                        <div>
                            <span class="text-xs font-medium text-[#171717] block">Rendah = Baik (Cost)</span>
                            <span class="text-[11px] text-[#888888]">Lower values (errors, delays) are preferred</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 4. Description -->
            <div>
                <label for="description" class="block text-xs font-medium text-[#4d4d4d] mb-1.5">
                    Description (Optional)
                </label>
                <textarea id="description" name="description" rows="2"
                    class="w-full p-3 rounded-md border border-[#ebebeb] text-xs text-[#171717] bg-white placeholder-[#888888] focus:outline-none focus:border-black focus:ring-1 focus:ring-black transition"
                    placeholder="Brief evaluation guideline...">{{ old('description', $criterion->description) }}</textarea>
            </div>

            <!-- 5. Status -->
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $criterion->is_active ?? true) ? 'checked' : '' }}
                    class="w-4 h-4 rounded border-[#ebebeb] text-black focus:ring-black">
                <label for="is_active" class="text-xs text-[#4d4d4d] cursor-pointer">Active criterion</label>
            </div>

            <div class="pt-4 border-t border-[#ebebeb] flex items-center justify-end gap-2">
                <a href="{{ route('criteria.index') }}" class="h-9 px-3.5 rounded-md border border-[#ebebeb] bg-white text-xs font-medium text-[#4d4d4d] hover:bg-[#fafafa] transition flex items-center">
                    Cancel
                </a>
                <button type="submit" class="h-9 px-4 rounded-md bg-black hover:bg-neutral-800 text-white text-xs font-medium transition">
                    {{ $isEdit ? 'Save Changes' : 'Create Criterion' }}
                </button>
            </div>
        </form>
    </div>

    @if($isEdit)
    <!-- Sub-criteria Guidelines -->
    <div class="bg-white rounded-lg p-5 border border-[#ebebeb] shadow-[0_1px_2px_rgba(0,0,0,0.04)] space-y-3">
        <h3 class="text-sm font-semibold text-[#171717]">Sub-Criteria Scale Guidelines</h3>

        <form action="{{ route('criteria.sub-criteria.store', $criterion) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-end pt-1">
            @csrf
            <div>
                <label class="block text-[11px] font-medium text-[#666666] mb-1">Scale Label</label>
                <input type="text" name="label" required placeholder="e.g. Sangat Baik"
                    class="w-full h-8 px-2.5 rounded-md border border-[#ebebeb] text-xs text-[#171717] bg-white focus:outline-none focus:border-black">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-[#666666] mb-1">Score Value (&gt; 0)</label>
                <input type="number" step="0.01" min="0.01" name="value" required placeholder="100"
                    class="w-full h-8 px-2.5 rounded-md border border-[#ebebeb] text-xs font-mono text-[#171717] bg-white focus:outline-none focus:border-black">
            </div>
            <button type="submit" class="h-8 px-3 rounded-md bg-black text-white text-xs font-medium hover:bg-neutral-800 transition">
                + Add Rule
            </button>
        </form>

        <div class="divide-y divide-[#ebebeb] pt-2">
            @foreach($criterion->subCriteria as $sub)
            <div class="py-2 flex items-center justify-between text-xs">
                <span class="text-[#171717]">{{ $sub->label }}</span>
                <div class="flex items-center gap-3">
                    <span class="font-mono text-xs text-[#888888]">{{ $sub->value }}</span>
                    <form action="{{ route('sub-criteria.destroy', $sub) }}" method="POST" onsubmit="return confirm('Delete scale?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[#ee0000] text-xs hover:underline">Remove</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endsection
