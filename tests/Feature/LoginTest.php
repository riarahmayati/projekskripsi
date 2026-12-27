<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('halaman login dapat dibuka', function () {
    $this->get(route('login'))->assertOk();
});

test('ketua poktan dapat login dengan username dan password yang benar', function () {
    $user = User::factory()->create(['username' => 'ketua']);

    $this->post(route('login.store'), ['username' => 'ketua', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('login ditolak jika password salah', function () {
    User::factory()->create(['username' => 'ketua']);

    $this->post(route('login.store'), ['username' => 'ketua', 'password' => 'salah'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('dashboard tidak dapat dibuka sebelum login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('dashboard dapat dibuka setelah login', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Petani aktif');
});

test('pengguna dapat logout', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});