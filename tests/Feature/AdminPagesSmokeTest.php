<?php

use App\Models\Media;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('the dashboard renders', function () {
    $this->get(route('admin.dashboard'))->assertSuccessful();
});

test('user create and edit pages render', function () {
    $user = User::factory()->create();

    $this->get(route('admin.users.create'))->assertSuccessful();
    $this->get(route('admin.users.edit', $user))->assertSuccessful();
    $this->get(route('admin.users.show', $user))->assertSuccessful();
});

test('role create and edit pages render', function () {
    $role = Role::create(['name' => 'editor']);

    $this->get(route('admin.roles.create'))->assertSuccessful();
    $this->get(route('admin.roles.edit', $role))->assertSuccessful();
    $this->get(route('admin.roles.show', $role))->assertSuccessful();
});

test('permission create and edit pages render', function () {
    $permission = Permission::first();

    $this->get(route('admin.permissions.create'))->assertSuccessful();
    $this->get(route('admin.permissions.edit', $permission))->assertSuccessful();
    $this->get(route('admin.permissions.show', $permission))->assertSuccessful();
});

test('media create, edit and show pages render', function () {
    $media = Media::factory()->create();

    $this->get(route('admin.media.create'))->assertSuccessful();
    $this->get(route('admin.media.edit', $media))->assertSuccessful();
    $this->get(route('admin.media.show', $media))->assertSuccessful();
});
