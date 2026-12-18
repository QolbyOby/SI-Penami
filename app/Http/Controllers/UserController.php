<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = (string) $request->query('role', '');
        $search = $request->string('search')->trim()->toString();

        $users = User::query()
            ->when($roleFilter !== '', fn ($q) => $q->where('role', $roleFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $title = 'Manajemen Akun & Role';

        return view('users.index', compact('title', 'users', 'roleCounts', 'roleFilter', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'viewer', 'ketua_tim', 'pegawai'])],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Akun "'.$validated['name'].'" berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'viewer', 'ketua_tim', 'pegawai'])],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($user->id === Auth::id() && $validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role Admin akun Anda sendiri.');
        }

        $passwordChanged = ! empty($validated['password']);
        $roleChanged = $user->role !== $validated['role'];

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if ($passwordChanged) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        if ($passwordChanged) {
            $user->forceFill(['remember_token' => Str::random(60)])->save();
        }

        if ($passwordChanged || $roleChanged) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($user->id === Auth::id(), fn ($q) => $q->where('id', '!=', $request->session()->getId()))
                ->delete();
        }

        return redirect()->route('users.index')
            ->with('success', 'Akun "'.$user->name.'" berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $userId = $user->id;
        $name = $user->name;

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $userId)
            ->delete();

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Akun "'.$name.'" berhasil dihapus.');
    }
}
