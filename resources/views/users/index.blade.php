@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3  ">
        <div>
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#171717] dark:text-[#ededed]">Manajemen Akun &amp; Role</h1>
        </div>

        <button type="button" onclick="openModal('create-user-modal')"
            class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-[#171717] hover:bg-neutral-800 text-white dark:bg-white dark:hover:bg-neutral-200 dark:text-black text-sm font-medium transition shrink-0">
            <span>+ Tambah Akun</span>
        </button>
    </div>

    <!-- Role Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        @foreach([
            ['key' => 'admin', 'label' => 'Admin', 'desc' => 'Kelola Master Data & Sistem'],
            ['key' => 'ketua_tim', 'label' => 'Ketua Tim', 'desc' => 'Pilih Mitra & Edit/Validasi Nilai'],
            ['key' => 'pegawai', 'label' => 'Pegawai', 'desc' => 'Input Nilai Penilaian'],
            ['key' => 'viewer', 'label' => 'Viewer', 'desc' => 'Semua Akses (Read-Only)'],
        ] as $card)
            <a href="{{ route('users.index', ['role' => $card['key']]) }}"
                class="bg-white flex flex-col justify-center gap-3  dark:bg-[#0a0a0a] rounded-lg border {{ $roleFilter === $card['key'] ? 'border-black dark:border-white' : 'border-[#ebebeb] dark:border-[#262626]' }} p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)] hover:border-black dark:hover:border-white transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-mono  tracking-wider text-[#888888] dark:text-[#707070]">{{ $card['label'] }}</span>
                </div>
                <span class="text-xl font-mono mt-1 font-semibold text-[#171717] dark:text-[#ededed]">{{ (int) ($roleCounts[$card['key']] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('users.index') }}"
        class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] p-3.5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau email..."
            class="w-full sm:flex-1 sm:min-w-[200px] h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm text-[#171717] dark:text-[#ededed] bg-[#fafafa] dark:bg-[#141414] focus:outline-none focus:border-[#767676]">
        @php
            $userRoleOptions = [
                ['value' => '', 'label' => 'Semua Role'],
                ['value' => 'admin', 'label' => 'Admin', 'count' => (int) ($roleCounts['admin'] ?? 0)],
                ['value' => 'ketua_tim', 'label' => 'Ketua Tim', 'count' => (int) ($roleCounts['ketua_tim'] ?? 0)],
                ['value' => 'pegawai', 'label' => 'Pegawai', 'count' => (int) ($roleCounts['pegawai'] ?? 0)],
                ['value' => 'viewer', 'label' => 'Viewer', 'count' => (int) ($roleCounts['viewer'] ?? 0)],
            ];
        @endphp
        <x-select name="role" :value="$roleFilter" :options="$userRoleOptions"
            :full-width="false" :mono="true" class="w-full sm:w-auto sm:min-w-[170px]" />
        <div class="flex items-center gap-2">
            <button type="submit" class="flex-1 sm:flex-none h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">
                Saring
            </button>
            @if($roleFilter !== '' || $search !== '')
                <a href="{{ route('users.index') }}" class="h-9 px-3 inline-flex items-center justify-center rounded-md border border-[#ebebeb] dark:border-[#262626] text-xs font-mono text-[#666666] dark:text-[#a1a1a1]">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Users Table -->
    <div class="bg-white dark:bg-[#0a0a0a] rounded-lg border border-[#ebebeb] dark:border-[#262626] shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div tabindex="0" role="region" aria-label="Tabel Manajemen Akun Pengguna" class="overflow-x-auto lg:overflow-visible">
            <table class="w-full text-left border-separate border-spacing-0 text-sm">
                <thead>
                    <tr class="text-[#888888] dark:text-[#707070] uppercase tracking-wider font-mono text-xs [&_th]:sticky [&_th]:top-0 lg:[&_th]:top-14 [&_th]:z-10 [&_th]:bg-[#fafafa] dark:[&_th]:bg-[#141414] [&_th]:border-b [&_th]:border-[#ebebeb] dark:[&_th]:border-[#262626] [&_th]:shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                        <th class="py-3 px-4 w-12 text-center rounded-tl-lg">#</th>
                        <th class="py-3 px-4">Nama Pengguna</th>
                        <th class="py-3 px-4">Email Login</th>
                        <th class="py-3 px-4 text-center">Role</th>
                        <th class="py-3 px-4 text-center w-16 rounded-tr-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody class="[&_td]:border-b [&_td]:border-[#ebebeb] dark:[&_td]:border-[#262626] [&_tr:last-child_td]:border-b-0">
                    @forelse($users as $index => $user)
                        @php
                            $editPayload = [
                                'id' => $user->id,
                                'name' => $user->name,
                                'email' => $user->email,
                                'role' => $user->role,
                            ];
                        @endphp
                        <tr class="hover:bg-[#fafafa] dark:hover:bg-[#141414] transition">
                            <td class="py-3.5 px-4 text-center font-mono text-[#888888] dark:text-[#707070]">
                                {{ $users->firstItem() + $index }}
                            </td>
                            <td class="py-3.5 px-4 font-medium text-[#171717] dark:text-[#ededed]">
                                {{ $user->name }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs text-[#666666] dark:text-[#a1a1a1]">
                                {{ $user->email }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @php
                                    $roleVariant = match ($user->role) {
                                        'admin' => 'dark',
                                        'ketua_tim' => 'blue',
                                        'pegawai' => 'amber',
                                        default => 'neutral',
                                    };
                                    $roleIcon = $user->role === 'admin' ? 'shield' : 'user';
                                @endphp
                                <x-badge :variant="$roleVariant" :icon="$roleIcon" :label="$user->roleLabel()" />
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <x-action-menu>
                                    <button type="button" role="menuitem"
                                        data-user="{{ json_encode($editPayload) }}"
                                        onclick="openEditUserModal(JSON.parse(this.dataset.user))"
                                        class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#171717] dark:text-[#ededed] hover:bg-[#fafafa] dark:hover:bg-[#1f1f1f] transition">
                                        <svg class="w-4 h-4 shrink-0 text-[#888888] dark:text-[#707070]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487Z" />
                                        </svg>
                                        <span>Ubah Akun</span>
                                    </button>
                                    @if($user->id !== Auth::id())
                                        <div class="my-1 border-t border-[#ebebeb] dark:border-[#262626]"></div>
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('Hapus akun ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" role="menuitem"
                                                class="flex items-center gap-2.5 w-full text-left px-3.5 py-2 text-sm text-[#ee0000] hover:bg-[#f7d4d6]/25 dark:hover:bg-[#ee0000]/10 transition">
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3" />
                                                </svg>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </x-action-menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-sm text-[#888888] dark:text-[#707070]">
                                Belum ada akun pengguna sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-5 py-3 border-t border-[#ebebeb] dark:border-[#262626]">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- Create User Modal -->
    <x-modal id="create-user-modal" title="Tambah Akun Pengguna" max-width="max-w-md">
        <form action="{{ route('users.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Nama Lengkap *</label>
                <input type="text" name="name" required class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm bg-white dark:bg-[#141414]">
            </div>
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Email *</label>
                <input type="email" name="email" required class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono bg-white dark:bg-[#141414]">
            </div>
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Role *</label>
                <select name="role" required class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm bg-white dark:bg-[#141414]">
                    <option value="pegawai">Pegawai (Input Nilai)</option>
                    <option value="ketua_tim">Ketua Tim (Peserta &amp; Edit Nilai)</option>
                    <option value="viewer">Viewer (All Akses No Edit)</option>
                    <option value="admin">Admin (Kelola Master &amp; Sistem)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Kata Sandi (Min. 6 Karakter) *</label>
                <input type="password" name="password" required minlength="6" class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm bg-white dark:bg-[#141414]">
            </div>
            <div class="pt-3 flex justify-end gap-2 border-t border-[#ebebeb] dark:border-[#262626]">
                <button type="button" onclick="closeModal('create-user-modal')" class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm">Batal</button>
                <button type="submit" class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">Simpan Akun</button>
            </div>
        </form>
    </x-modal>

    <!-- Edit User Modal -->
    <x-modal id="edit-user-modal" title="Ubah Akun & Role" max-width="max-w-md">
        <form id="edit-user-form" method="POST" class="space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Nama Lengkap *</label>
                <input type="text" id="edit-user-name" name="name" required class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm bg-white dark:bg-[#141414]">
            </div>
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Email *</label>
                <input type="email" id="edit-user-email" name="email" required class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm font-mono bg-white dark:bg-[#141414]">
            </div>
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Role *</label>
                <select id="edit-user-role" name="role" required class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm bg-white dark:bg-[#141414]">
                    <option value="pegawai">Pegawai (Input Nilai)</option>
                    <option value="ketua_tim">Ketua Tim (Peserta &amp; Edit Nilai)</option>
                    <option value="viewer">Viewer (All Akses No Edit)</option>
                    <option value="admin">Admin (Kelola Master &amp; Sistem)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-[#4d4d4d] dark:text-[#a1a1a1] mb-1">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diganti" class="w-full h-9 px-3 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm bg-white dark:bg-[#141414]">
            </div>
            <div class="pt-3 flex justify-end gap-2 border-t border-[#ebebeb] dark:border-[#262626]">
                <button type="button" onclick="closeModal('edit-user-modal')" class="h-9 px-4 rounded-md border border-[#ebebeb] dark:border-[#262626] text-sm">Batal</button>
                <button type="submit" class="h-9 px-4 rounded-md bg-[#171717] text-white dark:bg-white dark:text-black text-sm font-medium">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>
</div>

@php $usersUpdateTpl = route('users.update', ['user' => '__ID__']); @endphp
<script>
const usersUpdateTemplate = @json($usersUpdateTpl);

function openEditUserModal(data) {
    document.getElementById('edit-user-form').action = usersUpdateTemplate.replace('__ID__', data.id);
    document.getElementById('edit-user-name').value = data.name;
    document.getElementById('edit-user-email').value = data.email;
    document.getElementById('edit-user-role').value = data.role;
    openModal('edit-user-modal');
}
</script>
@endsection
