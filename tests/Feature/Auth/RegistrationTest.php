<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('public self-registration is disabled', function () {
    expect(Features::enabled(Features::registration()))->toBeFalse();
});

test('registration screen is not available', function () {
    $this->get('/register')->assertNotFound();
});

test('guests cannot register new accounts', function () {
    $response = $this->post('/register', [
        'name' => 'Người Dùng Thử',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertNotFound();
    $this->assertGuest();
    expect(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
});

test('login page tells the frontend that registration is disabled', function () {
    $this->withoutVite();

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('canRegister', false));
});
