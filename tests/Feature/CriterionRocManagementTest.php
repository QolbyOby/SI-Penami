<?php

use App\Models\Criterion;
use App\Models\User;
use App\Services\RocWeightService;

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin BPS',
        'email' => 'admin@bps.go.id',
        'password' => bcrypt('password'),
        'role' => 'admin',
    ]);
});

test('admin can view criteria page', function () {
    $response = $this->actingAs($this->admin)->get(route('criteria.index'));
    $response->assertStatus(200);
    $response->assertSee('Kriteria & Pembobotan Otomatis (ROC)', false);
});

test('can create criterion without code and automatically calculate ROC weights', function () {
    $response = $this->actingAs($this->admin)->post(route('criteria.store'), [
        'name' => 'Kualitas Data',
        'priority_rank' => 1,
        'attribute' => 'benefit',
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('criteria.index'));
    $this->assertDatabaseHas('criteria', [
        'name' => 'Kualitas Data',
        'priority_rank' => 1,
        'attribute' => 'benefit',
    ]);

    $criterion = Criterion::where('name', 'Kualitas Data')->first();
    // With 1 criterion, weight must be 1.0000 (100%)
    expect((float) $criterion->weight)->toBe(1.0);
});

test('multiple criteria receive correct ROC weights and sum to exactly 1.0000', function () {
    $service = app(RocWeightService::class);

    Criterion::create(['name' => 'Kualitas', 'priority_rank' => 1, 'attribute' => 'benefit', 'is_active' => true]);
    Criterion::create(['name' => 'Kapabilitas', 'priority_rank' => 2, 'attribute' => 'benefit', 'is_active' => true]);
    Criterion::create(['name' => 'Kedisiplinan', 'priority_rank' => 3, 'attribute' => 'benefit', 'is_active' => true]);
    Criterion::create(['name' => 'Error Rate', 'priority_rank' => 4, 'attribute' => 'cost', 'is_active' => true]);

    $service->recalculateActiveWeights();

    $active = Criterion::where('is_active', true)->orderBy('priority_rank')->get();
    expect($active)->toHaveCount(4);

    $sum = (float) $active->sum('weight');
    expect(abs($sum - 1.0))->toBeLessThan(0.0001);

    // Priority 1 must be strictly greater than Priority 2, etc.
    expect($active[0]->weight)->toBeGreaterThan($active[1]->weight);
    expect($active[1]->weight)->toBeGreaterThan($active[2]->weight);
    expect($active[2]->weight)->toBeGreaterThan($active[3]->weight);
});

test('deactivating criterion recalculates remaining criteria weights to 1.0000', function () {
    $c1 = Criterion::create(['name' => 'C1', 'priority_rank' => 1, 'attribute' => 'benefit', 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'C2', 'priority_rank' => 2, 'attribute' => 'benefit', 'is_active' => true]);
    $c3 = Criterion::create(['name' => 'C3', 'priority_rank' => 3, 'attribute' => 'cost', 'is_active' => true]);

    app(RocWeightService::class)->recalculateActiveWeights();

    // Toggle c2 to inactive
    $this->actingAs($this->admin)->post(route('criteria.toggle-status', $c2));

    $c2->refresh();
    expect($c2->is_active)->toBeFalse();
    expect((float) $c2->weight)->toBe(0.0);

    $active = Criterion::where('is_active', true)->get();
    $sum = (float) $active->sum('weight');
    expect(abs($sum - 1.0))->toBeLessThan(0.0001);
});

test('admin can set min_score passing grade threshold on criterion', function () {
    $response = $this->actingAs($this->admin)->post(route('criteria.store'), [
        'name' => 'Attitude',
        'priority_rank' => 1,
        'attribute' => 'benefit',
        'min_score' => 70.00,
        'is_active' => 1,
    ]);

    $response->assertRedirect(route('criteria.index'));
    $this->assertDatabaseHas('criteria', [
        'name' => 'Attitude',
        'min_score' => 70.00,
    ]);

    $criterion = Criterion::where('name', 'Attitude')->first();
    expect((float) $criterion->min_score)->toBe(70.0);
});

test('admin can deactivate criterion via update form when checkbox is unchecked', function () {
    $c1 = Criterion::create(['name' => 'Kualitas', 'priority_rank' => 1, 'attribute' => 'benefit', 'is_active' => true]);
    $c2 = Criterion::create(['name' => 'Attitude', 'priority_rank' => 2, 'attribute' => 'benefit', 'is_active' => true]);

    $this->actingAs($this->admin)->put(route('criteria.update', $c2), [
        'name' => 'Attitude',
        'priority_rank' => 2,
        'attribute' => 'benefit',
        'min_score' => 60,
    ])->assertRedirect(route('criteria.index'));

    $c2->refresh();
    expect($c2->is_active)->toBeFalse();
    expect((float) $c2->weight)->toBe(0.0);
});
