<?php

use App\Models\Media;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('the users table lists and filters users by search', function () {
    User::factory()->create(['name' => 'Alice Wonderland']);
    User::factory()->create(['name' => 'Bob Builder']);

    Livewire::test('admin.users-table')
        ->assertSee('Alice Wonderland')
        ->assertSee('Bob Builder')
        ->set('search', 'Alice')
        ->assertSee('Alice Wonderland')
        ->assertDontSee('Bob Builder');
});

test('the users table can be sorted by column', function () {
    Livewire::test('admin.users-table')
        ->call('sortBy', 'name')
        ->assertSet('sortField', 'name')
        ->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'name')
        ->assertSet('sortDirection', 'desc');
});

test('the users table paginates results', function () {
    User::factory()->count(15)->create();

    Livewire::test('admin.users-table')
        ->assertSee('Next')
        ->call('nextPage')
        ->assertSet('paginators.page', 2);
});

test('searching the users table resets to the first page', function () {
    User::factory()->count(15)->create();

    Livewire::test('admin.users-table')
        ->call('nextPage')
        ->assertSet('paginators.page', 2)
        ->set('search', 'something')
        ->assertSet('paginators.page', 1);
});

test('the roles table filters roles by search', function () {
    Role::create(['name' => 'editor']);

    Livewire::test('admin.roles-table')
        ->assertSee('super_admin')
        ->assertSee('editor')
        ->set('search', 'editor')
        ->assertSee('editor')
        ->assertDontSee('super_admin');
});

test('the permissions manager filters grouped permissions by search', function () {
    Livewire::test('admin.permissions-manager')
        ->assertSee('browse_users')
        ->assertSee('browse_medias')
        ->set('search', 'medias')
        ->assertSee('browse_medias')
        ->assertDontSee('browse_users');
});

test('the media library filters media by search', function () {
    Media::factory()->create(['name' => 'Sunset photo']);
    Media::factory()->create(['name' => 'Mountain photo']);

    Livewire::test('admin.media-library')
        ->assertSee('Sunset photo')
        ->assertSee('Mountain photo')
        ->set('search', 'Sunset')
        ->assertSee('Sunset photo')
        ->assertDontSee('Mountain photo');
});
