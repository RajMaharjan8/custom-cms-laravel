<?php

use App\Models\User;

test('root redirects to the admin panel', function () {
    $this->get('/')->assertRedirect('/admin');
});

test('the login screen can be rendered', function () {
    $this->get(route('login'))
        ->assertSuccessful()
        ->assertSee('Log In');
});

test('guests are redirected to login from the dashboard', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('a user can authenticate with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'admin@admin.com',
        'password' => 'password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'admin@admin.com',
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('a user cannot authenticate with an invalid password', function () {
    User::factory()->create(['email' => 'admin@admin.com']);

    $this->post(route('login.store'), [
        'email' => 'admin@admin.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authenticated users can reach the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('Dashboard');
});

test('a user can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('login attempts are rate limited after five failures', function () {
    User::factory()->create(['email' => 'admin@admin.com']);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), [
            'email' => 'admin@admin.com',
            'password' => 'wrong-password',
        ]);
    }

    $this->post(route('login.store'), [
        'email' => 'admin@admin.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->get('email')[0])->toContain('seconds');
});
