<?php

namespace Database\Seeders;

use App\Models\Mitra;
use App\Models\SpkSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BpsRolesAndSobatSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'email' => 'viewer@bps.go.id',
                'name' => 'Dr. H. Bambang Widjanarko, M.Si. (Viewer)',
                'role' => 'viewer',
            ],
            [
                'email' => 'ketuatim@bps.go.id',
                'name' => 'Ir. Ratna Dewi Puspita (Ketua Tim)',
                'role' => 'ketua_tim',
            ],
            [
                'email' => 'pegawai@bps.go.id',
                'name' => 'Andi Setiawan, S.ST (Pegawai PML)',
                'role' => 'pegawai',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => Hash::make('password'),
                ]
            );
        }

        foreach (Mitra::withTrashed()->orderBy('id')->get() as $idx => $mitra) {
            if (! $mitra->id_sobat) {
                $slug = trim(strtolower((string) preg_replace('/[^a-z0-9]+/i', '.', $mitra->name)), '.');
                $mitra->update([
                    'id_sobat' => sprintf('SOBAT-3201-%04d', $idx + 1),
                    'email' => $mitra->email ?: ($slug.'.'.$mitra->id.'@sobat.bps.go.id'),
                ]);
            }
        }

        SpkSetting::bumpCacheVersion();
    }
}
