<?php

use App\Models\Criterion;
use App\Models\Evaluation;
use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin BPS',
        'email' => 'admin-bps-test@bps.go.id',
        'password' => bcrypt('password'),
        'role' => 'admin',
    ]);
});

test('period stores year hierarchy, supports update, and detects overlapping schedules with shared mitras', function () {
    $m1 = Mitra::create(['nik' => '3201010000001001', 'name' => 'Mitra Bentrok', 'district' => 'Cibinong']);

    // Buat kegiatan 1: 15 Feb - 31 Mar 2026
    $this->actingAs($this->admin)->post(route('periods.store'), [
        'year' => 2026,
        'survey_name' => 'Susenas Maret 2026',
        'start_date' => '2026-02-15',
        'end_date' => '2026-03-31',
        'status' => 'open',
        'mitra_ids' => [$m1->id],
    ])->assertRedirect(route('periods.index'));

    // Buat kegiatan 2: 15 Mar - 30 Apr 2026 (beririsan di pertengahan-akhir Maret)
    $this->actingAs($this->admin)->post(route('periods.store'), [
        'year' => 2026,
        'survey_name' => 'Sakernas 2026',
        'start_date' => '2026-03-15',
        'end_date' => '2026-04-30',
        'status' => 'open',
        'mitra_ids' => [$m1->id],
    ])->assertRedirect(route('periods.index'));

    $p1 = EvaluationPeriod::where('survey_name', 'Susenas Maret 2026')->firstOrFail();
    $p2 = EvaluationPeriod::where('survey_name', 'Sakernas 2026')->firstOrFail();

    expect($p1->year)->toBe(2026);
    expect($p1->restrict_mitras)->toBeTrue();

    // Update status periode lewat edit form
    $this->actingAs($this->admin)->put(route('periods.update', $p2), [
        'year' => 2026,
        'survey_name' => $p2->survey_name,
        'start_date' => '2026-03-15',
        'end_date' => '2026-04-30',
        'status' => 'closed',
    ])->assertRedirect(route('periods.index'));

    $p2->refresh();
    expect($p2->status)->toBe('closed');

    // Verifikasi halaman Periode mendeteksi irisan jadwal & petugas bentrok
    $response = $this->actingAs($this->admin)->get(route('periods.index', ['year' => 2026]));
    $response->assertStatus(200);
    $overlaps = $response->viewData('overlapsByPeriod');

    expect($overlaps[$p1->id])->toHaveCount(1);
    expect($overlaps[$p1->id][0]['name'])->toBe('Sakernas 2026');
    expect($overlaps[$p1->id][0]['shared_mitras'])->toContain('Mitra Bentrok');
    $response->assertSee('irisan jadwal');
    $response->assertDontSee('Snapshot tersimpan');
    $response->assertDontSee('Irisan dengan');
});

