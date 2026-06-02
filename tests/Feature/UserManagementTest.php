<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('a super admin can browse the users list', function () {
    $this->actingAs(superAdmin());

    $this->get(route('admin.users.index'))
        ->assertSuccessful()
        ->assertSee('Users');
});

test('a super admin can create a user with roles', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.users.store'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'roles' => ['super_admin'],
    ])->assertRedirect(route('admin.users.index'));

    $user = User::where('email', 'jane@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('super_admin'))->toBeTrue();
});

test('creating a user with a duplicate email fails validation', function () {
    $this->actingAs(superAdmin());
    User::factory()->create(['email' => 'taken@example.com']);

    $this->post(route('admin.users.store'), [
        'name' => 'Dup',
        'email' => 'taken@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('email');
});

test('a super admin can update a user and keep the password when left blank', function () {
    $this->actingAs(superAdmin());
    $user = User::factory()->create(['name' => 'Old Name']);
    $originalPassword = $user->password;

    $this->put(route('admin.users.update', $user), [
        'name' => 'New Name',
        'email' => $user->email,
    ])->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect($user->name)->toBe('New Name')
        ->and($user->password)->toBe($originalPassword);
});

test('a super admin can delete another user', function () {
    $this->actingAs(superAdmin());
    $user = User::factory()->create();

    $this->delete(route('admin.users.destroy', $user))
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('a user cannot delete their own account', function () {
    $admin = superAdmin();
    $this->actingAs($admin);

    $this->delete(route('admin.users.destroy', $admin))
        ->assertSessionHas('error');

    $this->assertModelExists($admin);
});

test('a user without the browse permission is forbidden', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.users.index'))->assertForbidden();
});
