@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">
                {{ $isEdit ? 'Edit Criterion' : 'New Criterion' }}
            </h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">
                Define the criterion name, priority ranking for ROC, and measurement direction.
            </p>
        </div>
        <a href="{{ route('criteria.index') }}" class="text-sm font-medium text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white transition">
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
                <label for="name" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Criterion Name <span class="text-[#ee0000]">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $criterion->name) }}" required
                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                    placeholder="e.g. Kualitas & Kelengkapan Data">
            </div>

            <!-- 2. Priority Rank (ROC) -->
            <div>
                <label for="priority_rank" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Priority Order (ROC Rank) <span class="text-[#ee0000]">*</span>
                </label>
                <select id="priority_rank" name="priority_rank" required
                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition font-mono">
                    @for($p = 1; $p <= $maxPriority; $p++)
                        <option value="{{ $p }}" {{ old('priority_rank', $criterion->priority_rank) == $p ? 'selected' : '' }}>
                            #{{ $p }} {{ $p === 1 ? '— Highest Priority (Largest Weight)' : '' }}
                        </option>
                    @endfor
                </select>
                <p class="text-xs text-[#888888] dark:text-[#707070] font-mono mt-1.5">Weight will be recalculated automatically using the ROC formula.</p>
            </div>

            <!-- 3. Direction (Segmented Radio) -->
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Evaluation Direction <span class="text-[#ee0000]">*</span>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3.5 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                        <input type="radio" name="attribute" value="benefit" {{ old('attribute', $criterion->attribute) === 'benefit' ? 'checked' : '' }}
                            class="w-4.5 h-4.5 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                        <div>
                            <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] block">Tinggi = Baik (Benefit)</span>
                            <span class="text-xs text-[#888888] dark:text-[#707070]">Higher values earn higher scores</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3.5 rounded-md border cursor-pointer transition select-none has-checked:border-black dark:has-checked:border-white has-checked:bg-[#fafafa] dark:has-checked:bg-[#141414] border-[#ebebeb] dark:border-[#262626] hover:border-[#a1a1a1] dark:hover:border-[#404040]">
                        <input type="radio" name="attribute" value="cost" {{ old('attribute', $criterion->attribute) === 'cost' ? 'checked' : '' }}
                            class="w-4.5 h-4.5 text-black dark:text-white focus:ring-black dark:focus:ring-white border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#141414]">
                        <div>
                            <span class="text-sm font-medium text-[#171717] dark:text-[#ededed] block">Rendah = Baik (Cost)</span>
                            <span class="text-xs text-[#888888] dark:text-[#707070]">Lower values (errors, delays) are preferred</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 4. Batas Nilai Minimum (Passing Grade / Threshold) -->
            <div>
                <label for="min_score" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Batas Nilai Minimum (Passing Grade)
                </label>
                <div class="relative">
                    <input type="number" step="0.01" min="0" max="100" id="min_score" name="min_score" 
                        value="{{ old('min_score', $criterion->min_score ?? 60.00) }}"
                        class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition font-mono"
                        placeholder="60.00">
                </div>
                <p class="text-xs text-[#888888] dark:text-[#707070] mt-1.5">
                    Skor minimal kelulusan untuk kriteria ini. Jika skor mitra berada di bawah angka ini (misal Attitude &lt; 60), sistem otomatis menandai mitra dengan indikator merah (gugur syarat minimum).
                </p>
            </div>

            <!-- 4. Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Description (Optional)
                </label>
                <textarea id="description" name="description" rows="2"
                    class="w-full p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                    placeholder="Brief evaluation guideline...">{{ old('description', $criterion->description) }}</textarea>
            </div>

            <!-- 5. Status -->
            <div class="flex items-center gap-2.5 pt-1">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $criterion->is_active ?? true) ? 'checked' : '' }}
                    class="w-4.5 h-4.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                <label for="is_active" class="text-sm text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Active criterion</label>
            </div>

            <div class="pt-4 border-t border-[#ebebeb] dark:border-[#262626] flex items-center justify-end gap-2.5">
                <a href="{{ route('criteria.index') }}" class="h-10 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] hover:bg-[#fafafa] dark:hover:bg-[#141414] transition flex items-center">
                    Cancel
                </a>
                <button type="submit" class="h-10 px-5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    {{ $isEdit ? 'Save Changes' : 'Create Criterion' }}
                </button>
            </div>
        </form>
    </div>

    @if($isEdit)
    <!-- Sub-criteria Guidelines -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-6 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)] space-y-4">
        <h3 class="text-base font-semibold text-[#171717] dark:text-[#ededed]">Sub-Criteria Scale Guidelines</h3>

        <form action="{{ route('criteria.sub-criteria.store', $criterion) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end pt-1">
            @csrf
            <div>
                <label class="block text-xs font-medium text-[#666666] dark:text-[#a1a1a1] mb-1">Scale Label</label>
                <input type="text" name="label" required placeholder="e.g. Sangat Baik"
                    class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-[#666666] dark:text-[#a1a1a1] mb-1">Score Value (&gt; 0)</label>
                <input type="number" step="0.01" min="0.01" name="value" required placeholder="100"
                    class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] focus:outline-none focus:border-black dark:focus:border-white">
            </div>
            <button type="submit" class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium hover:bg-neutral-800 dark:hover:bg-neutral-200 transition">
                + Add Rule
            </button>
        </form>

        <div class="divide-y divide-[#ebebeb] dark:divide-[#262626] pt-2">
            @foreach($criterion->subCriteria as $sub)
            <div class="py-2.5 flex items-center justify-between text-sm">
                <span class="text-[#171717] dark:text-[#ededed] font-medium">{{ $sub->label }}</span>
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
