<?php

use App\Models\Bread;
use App\Models\BreadRecord;
use App\Models\Post;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

/**
 * A no-code BREAD bound to the (not-yet-existing) `projects` table.
 */
function noCodeBread(): Bread
{
    return Bread::create([
        'name' => 'Project',
        'name_plural' => 'Projects',
        'slug' => 'projects',
        'table_name' => 'projects',
    ]);
}

/**
 * A single editable field row for the builder payload.
 */
function schemaField(string $column, string $type, array $overrides = []): array
{
    return array_merge([
        'uid' => uniqid('f'),
        'column_name' => $column,
        'label' => ucfirst($column),
        'type' => $type,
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
 * The builder's JSON update payload for the `projects` BREAD.
 */
function schemaPayload(array $fields): array
{
    return ['payload' => json_encode([
        'name' => 'Project',
        'name_plural' => 'Projects',
        'slug' => 'projects',
        'icon' => null,
        'description' => null,
        'fields' => $fields,
    ])];
}

test('saving fields on a no-code type creates a column for each', function () {
    $bread = noCodeBread();

    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('title', 'text'),
        schemaField('body', 'textarea'),
        schemaField('views', 'number'),
        schemaField('active', 'boolean'),
        schemaField('published_on', 'date'),
        schemaField('cover', 'image'),
        schemaField('gallery', 'images'),
    ]))->assertRedirect();

    foreach (['title', 'body', 'views', 'active', 'published_on', 'cover', 'gallery'] as $column) {
        expect(Schema::hasColumn('projects', $column))->toBeTrue("missing column {$column}");
    }
});

test('schema sync is additive — a removed field keeps its column and data', function () {
    $bread = noCodeBread();

    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('title', 'text'),
        schemaField('gallery', 'images'),
    ]))->assertRedirect();

    expect(Schema::hasColumn('projects', 'gallery'))->toBeTrue();

    // Re-save without the gallery field — its column must remain.
    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('title', 'text'),
    ]))->assertRedirect();

    expect(Schema::hasColumn('projects', 'gallery'))->toBeTrue();
});

test('the generic record applies casts derived from field types', function () {
    $bread = noCodeBread();

    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('gallery', 'images'),
        schemaField('active', 'boolean'),
    ]))->assertRedirect();

    $record = $bread->newRecord();
    $record->gallery = [3, 1, 2];
    $record->active = true;
    $record->save();

    // Re-read through a fresh query: casts must survive hydration.
    $fresh = $bread->newRecord()->newQuery()->findOrFail($record->id);

    expect($fresh)->toBeInstanceOf(BreadRecord::class)
        ->and($fresh->gallery)->toBe([3, 1, 2])
        ->and($fresh->active)->toBeTrue();
});

test('newRecord returns the bound model when one is set, generic otherwise', function () {
    $generic = noCodeBread();

    expect($generic->newRecord())->toBeInstanceOf(BreadRecord::class)
        ->and($generic->newRecord()->getTable())->toBe('projects');

    $real = Bread::create([
        'name' => 'Post', 'name_plural' => 'Posts', 'slug' => 'posts-real',
        'model' => Post::class, 'table_name' => 'posts',
    ]);

    expect($real->newRecord())->toBeInstanceOf(Post::class);
});

test('the builder rejects an unsafe column name', function () {
    $bread = noCodeBread();

    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('bad name', 'text'),
    ]))->assertSessionHasErrors('fields.0.column_name');

    expect(Schema::hasColumn('projects', 'bad name'))->toBeFalse();
});
