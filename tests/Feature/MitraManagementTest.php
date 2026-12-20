<?php

use App\Models\EvaluationPeriod;
use App\Models\Mitra;
use App\Models\SawResult;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin BPS',
        'email' => 'admin@bps.go.id',
        'password' => bcrypt('password'),
        'role' => 'admin',
    ]);
});

test('admin can view mitras index', function () {
    Mitra::create([
        'nik' => '3201010000000001',
        'name' => 'Budi Santoso',
        'district' => 'Cibinong',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)->get(route('mitras.index'));
    $response->assertStatus(200);
    $response->assertSee('Budi Santoso');
});

test('nik must be 16 digits and unique', function () {
    Mitra::create([
        'nik' => '3201010000000001',
        'name' => 'Mitra 1',
        'district' => 'Cibinong',
    ]);

    // Test duplicate NIK
    $response = $this->actingAs($this->admin)->post(route('mitras.store'), [
        'nik' => '3201010000000001',
        'name' => 'Mitra 2',
        'district' => 'Cibinong',
    ]);
    $response->assertSessionHasErrors('nik');

    // Test short NIK
    $responseShort = $this->actingAs($this->admin)->post(route('mitras.store'), [
        'nik' => '12345',
        'name' => 'Mitra 3',
        'district' => 'Cibinong',
    ]);
    $responseShort->assertSessionHasErrors('nik');
});

test('mitra can be soft deleted and restored', function () {
    $mitra = Mitra::create([
        'nik' => '3201010000000002',
        'name' => 'Siti Rahma',
        'district' => 'Bogor Barat',
    ]);

    $this->actingAs($this->admin)->delete(route('mitras.destroy', $mitra));
    expect(Mitra::withTrashed()->find($mitra->id)->trashed())->toBeTrue();

    $this->actingAs($this->admin)->post(route('mitras.restore', $mitra->id));
    expect(Mitra::find($mitra->id))->not->toBeNull();
});

test('can import mitras from csv', function () {
    $csvContent = "nik,name,phone,district,address\n3201010000000010,Mitra Import 1,08111,Bogor,Alamat 1\n3201010000000011,Mitra Import 2,08222,Cibinong,Alamat 2\n";
    $file = UploadedFile::fake()->createWithContent('mitras.csv', $csvContent);

    $response = $this->actingAs($this->admin)->post(route('mitras.import'), [
        'csv_file' => $file,
    ]);

    $response->assertRedirect(route('mitras.index'));
    $this->assertDatabaseHas('mitras', ['nik' => '3201010000000010']);
    $this->assertDatabaseHas('mitras', ['nik' => '3201010000000011']);
});

test('admin can view mitra history and multi-event performance track record', function () {
    $mitra = Mitra::create([
        'nik' => '3201010000000099',
        'name' => 'Ahmad Multievent',
        'district' => 'Cibinong',
    ]);

    $p1 = EvaluationPeriod::create(['survey_name' => 'Susenas Maret 2026', 'start_date' => now(), 'end_date' => now()->addMonth(), 'status' => 'closed']);
    $p2 = EvaluationPeriod::create(['survey_name' => 'Sakernas Agustus 2026', 'start_date' => now(), 'end_date' => now()->addMonth(), 'status' => 'open']);

    SawResult::create([
        'evaluation_period_id' => $p1->id,
        'mitra_id' => $mitra->id,
        'normalized_scores' => [],
        'weighted_scores' => [],
        'final_score' => 0.850,
        'rank' => 1,
        'status' => 'passed',
        'recommendation' => 'Sangat Layak',
        'calculated_at' => now(),
    ]);

    SawResult::create([
        'evaluation_period_id' => $p2->id,
        'mitra_id' => $mitra->id,
        'normalized_scores' => [],
        'weighted_scores' => [],
        'final_score' => 0.750,
        'rank' => 3,
        'status' => 'passed',
        'recommendation' => 'Layak',
        'calculated_at' => now(),
    ]);

    $response = $this->actingAs($this->admin)->get(route('mitras.show', $mitra));
    $response->assertStatus(200);
    $response->assertSee('Ahmad Multievent');
    $response->assertSee('2');
    $response->assertSee('0.800'); // Rata-rata (0.850 + 0.750) / 2 = 0.800
    $response->assertSee('Susenas Maret 2026');
    $response->assertSee('Sakernas Agustus 2026');
});

test('admin can deactivate and reactivate mitra status via edit form', function () {
    $mitra = Mitra::create([
        'nik' => '3201010000000088',
        'name' => 'Mitra Status Uji',
        'district' => 'Cibinong',
        'is_active' => true,
    ]);

    // Unchecked checkbox without hidden input (is_active omitted)
    $this->actingAs($this->admin)->put(route('mitras.update', $mitra), [
        'nik' => $mitra->nik,
        'name' => $mitra->name,
        'district' => $mitra->district,
    ])->assertRedirect(route('mitras.index'));

    $mitra->refresh();
    expect($mitra->is_active)->toBeFalse();

    // Reactivate with is_active = '1'
    $this->actingAs($this->admin)->put(route('mitras.update', $mitra), [
        'nik' => $mitra->nik,
        'name' => $mitra->name,
        'district' => $mitra->district,
        'is_active' => '1',
    ])->assertRedirect(route('mitras.index'));

    $mitra->refresh();
    expect($mitra->is_active)->toBeTrue();

    // Deactivate with hidden input is_active = '0'
    $this->actingAs($this->admin)->put(route('mitras.update', $mitra), [
        'nik' => $mitra->nik,
        'name' => $mitra->name,
        'district' => $mitra->district,
        'is_active' => '0',
    ])->assertRedirect(route('mitras.index'));

    $mitra->refresh();
    expect($mitra->is_active)->toBeFalse();
});
