<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'kepala_bps', 'viewer', 'ketua_tim', 'pegawai') NOT NULL DEFAULT 'pegawai'");
        }

        DB::table('users')->where('role', 'kepala_bps')->update(['role' => 'viewer']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'viewer', 'ketua_tim', 'pegawai') NOT NULL DEFAULT 'pegawai'");
        }

        Schema::table('mitras', function (Blueprint $table) {
            $table->string('id_sobat', 50)->nullable()->unique()->after('nik');
            $table->string('email', 150)->nullable()->unique()->after('id_sobat');
        });

        Schema::table('evaluation_period_mitra', function (Blueprint $table) {
            $table->foreignId('assessed_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable()->after('assessed_by');
            $table->foreignId('updated_by')->nullable()->after('assessed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at_score')->nullable()->after('updated_by');
        });

        Schema::table('evaluation_periods', function (Blueprint $table) {
            $table->index(['year', 'start_date'], 'periods_year_start_idx');
        });

        Schema::create('spk_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('excellent_cutoff', 5, 3)->default(0.800);
            $table->decimal('recommended_cutoff', 5, 3)->default(0.650);
            $table->timestamps();
        });

        DB::table('spk_settings')->insert([
            'excellent_cutoff' => 0.800,
            'recommended_cutoff' => 0.650,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_settings');

        Schema::table('evaluation_periods', function (Blueprint $table) {
            $table->dropIndex('periods_year_start_idx');
        });

        Schema::table('evaluation_period_mitra', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('assessed_by');
            $table->dropColumn(['assessed_at', 'updated_at_score']);
        });

        Schema::table('mitras', function (Blueprint $table) {
            $table->dropUnique(['id_sobat']);
            $table->dropUnique(['email']);
            $table->dropColumn(['id_sobat', 'email']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'kepala_bps', 'viewer', 'ketua_tim', 'pegawai') NOT NULL DEFAULT 'admin'");
            DB::table('users')->where('role', 'viewer')->update(['role' => 'kepala_bps']);
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'kepala_bps') NOT NULL DEFAULT 'admin'");
        }
    }
};
