<?php

use App\Models\Bread;
use App\Models\Permission;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\BreadSeeder;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->actingAs(superAdmin());
    $this->seed(BreadSeeder::class);
});

/**
 * A single editable field row for the builder.
 */
function builderField(array $overrides = []): array
{
    return array_merge([
        'uid' => uniqid('f'),
        'column_name' => 'title',
        'label' => 'Title',
        'type' => 'text',
        'required' => false,
        'in_browse' => true,
        'in_read' => true,
        'in_edit' => true,
        'in_add' => true,
        'choices' => [],
        'subfields' => [],
    ], $overrides);
}

/**
 * Build the JSON payload the builder form submits.
 */
function breadPayload(array $fields = [], array $overrides = []): array
{
    return ['payload' => json_encode(array_merge([
        'name' => 'Post',
        'name_plural' => 'Posts',
        'slug' => 'posts',
        'icon' => null,
        'description' => null,
        'fields' => $fields,
    ], $overrides))];
}

test('the bread builder lists configured breads', function () {
    $this->get(route('admin.breads.index'))
        ->assertSuccessful()
        ->assertSee('Posts');
});

test('the new bread form renders', function () {
    $this->get(route('admin.breads.create'))->assertSuccessful();
});

test('the builder edit page renders', function () {
    $bread = Bread::where('slug', 'posts')->firstOrFail();

    $this->get(route('admin.breads.edit', $bread))
        ->assertSuccessful()
        ->assertSee('Configure');
});

test('a new bread can be registered and gets its permissions', function () {
    $this->post(route('admin.breads.store'), [
        'name' => 'Page',
        'name_plural' => 'Pages',
        'slug' => 'pages',
        'model' => Post::class,
        'table_name' => 'posts',
    ])->assertRedirect();

    expect(Bread::where('slug', 'pages')->exists())->toBeTrue()
        ->and(Permission::where('name', 'browse_pages')->exists())->toBeTrue();
});

test('a bread created without permissions gets none', function () {
    $this->post(route('admin.breads.store'), [
        'name' => 'Open', 'name_plural' => 'Opens', 'slug' => 'opens',
        'model' => Post::class, 'table_name' => 'posts',
        'use_permissions' => '0',
    ])->assertRedirect();

    expect(Bread::where('slug', 'opens')->firstOrFail()->use_permissions)->toBeFalse()
        ->and(Permission::where('name', 'browse_opens')->exists())->toBeFalse();
});

test('an unpermissioned bread is open to any admin while a guarded one is not', function () {
    $open = Bread::create(['name' => 'Open', 'name_plural' => 'Opens', 'slug' => 'opens', 'model' => Post::class, 'table_name' => 'posts', 'use_permissions' => false]);
    $guarded = Bread::create(['name' => 'Guard', 'name_plural' => 'Guards', 'slug' => 'guards', 'model' => Post::class, 'table_name' => 'posts', 'use_permissions' => true]);
    $guarded->syncPermissions();

    $this->actingAs(User::factory()->create());

    $this->get(route('admin.bread.index', $open))->assertSuccessful();
    $this->get(route('admin.bread.index', $guarded))->assertForbidden();
});

test('registering a bread rejects a non-existent model class', function () {
    $this->post(route('admin.breads.store'), [
        'name' => 'X', 'name_plural' => 'Xs', 'slug' => 'xs',
        'model' => 'App\\Models\\NoSuchModel', 'table_name' => 'posts',
    ])->assertSessionHasErrors('model');
});

test('registering a no-code content type creates its table automatically', function () {
    expect(Schema::hasTable('projects'))->toBeFalse();

    $this->post(route('admin.breads.store'), [
        'name' => 'Project', 'name_plural' => 'Projects', 'slug' => 'projects',
    ])->assertRedirect();

    $bread = Bread::where('slug', 'projects')->firstOrFail();

    expect($bread->table_name)->toBe('projects')
        ->and($bread->usesGenericModel())->toBeTrue()
        ->and(Schema::hasTable('projects'))->toBeTrue();
});

test('registering a bread rejects an unsafe table name', function () {
    $this->post(route('admin.breads.store'), [
        'name' => 'X', 'name_plural' => 'Xs', 'slug' => 'xs',
        'table_name' => 'Bad Table; DROP',
    ])->assertSessionHasErrors('table_name');
});

test('the builder saves field changes back to the bread', function () {
    $bread = Bread::where('slug', 'posts')->firstOrFail();

    $this->put(route('admin.breads.update', $bread), breadPayload([
        builderField(['column_name' => 'title', 'label' => 'Headline']),
    ]))->assertRedirect(route('admin.breads.index'));

    $bread->refresh()->load('fields');

    expect($bread->fields)->toHaveCount(1)
        ->and($bread->fields->first()->label)->toBe('Headline');
});

test('the builder requires every field to have a column name', function () {
    $bread = Bread::where('slug', 'posts')->firstOrFail();

    $this->put(route('admin.breads.update', $bread), breadPayload([
        builderField(['column_name' => '', 'label' => 'Nameless']),
    ]))->assertSessionHasErrors('fields.0.column_name');
});

test('the builder compiles choices for a select field', function () {
    $bread = Bread::where('slug', 'posts')->firstOrFail();

    $this->put(route('admin.breads.update', $bread), breadPayload([
        builderField([
            'column_name' => 'status',
            'label' => 'Status',
            'type' => 'select',
            'choices' => [['key' => 'on', 'label' => 'On'], ['key' => 'off', 'label' => 'Off']],
        ]),
    ]));

    $field = $bread->fields()->where('column_name', 'status')->firstOrFail();

    expect($field->option('choices'))->toBe(['on' => 'On', 'off' => 'Off']);
});

test('a bread can be deleted', function () {
    $bread = Bread::where('slug', 'posts')->firstOrFail();

    $this->delete(route('admin.breads.destroy', $bread))
        ->assertRedirect(route('admin.breads.index'));

    $this->assertModelMissing($bread);
});

test('a user without bread permission is forbidden', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.breads.index'))->assertForbidden();
});
