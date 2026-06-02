<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('the account page renders for the signed-in admin', function () {
    $this->actingAs(superAdmin());

    $this->get(route('admin.account.edit'))
        ->assertSuccessful()
        ->assertSee('My account');
});

test('an admin can update their username and email', function () {
    $user = superAdmin();

    $this->actingAs($user)
        ->put(route('admin.account.update'), [
            'name' => 'New Name',
            'email' => 'new@example.com',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('New Name')
        ->and($user->email)->toBe('new@example.com');
});

test('an admin can change their password with the correct current password', function () {
    $user = superAdmin();

    $this->actingAs($user)
        ->put(route('admin.account.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
            'current_password' => 'password',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-secret-pass', $user->fresh()->password))->toBeTrue();
});

test('changing the password fails with a wrong current password', function () {
    $user = superAdmin();

    $this->actingAs($user)
        ->put(route('admin.account.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
            'current_password' => 'wrong-password',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('new-secret-pass', $user->fresh()->password))->toBeFalse();
});

test('the account email must be unique across other users', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = superAdmin();

    $this->actingAs($user)
        ->put(route('admin.account.update'), [
            'name' => $user->name,
            'email' => 'taken@example.com',
        ])
        ->assertSessionHasErrors('email');
});
