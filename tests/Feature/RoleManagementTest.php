<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Role;

test('a super admin can browse the roles list', function () {
    $this->actingAs(superAdmin());

    $this->get(route('admin.roles.index'))
        ->assertSuccessful()
        ->assertSee('super_admin');
});

test('a super admin can create a role with permissions', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.roles.store'), [
        'name' => 'editor',
        'permissions' => ['browse_users', 'view_users'],
    ])->assertRedirect(route('admin.roles.index'));

    $role = Role::findByName('editor');

    expect($role->permissions->pluck('name')->all())
        ->toEqualCanonicalizing(['browse_users', 'view_users']);
});

test('a super admin can update a role', function () {
    $this->actingAs(superAdmin());
    $role = Role::create(['name' => 'editor']);

    $this->put(route('admin.roles.update', $role), [
        'name' => 'manager',
        'permissions' => ['edit_users'],
    ])->assertRedirect(route('admin.roles.index'));

    $role->refresh();

    expect($role->name)->toBe('manager')
        ->and($role->hasPermissionTo('edit_users'))->toBeTrue();
});

test('the super_admin role cannot be deleted', function () {
    $this->actingAs(superAdmin());
    $role = Role::findByName('super_admin');

    $this->delete(route('admin.roles.destroy', $role))
        ->assertSessionHas('error');

    $this->assertModelExists($role);
});

test('a super admin can delete a non-protected role', function () {
    $this->actingAs(superAdmin());
    $role = Role::create(['name' => 'editor']);

    $this->delete(route('admin.roles.destroy', $role))
        ->assertRedirect(route('admin.roles.index'));

    $this->assertModelMissing($role);
});

test('a user without the browse permission is forbidden', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.roles.index'))->assertForbidden();
});
