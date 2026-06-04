<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('it creates browse, view, create, edit and delete permissions for every resource', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Permission::count())->toBe(45);

    foreach (['users', 'roles', 'permissions', 'medias', 'breads', 'settings', 'blogs', 'categories', 'menus'] as $resource) {
        foreach (['browse', 'view', 'create', 'edit', 'delete'] as $action) {
            expect(Permission::where('name', "{$action}_{$resource}")->exists())->toBeTrue();
        }
    }
});

test('it creates a super_admin role with every permission', function () {
    $this->seed(RolePermissionSeeder::class);

    $role = Role::findByName('super_admin');

    expect($role->permissions)->toHaveCount(45);
});

test('the role permission seeder is idempotent', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(RolePermissionSeeder::class);

    expect(Permission::count())->toBe(45)
        ->and(Role::count())->toBe(1);
});

test('it seeds the default super admin account', function () {
    $this->seed([RolePermissionSeeder::class, AdminUserSeeder::class]);

    $admin = User::where('email', 'admin@admin.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->hasRole('super_admin'))->toBeTrue();
});

test('the seeded super admin can perform every resource action', function () {
    $this->seed([RolePermissionSeeder::class, AdminUserSeeder::class]);

    $admin = User::where('email', 'admin@admin.com')->first();

    expect($admin->can('browse_users'))->toBeTrue()
        ->and($admin->can('edit_medias'))->toBeTrue()
        ->and($admin->can('delete_roles'))->toBeTrue();
});

test('the super_admin role bypasses gate checks even for undefined abilities', function () {
    $this->seed([RolePermissionSeeder::class, AdminUserSeeder::class]);

    $admin = User::where('email', 'admin@admin.com')->first();

    expect($admin->can('some-undefined-ability'))->toBeTrue();
});
