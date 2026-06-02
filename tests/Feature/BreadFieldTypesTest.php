<?php

use App\Enums\BreadFieldType;
use App\Models\Bread;
use App\Models\BreadField;
use App\Models\Media;
use App\Models\Post;
use Database\Seeders\BreadSeeder;
use Illuminate\Http\Request;
use Livewire\Livewire;

/**
 * Build an in-memory repeater field whose sub-fields exercise typed and nested types.
 */
function nestedRepeaterField(): BreadField
{
    return new BreadField([
        'column_name' => 'blocks',
        'label' => 'Blocks',
        'type' => BreadFieldType::Repeater,
        'required' => false,
        'options' => [
            'subfields' => [
                ['column_name' => 'cover', 'label' => 'Cover', 'type' => 'image', 'required' => false],
                ['column_name' => 'gallery', 'label' => 'Gallery', 'type' => 'images', 'required' => false],
                ['column_name' => 'items', 'label' => 'Items', 'type' => 'repeater', 'required' => false, 'subfields' => [
                    ['column_name' => 'label', 'label' => 'Label', 'type' => 'text', 'required' => false],
                ]],
            ],
        ],
    ]);
}

beforeEach(function () {
    $this->actingAs(superAdmin());
    $this->seed(BreadSeeder::class);
    $this->bread = Bread::where('slug', 'posts')->firstOrFail();
});

/**
 * Build a valid Posts payload, applying the given overrides.
 */
function postPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'A Demo Post',
        'slug' => 'demo-'.fake()->unique()->numberBetween(1, 999999),
        'status' => 'draft',
    ], $overrides);
}

test('an image field stores the selected media id', function () {
    $media = Media::factory()->create();

    $this->post(route('admin.bread.store', $this->bread), postPayload([
        'featured_image' => $media->id,
    ]))->assertRedirect();

    expect(Post::firstOrFail()->featured_image)->toBe($media->id);
});

test('an image field rejects an id that is not in the media library', function () {
    $this->post(route('admin.bread.store', $this->bread), postPayload([
        'featured_image' => 999999,
    ]))->assertSessionHasErrors('featured_image');

    expect(Post::count())->toBe(0);
});