test('assigning subset of master mitras restricts evaluation view and saw calculation, and saves open-text notes', function () {
    $c1 = Criterion::create(['name' => 'Kualitas', 'priority_rank' => 1, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Kapabilitas', 'priority_rank' => 2, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);

    $m1 = Mitra::create(['nik' => '3201010000002001', 'name' => 'Peserta Terpilih 1', 'district' => 'Cibinong']);
    $m2 = Mitra::create(['nik' => '3201010000002002', 'name' => 'Peserta Terpilih 2', 'district' => 'Bogor']);
    $m3 = Mitra::create(['nik' => '3201010000002003', 'name' => 'Bukan Peserta', 'district' => 'Ciawi']);

    $period = EvaluationPeriod::create([
        'year' => 2026,
        'survey_name' => 'Susenas Subset',
        'start_date' => '2026-02-01',
        'end_date' => '2026-02-28',
        'status' => 'open',
    ]);

    // Validasi: tidak boleh input ID mitra yang tidak ada di Master
    $this->actingAs($this->admin)->post(route('periods.assign-mitras', $period), [
        'mitra_ids' => [999999],
    ])->assertSessionHasErrors('mitra_ids.0');

    // Tetapkan hanya m1 dan m2
    $this->actingAs($this->admin)->post(route('periods.assign-mitras', $period), [
        'mitra_ids' => [$m1->id, $m2->id],
    ])->assertRedirect();

    $evalPage = $this->actingAs($this->admin)->get(route('evaluations.index', ['period_id' => $period->id]));
    $evalPage->assertStatus(200);
    $evalPage->assertSee('Peserta Terpilih 1');
    $evalPage->assertSee('Peserta Terpilih 2');
    $evalPage->assertSee("scores[{$m1->id}][{$c1->id}]");
    $evalPage->assertSee("scores[{$m2->id}][{$c1->id}]");
    $evalPage->assertDontSee("scores[{$m3->id}][{$c1->id}]");

    // Input nilai + catatan narasi open-text sekaligus Simpan & Proses SAW
    $this->actingAs($this->admin)->post(route('evaluations.store-bulk'), [
        'evaluation_period_id' => $period->id,
        'run_saw' => '1',
        'scores' => [
            $m1->id => [$c1->id => 90, $c2->id => 85],
            $m2->id => [$c1->id => 75, $c2->id => 80],
        ],
        'notes' => [
            $m1->id => 'Responden sangat kooperatif, dokumen selesai lebih cepat',
            $m2->id => 'Perlu pendampingan pengisian modul B',
        ],
    ])->assertRedirect(route('calculations.show', $period));

    // Pastikan hanya 2 peserta yang masuk SAW dan catatan tersimpan
    expect(SawResult::where('evaluation_period_id', $period->id)->count())->toBe(2);

    $matrixPage = $this->actingAs($this->admin)->get(route('calculations.show', $period));
    $matrixPage->assertStatus(200);
    $matrixPage->assertSee('Responden sangat kooperatif, dokumen selesai lebih cepat');
    $matrixPage->assertSee('Perlu pendampingan pengisian modul B');
});

test('cumulative ranking includes all master mitras with N/A for 0 activities, modal history, and > 5 activities filter', function () {
    $mOverload = Mitra::create(['nik' => '3201010000003001', 'name' => 'Mitra Overload 6 Kegiatan', 'district' => 'Cibinong']);
    $mInactiveEval = Mitra::create(['nik' => '3201010000003002', 'name' => 'Mitra Belum Ikut Kegiatan', 'district' => 'Citeureup']);

    // Buat 6 kegiatan di tahun 2026 agar mOverload terlibat di > 5 kegiatan
    for ($i = 1; $i <= 6; $i++) {
        $p = EvaluationPeriod::create([
            'year' => 2026,
            'survey_name' => "Survei Ke-{$i}",
            'start_date' => sprintf('2026-%02d-01', $i),
            'end_date' => sprintf('2026-%02d-20', $i),
            'status' => $i === 6 ? 'open' : 'closed',
        ]);

        SawResult::create([
            'evaluation_period_id' => $p->id,
            'mitra_id' => $mOverload->id,
            'normalized_scores' => [],
            'weighted_scores' => [],
            'final_score' => 0.900,
            'rank' => 1,
            'status' => 'passed',
            'recommendation' => 'Sangat Layak',
            'notes' => "Catatan kegiatan {$i}",
            'calculated_at' => now(),
        ]);
    }

    // Mode kumulatif menampilkan semua mitra termasuk N/A dan histori 6 kegiatan
    $resAll = $this->actingAs($this->admin)->get(route('reports.index', [
        'mode' => 'cumulative',
        'year' => 2026,
    ]));
    $resAll->assertStatus(200);
    $resAll->assertSee('Mitra Overload 6 Kegiatan');
    $resAll->assertSee('6 Kegiatan');
    $resAll->assertSee('0.900');
    $resAll->assertSee('Mitra Belum Ikut Kegiatan');
    $resAll->assertSee('Belum Dinilai');

    $histories = $resAll->viewData('mitraHistories');
    expect($histories[$mOverload->id]['activities_count'])->toBe(6);
    expect($histories[$mOverload->id]['items'])->toHaveCount(6);
    expect($histories[$mInactiveEval->id]['activities_count'])->toBe(0);

    // Filter > 5 kegiatan di halaman Perangkingan Akhir
    $resGt5 = $this->actingAs($this->admin)->get(route('reports.index', [
        'mode' => 'cumulative',
        'year' => 2026,
        'min_activities' => 'gt_5',
    ]));
    $resGt5->assertStatus(200);
    $resGt5->assertSee('Mitra Overload 6 Kegiatan');
    $resGt5->assertDontSee('Mitra Belum Ikut Kegiatan');

    // Filter > 5 kegiatan di halaman Master Mitra
    $mitraGt5 = $this->actingAs($this->admin)->get(route('mitras.index', [
        'year' => 2026,
        'min_activities' => 'gt_5',
    ]));
    $mitraGt5->assertStatus(200);
    $mitraGt5->assertSee('Mitra Overload 6 Kegiatan');
    $mitraGt5->assertDontSee('Mitra Belum Ikut Kegiatan');
});

test('workload mapping page displays schedule overlap calendar and matrix accessible to admin and viewer plus per-mitra event calendar', function () {
    $viewer = User::create([
        'name' => 'Viewer BPS',
        'email' => 'viewer-bps-test@bps.go.id',
        'password' => bcrypt('password'),
        'role' => 'viewer',
    ]);

    $mOverload = Mitra::create(['nik' => '3201010000004001', 'name' => 'Petugas Overload', 'district' => 'Cibinong']);
    $mUnassigned = Mitra::create(['nik' => '3201010000004002', 'name' => 'Petugas Kosong', 'district' => 'Citeureup']);

    // Buat 6 kegiatan di tahun 2026 (kegiatan 1 & 2 beririsan jadwal dan sama-sama melibatkan Petugas Overload)
    for ($i = 1; $i <= 6; $i++) {
        $start = $i === 2 ? '2026-01-10' : sprintf('2026-%02d-01', $i);
        $end = $i === 2 ? '2026-02-15' : sprintf('2026-%02d-20', $i);

        $p = EvaluationPeriod::create([
            'year' => 2026,
            'survey_name' => "Survei Beban {$i}",
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'closed',
            'restrict_mitras' => true,
        ]);

        $p->assignedMitras()->attach($mOverload->id, ['is_assigned' => true, 'notes' => "Catatan {$i}"]);

        SawResult::create([
            'evaluation_period_id' => $p->id,
            'mitra_id' => $mOverload->id,
            'normalized_scores' => [],
            'weighted_scores' => [],
            'final_score' => 0.850,
            'rank' => 1,
            'status' => 'passed',
            'recommendation' => 'Sangat Layak',
            'notes' => "Catatan {$i}",
            'calculated_at' => now(),
        ]);
    }

    // Dapat diakses oleh Admin maupun Viewer
    foreach ([$this->admin, $viewer] as $actor) {
        $res = $this->actingAs($actor)->get(route('workloads.index', ['year' => 2026]));
        $res->assertStatus(200);
        $res->assertSee('Kalender Kegiatan &amp; Pemerataan Beban Kerja Mitra', false);
        $res->assertSee('Matriks Mapping Petugas &times; Kegiatan Survei', false);
        $res->assertSee('>2026<', false);
        $res->assertSee('Bentrok dengan');
        $res->assertSee('Petugas Overload');
        $res->assertSee('Overload (&gt; 5 Kegiatan)', false);
        $res->assertSee('Petugas Kosong');
        $res->assertSee('Belum Dilibatkan (N/A)');

        $summary = $res->viewData('summary');
        expect($summary['overload_count'])->toBe(1);
        expect($summary['unassigned_count'])->toBe(1);
        expect($summary['overlap_pairs'])->toBe(1);
    }

    // Uji filter bentrok jadwal & kalender event per nama mitra
    $conflictRes = $this->actingAs($viewer)->get(route('workloads.index', [
        'year' => 2026,
        'load_status' => 'conflict',
    ]));
    $conflictRes->assertStatus(200);
    $conflictRes->assertSee('Petugas Overload');
    $conflictRes->assertDontSee(route('mitras.show', $mUnassigned));
    expect($conflictRes->viewData('mitraRows')->pluck('mitra.name')->all())->toBe(['Petugas Overload']);

    $perMitraCal = $this->actingAs($viewer)->get(route('workloads.index', [
        'year' => 2026,
        'mitra_id' => $mUnassigned->id,
    ]));
    $perMitraCal->assertStatus(200);
    $perMitraCal->assertSee('Kalender Event &amp; Bentrok: Petugas Kosong', false);
    expect($perMitraCal->viewData('timelinePeriods'))->toBeEmpty();
});

test('four-role rbac and admin user management enforce exact permissions', function () {
    $viewer = User::create(['name' => 'Viewer', 'email' => 'v-rbac@bps.go.id', 'password' => bcrypt('password'), 'role' => 'viewer']);
    $ketua = User::create(['name' => 'Ketua', 'email' => 'k-rbac@bps.go.id', 'password' => bcrypt('password'), 'role' => 'ketua_tim']);
    $pegawai = User::create(['name' => 'Pegawai', 'email' => 'p-rbac@bps.go.id', 'password' => bcrypt('password'), 'role' => 'pegawai']);

    $mitra = Mitra::create(['nik' => '3201010000005001', 'name' => 'Mitra RBAC', 'district' => 'Cibinong']);
    $period = EvaluationPeriod::create([
        'year' => 2026,
        'survey_name' => 'Periode RBAC',
        'start_date' => '2026-04-01',
        'end_date' => '2026-04-30',
        'status' => 'open',
    ]);

    // Viewer: semua tampilan GET boleh, semua edit/POST dilarang (403)
    $this->actingAs($viewer)->get(route('criteria.index'))->assertOk();
    $this->actingAs($viewer)->get(route('mitras.index'))->assertOk();
    $this->actingAs($viewer)->get(route('periods.index'))->assertOk();
    $this->actingAs($viewer)->get(route('evaluations.index'))->assertOk();
    $this->actingAs($viewer)->get(route('reports.index'))->assertOk();
    $this->actingAs($viewer)->get(route('workloads.index'))->assertOk();
    $this->actingAs($viewer)->get(route('users.index'))->assertForbidden();
    $this->actingAs($viewer)->post(route('mitras.store'), [])->assertForbidden();
    $this->actingAs($viewer)->post(route('evaluations.store-bulk'), ['evaluation_period_id' => $period->id])->assertForbidden();

    // Ketua Tim: boleh pilih peserta, evaluasi, matriks SAW & laporan perangkingan; dilarang kriteria/mitra/periode/beban kerja/Users
    $this->actingAs($ketua)->get(route('reports.index'))->assertOk();
    $this->actingAs($ketua)->get(route('criteria.index'))->assertForbidden();
    $this->actingAs($ketua)->get(route('mitras.index'))->assertForbidden();
    $this->actingAs($ketua)->get(route('mitras.show', $mitra))->assertForbidden();
    $this->actingAs($ketua)->get(route('periods.index'))->assertForbidden();
    $this->actingAs($ketua)->get(route('workloads.index'))->assertForbidden();
    $this->actingAs($ketua)->post(route('periods.assign-mitras', $period), ['mitra_ids' => [$mitra->id]])->assertRedirect();
    $this->actingAs($ketua)->post(route('mitras.store'), [])->assertForbidden();
    $this->actingAs($ketua)->get(route('users.index'))->assertForbidden();

    // Pegawai: boleh penilaian, matriks SAW, perangkingan akhir & kalender beban kerja; dilarang assign-mitras/master/kriteria/periode/users
    $this->actingAs($pegawai)->get(route('evaluations.index'))->assertOk();
    $this->actingAs($pegawai)->get(route('calculations.index'))->assertOk();
    $this->actingAs($pegawai)->get(route('reports.index'))->assertOk();
    $this->actingAs($pegawai)->get(route('workloads.index'))->assertOk();
    $this->actingAs($pegawai)->get(route('criteria.index'))->assertForbidden();
    $this->actingAs($pegawai)->get(route('mitras.index'))->assertForbidden();
    $this->actingAs($pegawai)->get(route('periods.index'))->assertForbidden();
    $this->actingAs($pegawai)->post(route('periods.assign-mitras', $period), [])->assertForbidden();

    // Admin CRUD Akun User
    $this->actingAs($this->admin)->post(route('users.store'), [
        'name' => 'Pegawai Baru',
        'email' => 'baru@bps.go.id',
        'role' => 'pegawai',
        'password' => 'secret123',
    ])->assertRedirect(route('users.index'));

    $created = User::where('email', 'baru@bps.go.id')->firstOrFail();
    expect($created->role)->toBe('pegawai');

    $this->actingAs($this->admin)->put(route('users.update', $created), [
        'name' => 'Ketua Baru',
        'email' => 'baru@bps.go.id',
        'role' => 'ketua_tim',
    ])->assertRedirect(route('users.index'));
    expect($created->fresh()->role)->toBe('ketua_tim');

    $this->actingAs($this->admin)->delete(route('users.destroy', $created))->assertRedirect(route('users.index'));
    expect(User::where('email', 'baru@bps.go.id')->exists())->toBeFalse();
});

test('audit trail, id_sobat csv import, dynamic cutoffs, merged notes modal data, and cache bump work together', function () {
    $pegawai = User::create(['name' => 'Pegawai Penilai', 'email' => 'pegawai-audit@bps.go.id', 'password' => bcrypt('password'), 'role' => 'pegawai']);
    $ketua = User::create(['name' => 'Ketua Validator', 'email' => 'ketua-audit@bps.go.id', 'password' => bcrypt('password'), 'role' => 'ketua_tim']);

    $c1 = Criterion::create(['name' => 'Kualitas', 'priority_rank' => 1, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $m1 = Mitra::create(['nik' => '3201010000006001', 'id_sobat' => 'SOBAT-6001', 'email' => 'm6001@sobat.bps.go.id', 'name' => 'Mitra Sobat 1', 'district' => 'Cibinong']);
    $m2 = Mitra::create(['nik' => '3201010000006002', 'id_sobat' => 'SOBAT-6002', 'email' => 'm6002@sobat.bps.go.id', 'name' => 'Mitra Email 2', 'district' => 'Bogor']);

    $p1 = EvaluationPeriod::create(['year' => 2026, 'survey_name' => 'Susenas 2026', 'start_date' => '2026-03-01', 'end_date' => '2026-03-31', 'status' => 'open']);
    $p2 = EvaluationPeriod::create(['year' => 2026, 'survey_name' => 'Sakernas 2026', 'start_date' => '2026-08-01', 'end_date' => '2026-08-31', 'status' => 'open']);

    $initialVersion = \App\Models\SpkSetting::cacheVersion();

    // Pegawai menilai m1 dan m2 pada p1
    $this->actingAs($pegawai)->post(route('evaluations.store-bulk'), [
        'evaluation_period_id' => $p1->id,
        'scores' => [
            $m1->id => [$c1->id => 80],
            $m2->id => [$c1->id => 90],
        ],
        'notes' => [
            $m1->id => 'Bagus pada Susenas',
            $m2->id => '',
        ],
    ])->assertRedirect();

    expect(\App\Models\SpkSetting::cacheVersion())->toBeGreaterThan($initialVersion);

    // Ketua Tim hanya mengubah nilai m1 -> hanya m1 yg mencatat updated_by = Ketua Validator; m2 tidak berubah
    $this->actingAs($ketua)->post(route('evaluations.store-bulk'), [
        'evaluation_period_id' => $p1->id,
        'run_saw' => '1',
        'scores' => [
            $m1->id => [$c1->id => 88],
            $m2->id => [$c1->id => 90],
        ],
        'notes' => [
            $m1->id => 'Bagus pada Susenas (tervalidasi)',
            $m2->id => '',
        ],
    ])->assertRedirect(route('calculations.show', $p1));

    $evalView = $this->actingAs($this->admin)->get(route('evaluations.index', ['period_id' => $p1->id]));
    $auditLogs = $evalView->viewData('auditLogs');
    expect($auditLogs[$m1->id]['assessed_by_name'])->toBe('Pegawai Penilai');
    expect($auditLogs[$m1->id]['updated_by_name'])->toBe('Ketua Validator');
    expect($auditLogs[$m2->id]['assessed_by_name'])->toBe('Pegawai Penilai');
    expect($auditLogs[$m2->id]['updated_by_name'])->toBeNull();

    // Impor CSV Master Mitra dengan id_sobat & email
    $csvMaster = "nik,id_sobat,email,name,phone,district,address\n3201010000006003,SOBAT-6003,m6003@sobat.bps.go.id,Mitra Master Impor,0812000003,Cibinong,Jl. Raya\n";
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('master_sobat.csv', $csvMaster);
    $this->actingAs($this->admin)->post(route('mitras.import'), ['csv_file' => $file])->assertRedirect(route('mitras.index'));
    expect(Mitra::where('id_sobat', 'SOBAT-6003')->where('email', 'm6003@sobat.bps.go.id')->exists())->toBeTrue();

    // Penilaian kegiatan p2 via form store-bulk
    $this->actingAs($ketua)->post(route('evaluations.store-bulk'), [
        'evaluation_period_id' => $p2->id,
        'run_saw' => '1',
        'scores' => [
            $m1->id => [$c1->id => 92],
            $m2->id => [$c1->id => 84],
        ],
        'notes' => [
            $m1->id => 'Konsisten di Sakernas',
            $m2->id => '',
        ],
    ])->assertRedirect(route('calculations.show', $p2));

    // Verifikasi gabungan catatan non-empty di ReportController (m1 punya 2 catatan, m2 punya 0 catatan)
    $reportRes = $this->actingAs($this->admin)->get(route('reports.index', ['mode' => 'cumulative', 'year' => 2026]));
    $reportRes->assertOk();
    $notesMap = $reportRes->viewData('mitraNotesMap');
    expect($notesMap[$m1->id]['items'])->toHaveCount(2);
    expect($notesMap[$m2->id]['items'])->toHaveCount(0);

    // Admin update cut-offs via UI endpoint
    $this->actingAs($this->admin)->post(route('criteria.cutoffs.update'), [
        'excellent_cutoff' => 0.850,
        'recommended_cutoff' => 0.700,
    ])->assertRedirect(route('criteria.index'));

    expect(\App\Models\SpkSetting::current()->excellent_cutoff)->toBe(0.85);
});

test('database cache round-trip works on criteria, reports, and workloads without incomplete class errors', function () {
    $c1 = Criterion::create(['name' => 'Kualitas Cache', 'priority_rank' => 1, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $m1 = Mitra::create(['nik' => '3201010000007001', 'name' => 'Mitra Cache DB', 'district' => 'Cibinong']);
    $p = EvaluationPeriod::create(['year' => 2026, 'survey_name' => 'Survei Cache', 'start_date' => '2026-05-01', 'end_date' => '2026-05-31', 'status' => 'open']);

    Evaluation::create(['evaluation_period_id' => $p->id, 'mitra_id' => $m1->id, 'criterion_id' => $c1->id, 'score' => 88]);
    app(\App\Services\SawCalculationService::class)->calculateForPeriod($p);

    config(['cache.default' => 'database']);
    \Illuminate\Support\Facades\Cache::forgetDriver(['array', 'database']);
    \Illuminate\Support\Facades\Cache::store('database')->flush();

    try {
        // Request pertama = cache miss (mengisi tabel cache), Request kedua = cache hit (deserialize Laravel 13)
        foreach ([1, 2] as $attempt) {
            expect(\App\Models\SpkSetting::current())->toBeInstanceOf(\App\Models\SpkSetting::class);

            $this->actingAs($this->admin)->get(route('criteria.index'))->assertOk();
            $this->actingAs($this->admin)->get(route('reports.index', ['mode' => 'cumulative', 'year' => 2026]))->assertOk();
            $this->actingAs($this->admin)->get(route('workloads.index', ['year' => 2026]))->assertOk();
        }
    } finally {
        \Illuminate\Support\Facades\Cache::store('database')->flush();
        config(['cache.default' => 'array']);
        \Illuminate\Support\Facades\Cache::forgetDriver(['database']);
    }
});

test('creating criterion can include sub-criteria scales and displays tooltip on criteria and evaluations', function () {
    $this->actingAs($this->admin)->post(route('criteria.store'), [
        'name' => 'Ketepatan Jadwal',
        'priority_rank' => 1,
        'attribute' => 'benefit',
        'min_score' => 60,
        'is_active' => 1,
        'description' => 'Ketepatan waktu pengumpulan dokumen survei.',
        'sub_criteria' => [
            ['label' => 'Sangat Baik', 'value' => 95],
            ['label' => 'Baik', 'value' => 80],
            ['label' => '', 'value' => ''],
        ],
    ])->assertRedirect(route('criteria.index'));

    $criterion = Criterion::where('name', 'Ketepatan Jadwal')->with('subCriteria')->firstOrFail();
    expect($criterion->subCriteria)->toHaveCount(2);
    expect($criterion->subCriteria->pluck('label')->all())->toBe(['Sangat Baik', 'Baik']);

    $this->actingAs($this->admin)
        ->get(route('criteria.index'))
        ->assertOk()
        ->assertSee('data-crit-tip-trigger', false)
        ->assertSee('Skala')
        ->assertSee('>2<', false)
        ->assertSee('Ketepatan waktu pengumpulan dokumen survei.')
        ->assertSee('Sangat Baik');

    EvaluationPeriod::create([
        'year' => 2026,
        'survey_name' => 'Survei Skala',
        'start_date' => '2026-06-01',
        'end_date' => '2026-06-30',
        'status' => 'open',
    ]);
    Mitra::create(['nik' => '3201010000008001', 'name' => 'Mitra Skala', 'district' => 'Cibinong']);

    $this->actingAs($this->admin)
        ->get(route('evaluations.index'))
        ->assertOk()
        ->assertSee('Panduan Skala Sub-Kriteria Penilaian')
        ->assertSee("scale-criterion-{$criterion->id}", false)
        ->assertDontSee('data-eval-tip-trigger', false)
        ->assertSee('Sangat Baik');
});

test('evaluation edits record full append-only audit logs with criterion names and old-to-new diffs', function () {
    $pegawai = User::factory()->create(['name' => 'Pegawai Penilai', 'role' => 'pegawai']);
    $ketua = User::factory()->create(['name' => 'Ketua Tim Review', 'role' => 'ketua_tim']);

    $c1 = Criterion::create(['name' => 'Kualitas Data', 'priority_rank' => 1, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Ketepatan Waktu', 'priority_rank' => 2, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $mitra = Mitra::create(['nik' => '3201010000009001', 'name' => 'Mitra Audit Log', 'district' => 'Cibinong']);
    $period = EvaluationPeriod::create([
        'year' => 2026,
        'survey_name' => 'Survei Audit Log',
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-31',
        'status' => 'open',
    ]);

    // 1. Input awal oleh pegawai
    $this->actingAs($pegawai)->post(route('evaluations.store-bulk'), [
        'evaluation_period_id' => $period->id,
        'scores' => [
            $mitra->id => [
                $c1->id => 75,
                $c2->id => 80,
            ],
        ],
        'notes' => [
            $mitra->id => 'Catatan awal',
        ],
    ])->assertRedirect();

    // 2. Edit hanya c1 dan catatan oleh ketua tim (c2 tetap 80 — tidak boleh tercatat sebagai perubahan)
    $this->actingAs($ketua)->post(route('evaluations.store-bulk'), [
        'evaluation_period_id' => $period->id,
        'scores' => [
            $mitra->id => [
                $c1->id => 90,
                $c2->id => 80,
            ],
        ],
        'notes' => [
            $mitra->id => 'Sudah diverifikasi ketua tim',
        ],
    ])->assertRedirect();

    $logs = \App\Models\EvaluationLog::query()
        ->where('evaluation_period_id', $period->id)
        ->where('mitra_id', $mitra->id)
        ->orderBy('id')
        ->get();

    // 3 input awal (c1, c2, catatan) + 2 perubahan (c1, catatan) = 5 log
    expect($logs)->toHaveCount(5);

    $updatedC1 = $logs->first(fn ($l) => $l->action === 'updated' && $l->criterion_id === $c1->id);
    expect($updatedC1)->not->toBeNull();
    expect($updatedC1->user_id)->toBe($ketua->id);
    expect($updatedC1->field_name)->toBe('Kualitas Data');
    expect($updatedC1->old_value)->toBe('75');
    expect($updatedC1->new_value)->toBe('90');

    // c2 tidak berubah pada submit kedua
    expect($logs->where('action', 'updated')->where('criterion_id', $c2->id))->toHaveCount(0);

    $res = $this->actingAs($ketua)->get(route('evaluations.index', ['period_id' => $period->id]));
    $res->assertOk()
        ->assertSee('Riwayat')
        ->assertSee('>5<', false)
        ->assertDontSee('Riwayat (5)')
        ->assertDontSee('Kolom:')
        ->assertDontSee('Dinilai:');

    $periodLogs = $res->viewData('periodEvaluationLogs');
    expect($res->viewData('totalPeriodLogs'))->toBe(5);
    expect($periodLogs)->toHaveCount(5);
    expect(collect($periodLogs)->pluck('mitra_name')->unique()->all())->toBe(['Mitra Audit Log']);
    expect(collect($periodLogs)->pluck('actor')->unique()->all())->toContain('Pegawai Penilai', 'Ketua Tim Review');
});

test('reports page filters period dropdown by selected year, auto-submits district filter, and supports cumulative csv & pdf exports', function () {
    $c1 = Criterion::create(['name' => 'Kualitas Report', 'priority_rank' => 1, 'attribute' => 'benefit', 'min_score' => 60, 'is_active' => true]);
    $m1 = Mitra::create(['nik' => '3201010000009501', 'name' => 'Mitra Cibinong', 'district' => 'Cibinong']);
    $m2 = Mitra::create(['nik' => '3201010000009502', 'name' => 'Mitra Dramaga', 'district' => 'Dramaga']);

    $p2025 = EvaluationPeriod::create([
        'year' => 2025,
        'survey_name' => 'Sakernas 2025',
        'start_date' => '2025-02-01',
        'end_date' => '2025-02-28',
        'status' => 'closed',
    ]);
    $p2026 = EvaluationPeriod::create([
        'year' => 2026,
        'survey_name' => 'Susenas 2026',
        'start_date' => '2026-03-01',
        'end_date' => '2026-03-31',
        'status' => 'open',
    ]);

    Evaluation::create(['evaluation_period_id' => $p2025->id, 'mitra_id' => $m1->id, 'criterion_id' => $c1->id, 'score' => 80]);
    Evaluation::create(['evaluation_period_id' => $p2026->id, 'mitra_id' => $m1->id, 'criterion_id' => $c1->id, 'score' => 92]);
    app(\App\Services\SawCalculationService::class)->calculateForPeriod($p2025);
    app(\App\Services\SawCalculationService::class)->calculateForPeriod($p2026);

    // 1. Pilih tahun 2026 di tab Per Kegiatan Survei walau period_id lama dari 2025 masih terkirim -> hanya tampil periode 2026
    $periodRes = $this->actingAs($this->admin)->get(route('reports.index', [
        'mode' => 'period',
        'year' => '2026',
        'period_id' => $p2025->id,
    ]));
    $periodRes->assertOk()
        ->assertSee('Susenas 2026')
        ->assertDontSee('Sakernas 2025')
        ->assertSee('data-select-submit="true"', false)
        ->assertSee('name="district"', false);

    expect($periodRes->viewData('periods')->pluck('id')->all())->toBe([$p2026->id]);
    expect($periodRes->viewData('period')->id)->toBe($p2026->id);

    // 2. Tab Akumulatif menampilkan tombol Ekspor CSV & Cetak PDF Resmi
    $cumRes = $this->actingAs($this->admin)->get(route('reports.index', [
        'mode' => 'cumulative',
        'year' => '2026',
        'district' => 'Cibinong',
    ]));
    $cumRes->assertOk()
        ->assertSee(route('reports.cumulative.export-csv', ['year' => '2026', 'district' => 'Cibinong']))
        ->assertSee(route('reports.cumulative.print', ['year' => '2026', 'district' => 'Cibinong']));

    // 3. Ekspor CSV akumulatif terfilter kecamatan
    $csvRes = $this->actingAs($this->admin)->get(route('reports.cumulative.export-csv', [
        'year' => '2026',
        'district' => 'Cibinong',
    ]));
    $csvRes->assertOk();
    expect($csvRes->getContent())->toContain('Mitra Cibinong');
    expect($csvRes->getContent())->not->toContain('Mitra Dramaga');

    // 4. Cetak PDF akumulatif terfilter kecamatan
    $printRes = $this->actingAs($this->admin)->get(route('reports.cumulative.print', [
        'year' => '2026',
        'district' => 'Cibinong',
    ]));
    $printRes->assertOk()
        ->assertSee('LAPORAN PERANGKINGAN AKUMULATIF KINERJA MITRA STATISTIK')
        ->assertSee('Mitra Cibinong')
        ->assertDontSee('Mitra Dramaga');
});
