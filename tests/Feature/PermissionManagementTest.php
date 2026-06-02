<?php

use App\Models\Permission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('a super admin can browse the permissions list', function () {
    $this->actingAs(superAdmin());

    $this->get(route('admin.permissions.index'))
        ->assertSuccessful()
        ->assertSee('browse_users');
});

test('a super admin can create a permission', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.permissions.store'), [
        'name' => 'publish_posts',
    ])->assertRedirect(route('admin.permissions.index'));

    expect(Permission::where('name', 'publish_posts')->exists())->toBeTrue();
});

test('creating a duplicate permission fails validation', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.permissions.store'), [
        'name' => 'browse_users',
    ])->assertSessionHasErrors('name');
});

test('a super admin can update a permission', function () {
    $this->actingAs(superAdmin());
    $permission = Permission::create(['name' => 'temp_permission']);

    $this->put(route('admin.permissions.update', $permission), [
        'name' => 'renamed_permission',
    ])->assertRedirect(route('admin.permissions.index'));

    expect($permission->fresh()->name)->toBe('renamed_permission');
});

test('a super admin can delete a permission', function () {
    $this->actingAs(superAdmin());
    $permission = Permission::create(['name' => 'temp_permission']);

    $this->delete(route('admin.permissions.destroy', $permission))
        ->assertRedirect(route('admin.permissions.index'));

    $this->assertModelMissing($permission);
});

test('a user without the browse permission is forbidden', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.permissions.index'))->assertForbidden();
});

test('a permission exposes its action and resource group', function () {
    $permission = Permission::create(['name' => 'publish_blog_posts']);

    expect($permission->action)->toBe('publish')
        ->and($permission->group)->toBe('blog_posts');
});

test('a permission without an underscore falls back to the "other" group', function () {
    $permission = Permission::create(['name' => 'dashboard']);

    expect($permission->group)->toBe('other');
});

test('the permissions index groups permissions by resource', function () {
    $this->actingAs(superAdmin());

    $this->get(route('admin.permissions.index'))
        ->assertSuccessful()
        ->assertSee('Medias')
        ->assertSee('Users');
});