test('an image gallery field stores an ordered array of media ids', function () {
    // A BREAD over the posts table whose JSON `sections` column holds an image gallery.
    $bread = Bread::create([
        'name' => 'Gallery', 'name_plural' => 'Galleries', 'slug' => 'gallery_demo',
        'model' => Post::class, 'table_name' => 'posts', 'use_permissions' => false,
    ]);
    $bread->fields()->create(['column_name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true, 'order' => 1, 'in_add' => true, 'in_edit' => true, 'in_browse' => true, 'in_read' => true]);
    $bread->fields()->create(['column_name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'required' => true, 'order' => 2, 'in_add' => true, 'in_edit' => true]);
    $bread->fields()->create(['column_name' => 'sections', 'label' => 'Gallery', 'type' => 'images', 'required' => false, 'order' => 3, 'in_add' => true, 'in_edit' => true]);

    $first = Media::factory()->create();
    $second = Media::factory()->create();

    $this->post(route('admin.bread.store', $bread), [
        'title' => 'Gallery Post',
        'slug' => 'gallery-post-'.fake()->unique()->numberBetween(1, 999999),
        'sections' => [$second->id, $first->id],
    ])->assertRedirect();

    expect(Post::where('title', 'Gallery Post')->firstOrFail()->sections)->toBe([$second->id, $first->id]);
});

test('updating a record without a new image submission keeps the existing image', function () {
    $media = Media::factory()->create();
    $post = Post::factory()->create(['featured_image' => $media->id]);

    $this->put(route('admin.bread.update', [$this->bread, $post->getKey()]), postPayload([
        'slug' => $post->slug,
    ]))->assertRedirect();

    expect($post->fresh()->featured_image)->toBe($media->id);
});

test('a select field accepts a configured choice', function () {
    $this->post(route('admin.bread.store', $this->bread), postPayload(['status' => 'published']))
        ->assertRedirect();

    expect(Post::firstOrFail()->status)->toBe('published');
});

test('a select field rejects a value outside its choices', function () {
    $this->post(route('admin.bread.store', $this->bread), postPayload(['status' => 'bogus']))
        ->assertSessionHasErrors('status');

    expect(Post::count())->toBe(0);
});

test('a multi-select field stores the chosen values as an array', function () {
    $this->post(route('admin.bread.store', $this->bread), postPayload(['tags' => ['php', 'laravel']]))
        ->assertRedirect();

    expect(Post::firstOrFail()->tags)->toEqualCanonicalizing(['php', 'laravel']);
});

test('a multi-select field rejects values outside its choices', function () {
    $this->post(route('admin.bread.store', $this->bread), postPayload(['tags' => ['php', 'cobol']]))
        ->assertSessionHasErrors('tags.1');
});

test('a repeater field stores its rows as structured data', function () {
    $this->post(route('admin.bread.store', $this->bread), postPayload([
        'sections' => [
            ['heading' => 'Introduction', 'body' => 'Welcome'],
            ['heading' => 'Conclusion', 'body' => 'Goodbye'],
        ],
    ]))->assertRedirect();

    $sections = Post::firstOrFail()->sections;

    expect($sections)->toHaveCount(2)
        ->and($sections[0]['heading'])->toBe('Introduction')
        ->and($sections[1]['body'])->toBe('Goodbye');
});

test('a repeater field drops fully blank rows', function () {
    $this->post(route('admin.bread.store', $this->bread), postPayload([
        'sections' => [
            ['heading' => 'Kept row', 'body' => ''],
            ['heading' => '', 'body' => ''],
        ],
    ]))->assertRedirect();

    expect(Post::firstOrFail()->sections)->toHaveCount(1);
});

test('a repeater builds nested validation rules from its sub-fields', function () {
    $field = $this->bread->fields->firstWhere('column_name', 'sections');

    expect($field->handler()->rules($field))
        ->toHaveKeys(['sections', 'sections.*.heading', 'sections.*.body']);
});

test('a repeater builds recursive rules for typed and nested sub-fields', function () {
    $field = nestedRepeaterField();

    expect($field->handler()->rules($field))->toHaveKeys([
        'blocks',
        'blocks.*.cover',
        'blocks.*.gallery',
        'blocks.*.gallery.*',
        'blocks.*.items',
        'blocks.*.items.*.label',
    ]);
});

test('a repeater persists typed and nested sub-field values and drops blank rows', function () {
    $media = Media::factory()->create();
    $field = nestedRepeaterField();

    $request = Request::create('/', 'POST', [
        'blocks' => [
            [
                'cover' => (string) $media->id,
                'gallery' => [(string) $media->id],
                'items' => [['label' => 'One'], ['label' => '']],
            ],
            ['cover' => '', 'gallery' => [], 'items' => []],
        ],
    ]);

    $result = $field->handler()->persistValue($field, $request, new Post);

    expect($result)->toHaveCount(1)
        ->and($result[0]['cover'])->toBe((string) $media->id)
        ->and($result[0]['gallery'])->toBe([(string) $media->id])
        ->and($result[0]['items'])->toHaveCount(1)
        ->and($result[0]['items'][0]['label'])->toBe('One');
});

test('the repeater-field component adds and removes rows', function () {
    Livewire::test('admin.repeater-field', [
        'name' => 'blocks',
        'subfields' => [['column_name' => 'label', 'label' => 'Label', 'type' => 'text']],
        'rows' => [],
    ])
        ->call('addRow')
        ->assertCount('rows', 1)
        ->call('addRow')
        ->assertCount('rows', 2)
        ->call('removeRow', 0)
        ->assertCount('rows', 1);
});

test('the add form renders an input for every field type', function () {
    $this->get(route('admin.bread.create', $this->bread))
        ->assertSuccessful()
        ->assertSee('Featured image')
        ->assertSee('Status')
        ->assertSee('Tags')
        ->assertSee('Content sections');
});
