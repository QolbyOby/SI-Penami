@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between pb-2 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">
                {{ $isEdit ? 'Edit Criterion' : 'New Criterion' }}
            </h1>
            <p class="text-xs text-[#888888] dark:text-[#707070] mt-0.5">
                Define the criterion name, priority ranking for ROC, and measurement direction.
            </p>
        </div>
        <a href="{{ route('criteria.index') }}" class="text-xs font-medium text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white transition">
            &larr; Back
        </a>
    </div>

    <!-- Main Card -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-6 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form action="{{ $isEdit ? route('criteria.update', $criterion) : route('criteria.store') }}" method="POST" class="space-y-5">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Name -->
            <div>
                <label for="name" class="block text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Criterion Name <span class="text-[#ee0000]">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $criterion->name) }}" required
                    class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                    placeholder="e.g. Kualitas & Kelengkapan Data">
            </div>

            <!-- 2. Priority Rank (ROC) -->
            <div>
                <label for="priority_rank" class="block text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Priority Order (ROC Rank) <span class="text-[#ee0000]">*</span>
                </label>
                <select id="priority_rank" name="priority_rank" required
                    class="w-full h-10 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition font-mono">
                    @for($p = 1; $p <= $maxPriority; $p++)
                        <option value="{{ $p }}" {{ old('priority_rank', $criterion->priority_rank) == $p ? 'selected' : '' }}>
                            #{{ $p }} {{ $p === 1 ? '— Highest Priority (Largest Weight)' : '' }}
                        </option>
                    @endfor
                </select>
                <p class="text-[11px] text-[#888888] dark:text-[#707070] font-mono mt-1">Weight will be recalculated automatically using the ROC formula.</p>
            </div>

            <!-- 3. Direction (Segmented Radio) -->
            <div>
                <label class="block text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Evaluation Direction <span class="text-[#ee0000]">*</span>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2.5 p-3 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                        <input type="radio" name="attribute" value="benefit" {{ old('attribute', $criterion->attribute) === 'benefit' ? 'checked' : '' }}
                            class="w-4 h-4 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                        <div>
                            <span class="text-xs font-medium text-[#171717] dark:text-[#ededed] block">Tinggi = Baik (Benefit)</span>
                            <span class="text-[11px] text-[#888888] dark:text-[#707070]">Higher values earn higher scores</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                        <input type="radio" name="attribute" value="cost" {{ old('attribute', $criterion->attribute) === 'cost' ? 'checked' : '' }}
                            class="w-4 h-4 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                        <div>
                            <span class="text-xs font-medium text-[#171717] dark:text-[#ededed] block">Rendah = Baik (Cost)</span>
                            <span class="text-[11px] text-[#888888] dark:text-[#707070]">Lower values (errors, delays) are preferred</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 4. Description -->
            <div>
                <label for="description" class="block text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Description (Optional)
                </label>
                <textarea id="description" name="description" rows="2"
                    class="w-full p-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                    placeholder="Brief evaluation guideline...">{{ old('description', $criterion->description) }}</textarea>
            </div>

            <!-- 5. Status -->
            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $criterion->is_active ?? true) ? 'checked' : '' }}
                    class="w-4 h-4 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                <label for="is_active" class="text-xs text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Active criterion</label>
            </div>

            <div class="pt-4 border-t border-[#ebebeb] dark:border-[#262626] flex items-center justify-end gap-2">
                <a href="{{ route('criteria.index') }}" class="h-9 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-xs font-medium text-[#4d4d4d] dark:text-[#a1a1a1] hover:bg-[#fafafa] dark:hover:bg-[#141414] transition flex items-center">
                    Cancel
                </a>
                <button type="submit" class="h-9 px-4 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-xs font-medium transition">
                    {{ $isEdit ? 'Save Changes' : 'Create Criterion' }}
                </button>
            </div>
        </form>
    </div>

    @if($isEdit)
    <!-- Sub-criteria Guidelines -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-5 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] space-y-3">
        <h3 class="text-sm font-semibold text-[#171717] dark:text-[#ededed]">Sub-Criteria Scale Guidelines</h3>

        <form action="{{ route('criteria.sub-criteria.store', $criterion) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-end pt-1">
            @csrf
            <div>
                <label class="block text-[11px] font-medium text-[#666666] dark:text-[#a1a1a1] mb-1">Scale Label</label>
                <input type="text" name="label" required placeholder="e.g. Sangat Baik"
                    class="w-full h-8 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
            </div>
            <div>
                <label class="block text-[11px] font-medium text-[#666666] dark:text-[#a1a1a1] mb-1">Score Value (&gt; 0)</label>
                <input type="number" step="0.01" min="0.01" name="value" required placeholder="100"
                    class="w-full h-8 px-2.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
            </div>
            <button type="submit" class="h-8 px-3 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-xs font-medium hover:bg-neutral-800 dark:hover:bg-neutral-200 transition">
                + Add Rule
            </button>
        </form>

        <div class="divide-y divide-[#ebebeb] dark:divide-[#262626] pt-2">
            @foreach($criterion->subCriteria as $sub)
            <div class="py-2 flex items-center justify-between text-xs">
                <span class="text-[#171717] dark:text-[#ededed]">{{ $sub->label }}</span>
                <div class="flex items-center gap-3">
                    <span class="font-mono text-xs text-[#888888] dark:text-[#707070]">{{ $sub->value }}</span>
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
