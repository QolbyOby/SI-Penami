<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.turnstile.site_key' => '0x4AAAAAAGu3BlYXRG3C1pXh',
        'services.turnstile.secret' => 'test-turnstile-secret',
        'services.turnstile.hostnames' => ['localhost', '127.0.0.1'],
    ]);

    $this->user = User::factory()->create([
        'email' => 'admin@bps.go.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
    ]);
});

test('login page renders the cloudflare turnstile widget with login action', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
    $response->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false);
    $response->assertSee('data-sitekey="0x4AAAAAAGu3BlYXRG3C1pXh"', false);
    $response->assertSee('data-action="login"', false);
});

test('login succeeds when turnstile siteverify returns valid success, action, and hostname', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'localhost',
        ], 200),
    ]);

    $response = $this->post(route('login.post'), [
        'email' => 'admin@bps.go.id',
        'password' => 'password123',
        'cf-turnstile-response' => 'valid-fresh-token',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($this->user);
});

test('login rejects missing token, mismatched action, mismatched hostname, replay, and siteverify failure', function (array $payload, array|string $body, int $status) {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response($body, $status),
    ]);

    $response = $this->from(route('login'))->post(route('login.post'), array_merge([
        'email' => 'admin@bps.go.id',
        'password' => 'password123',
    ], $payload));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('turnstile');
    $this->assertGuest();
})->with([
    'missing token' => [[], ['success' => true, 'action' => 'login', 'hostname' => 'localhost'], 200],
    'wrong action' => [['cf-turnstile-response' => 'tok'], ['success' => true, 'action' => 'signup', 'hostname' => 'localhost'], 200],
    'unapproved hostname' => [['cf-turnstile-response' => 'tok'], ['success' => true, 'action' => 'login', 'hostname' => 'evil.example'], 200],
    'replayed token' => [['cf-turnstile-response' => 'replayed'], ['success' => false, 'error-codes' => ['timeout-or-duplicate']], 200],
    'upstream 500 fail closed' => [['cf-turnstile-response' => 'tok'], 'upstream error', 500],
]);

test('login throttles after 5 failed password attempts even with valid turnstile token', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'localhost',
        ], 200),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->from(route('login'))->post(route('login.post'), [
            'email' => 'admin@bps.go.id',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'valid-token-'.$i,
        ])->assertSessionHasErrors('email');
    }

    $blocked = $this->followingRedirects()->from(route('login'))->post(route('login.post'), [
        'email' => 'admin@bps.go.id',
        'password' => 'password123',
        'cf-turnstile-response' => 'valid-token-6',
    ]);

    $blocked->assertOk();
    $blocked->assertSee('Terlalu banyak percobaan masuk');
    $this->assertGuest();
});

test('updating password or deleting user revokes active database sessions', function () {
    $target = User::factory()->create([
        'email' => 'pegawai-sec@bps.go.id',
        'password' => bcrypt('oldpass'),
        'role' => 'pegawai',
        'remember_token' => 'old-remember-token',
    ]);

    \Illuminate\Support\Facades\DB::table('sessions')->insert([
        [
            'id' => 'sess-target-1',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
    ]);

    $this->actingAs($this->user)->put(route('users.update', $target), [
        'name' => $target->name,
        'email' => $target->email,
        'role' => 'pegawai',
        'password' => 'newpass',
    ])->assertRedirect(route('users.index'));

    expect(\Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
    expect($target->fresh()->remember_token)->not->toBe('old-remember-token');

    \Illuminate\Support\Facades\DB::table('sessions')->insert([
        [
            'id' => 'sess-target-2',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
    ]);

    $this->actingAs($this->user)->delete(route('users.destroy', $target))
        ->assertRedirect(route('users.index'));

    expect(\Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
});
