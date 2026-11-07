@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between pb-3 border-b border-[#ebebeb] dark:border-[#262626]">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">
                {{ $isEdit ? 'Edit Mitra Record' : 'New Mitra Record' }}
            </h1>
            <p class="text-sm text-[#888888] dark:text-[#707070] mt-1">
                Register or update partner bio information.
            </p>
        </div>
        <a href="{{ route('mitras.index') }}" class="text-sm font-medium text-[#666666] dark:text-[#a1a1a1] hover:text-black dark:hover:text-white transition">
            &larr; Back
        </a>
    </div>

    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg p-6 border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form action="{{ $isEdit ? route('mitras.update', $mitra) : route('mitras.store') }}" method="POST" class="space-y-5">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="nik" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    NIK (Nomor Induk Kependudukan) <span class="text-[#ee0000]">*</span>
                </label>
                <input type="text" id="nik" name="nik" value="{{ old('nik', $mitra->nik) }}" required maxlength="16" minlength="16"
                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                    placeholder="3201010000000001">
                <span class="text-xs text-[#888888] dark:text-[#707070] font-mono mt-1 block">16-digit unique Indonesian ID.</span>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Full Name <span class="text-[#ee0000]">*</span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name', $mitra->name) }}" required
                    class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                    placeholder="e.g. Ahmad Fauzi Ridwan">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="district" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                        District (Wilayah Tugas) <span class="text-[#ee0000]">*</span>
                    </label>
                    <input type="text" id="district" name="district" value="{{ old('district', $mitra->district) }}" required
                        class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                        placeholder="e.g. Kecamatan Cibinong">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                        Phone / WhatsApp
                    </label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $mitra->phone) }}"
                        class="w-full h-10 px-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                        placeholder="081234567890">
                </div>
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1.5">
                    Address
                </label>
                <textarea id="address" name="address" rows="2"
                    class="w-full p-3.5 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-white dark:bg-[#141414] placeholder-[#888888] dark:placeholder-[#707070] focus:outline-none focus:border-black dark:focus:border-white focus:ring-1 focus:ring-black dark:focus:ring-white transition"
                    placeholder="e.g. Jl. Mayor Oking No. 12 RT 01/02...">{{ old('address', $mitra->address) }}</textarea>
            </div>

            <div class="flex items-center gap-2.5 pt-1">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $mitra->is_active ?? true) ? 'checked' : '' }}
                    class="w-4.5 h-4.5 rounded border-[#ebebeb] dark:border-[#262626] text-black dark:text-white focus:ring-black dark:focus:ring-white bg-white dark:bg-[#141414]">
                <label for="is_active" class="text-sm text-[#4d4d4d] dark:text-[#a1a1a1] cursor-pointer">Active partner</label>
            </div>

            <div class="pt-4 border-t border-[#ebebeb] dark:border-[#262626] flex items-center justify-end gap-2.5">
                <a href="{{ route('mitras.index') }}" class="h-10 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] bg-white dark:bg-[#0a0a0a] text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] hover:bg-[#fafafa] dark:hover:bg-[#141414] transition flex items-center">
                    Cancel
                </a>
                <button type="submit" class="h-10 px-5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition">
                    {{ $isEdit ? 'Save Changes' : 'Create Mitra' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
