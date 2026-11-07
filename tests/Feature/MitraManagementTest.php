<?php

use App\Models\Mitra;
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
