<?php

use App\Models\Bread;
use App\Models\BreadRecord;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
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

    [$first, $second, $third] = Media::factory()->count(3)->create()->all();

    $record = $bread->newRecord();
    $record->gallery = [$third->id, $first->id, $second->id];
    $record->active = true;
    $record->save();

    // Stored as a plain id array, in the order given.
    expect($record->getRawOriginal('gallery'))->toBe(json_encode([$third->id, $first->id, $second->id]));

    // Re-read through a fresh query: casts must survive hydration.
    $fresh = $bread->newRecord()->newQuery()->findOrFail($record->id);

    expect($fresh)->toBeInstanceOf(BreadRecord::class)
        ->and($fresh->active)->toBeTrue()
        ->and($fresh->gallery)->toBeInstanceOf(Collection::class)
        ->and($fresh->gallery->pluck('id')->all())->toBe([$third->id, $first->id, $second->id])
        ->and($fresh->gallery->first())->toBeInstanceOf(Media::class);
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

test('fields can be assigned to a group and render in a titled panel', function () {
    $bread = noCodeBread();

    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('title', 'text'),
        schemaField('seo_title', 'text', ['label' => 'Seo title', 'group' => 'SEO']),
        schemaField('meta_description', 'textarea', ['label' => 'Meta description', 'group' => 'SEO']),
    ]))->assertRedirect();

    $fields = $bread->fresh()->fields;

    expect($fields->firstWhere('column_name', 'title')->group)->toBeNull()
        ->and($fields->firstWhere('column_name', 'seo_title')->group)->toBe('SEO')
        ->and($fields->firstWhere('column_name', 'meta_description')->group)->toBe('SEO');

    // The add form renders the group as a panel title with its fields beneath it.
    $this->get(route('admin.bread.create', $bread))
        ->assertSuccessful()
        ->assertSee('SEO')
        ->assertSee('Seo title')
        ->assertSee('Meta description');
});

test('a belongsTo relationship creates a FK column and stores the chosen id', function () {
    $bread = noCodeBread();

    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('title', 'text'),
        schemaField('category', 'relationship', [
            'relationship_type' => 'belongs_to',
            'related_model' => Category::class,
            'display_label' => 'name',
        ]),
    ]))->assertRedirect();

    // belongsTo writes a real FK column on this table.
    expect(Schema::hasColumn('projects', 'category'))->toBeTrue();

    $category = Category::factory()->create(['name' => 'Travel']);

    // The picker lists the related records on the add form.
    $this->get(route('admin.bread.create', $bread))->assertSuccessful()->assertSee('Travel');

    $this->post(route('admin.bread.store', $bread), ['title' => 'Nepal', 'category' => $category->id])
        ->assertRedirect();

    expect((int) DB::table('projects')->latest('id')->value('category'))->toBe($category->id);
});

test('the builder rejects an unsafe column name', function () {
    $bread = noCodeBread();

    $this->put(route('admin.breads.update', $bread), schemaPayload([
        schemaField('bad name', 'text'),
    ]))->assertSessionHasErrors('fields.0.column_name');

    expect(Schema::hasColumn('projects', 'bad name'))->toBeFalse();
});
