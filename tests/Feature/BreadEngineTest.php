<?php

use App\Models\Bread;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\BreadSeeder;

beforeEach(function () {
    $this->actingAs(superAdmin());
    $this->seed(BreadSeeder::class);
    $this->bread = Bread::where('slug', 'posts')->firstOrFail();
});

test('the BREAD browse page lists records', function () {
    Post::factory()->create(['title' => 'Hello World']);

    $this->get(route('admin.bread.index', $this->bread))
        ->assertSuccessful()
        ->assertSee('Posts')
        ->assertSee('Hello World');
});

test('the browse listing honours the perPage query parameter', function () {
    Post::factory()->count(3)->create();

    $records = $this->get(route('admin.bread.index', [$this->bread, 'perPage' => 2]))
        ->assertSuccessful()
        ->viewData('records');

    expect($records->perPage())->toBe(2)->and($records->count())->toBe(2);

    // Out-of-range values are clamped to a sane maximum.
    $clamped = $this->get(route('admin.bread.index', [$this->bread, 'perPage' => 9999]))
        ->viewData('records');

    expect($clamped->perPage())->toBe(100);
});

test('the BREAD add form renders its configured fields', function () {
    $this->get(route('admin.bread.create', $this->bread))
        ->assertSuccessful()
        ->assertSee('Title')
        ->assertSee('Body')
        ->assertSee('Publish date');
});

test('a record can be created through the BREAD engine', function () {
    $this->post(route('admin.bread.store', $this->bread), [
        'title' => 'My First Post',
        'slug' => 'my-first-post',
        'status' => 'draft',
        'excerpt' => 'A short excerpt',
        'body' => 'The full body.',
        'is_published' => '1',
        'published_at' => '2026-05-19',
    ])->assertRedirect(route('admin.bread.index', $this->bread));

    $post = Post::firstWhere('slug', 'my-first-post');

    expect($post)->not->toBeNull()
        ->and($post->title)->toBe('My First Post')
        ->and($post->is_published)->toBeTrue();
});

test('creating a record validates required fields', function () {
    $this->post(route('admin.bread.store', $this->bread), ['slug' => 'no-title'])
        ->assertSessionHasErrors('title');

    expect(Post::count())->toBe(0);
});

test('an unchecked boolean field is persisted as false', function () {
    $this->post(route('admin.bread.store', $this->bread), [
        'title' => 'Draft Post',
        'slug' => 'draft-post',
        'status' => 'draft',
    ])->assertRedirect();

    expect(Post::firstWhere('slug', 'draft-post')->is_published)->toBeFalse();
});

test('a record can be read', function () {
    $post = Post::factory()->create(['title' => 'Readable Post']);

    $this->get(route('admin.bread.show', [$this->bread, $post->getKey()]))
        ->assertSuccessful()
        ->assertSee('Readable Post');
});

test('a record can be updated through the BREAD engine', function () {
    $post = Post::factory()->create(['title' => 'Old Title']);

    $this->put(route('admin.bread.update', [$this->bread, $post->getKey()]), [
        'title' => 'New Title',
        'slug' => $post->slug,
        'status' => 'draft',
    ])->assertRedirect(route('admin.bread.index', $this->bread));

    expect($post->fresh()->title)->toBe('New Title');
});

test('a record can be deleted through the BREAD engine', function () {
    $post = Post::factory()->create();

    $this->delete(route('admin.bread.destroy', [$this->bread, $post->getKey()]))
        ->assertRedirect(route('admin.bread.index', $this->bread));

    $this->assertModelMissing($post);
});

test('a user without the BREAD permission is forbidden', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.bread.index', $this->bread))->assertForbidden();
});

test('field handlers build validation rules from the field config', function () {
    $title = $this->bread->fields->firstWhere('column_name', 'title');

    expect($title->handler()->rules($title)['title'])->toContain('required', 'string');
});

test('the configured BREAD appears in the admin sidebar', function () {
    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('Content')
        ->assertSee('Posts');
});
