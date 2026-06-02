<?php

use App\Models\CustomField;
use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('a typed custom field can be defined for blogs', function () {
    $this->post(route('admin.content-fields.store', 'blogs'), [
        'payload' => json_encode([
            'key' => 'subtitle', 'label' => 'Subtitle', 'type' => 'text',
            'required' => false, 'order' => 1, 'choices' => [], 'subfields' => [],
        ]),
    ])->assertRedirect();

    expect(CustomField::where('group', 'blogs')->where('key', 'subtitle')->exists())->toBeTrue();
});

test('a blog post stores custom field values in its meta and reads them back', function () {
    CustomField::create(['group' => 'blogs', 'key' => 'subtitle', 'label' => 'Subtitle', 'type' => 'text', 'order' => 1]);

    $this->post(route('admin.blogs.store'), [
        'title' => 'Has Meta', 'slug' => 'has-meta', 'status' => 'draft',
        'cf_subtitle' => 'A nice subtitle',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(Post::where('slug', 'has-meta')->firstOrFail()->field('subtitle'))->toBe('A nice subtitle');
});

test('a required custom field is enforced', function () {
    CustomField::create(['group' => 'blogs', 'key' => 'subtitle', 'label' => 'Subtitle', 'type' => 'text', 'required' => true, 'order' => 1]);

    $this->post(route('admin.blogs.store'), ['title' => 'X', 'slug' => 'x', 'status' => 'draft'])
        ->assertSessionHasErrors('cf_subtitle');
});

test('a multiselect custom field stores an array in meta', function () {
    CustomField::create([
        'group' => 'blogs', 'key' => 'tags', 'label' => 'Tags', 'type' => 'multiselect', 'order' => 1,
        'options' => ['choices' => ['php' => 'PHP', 'laravel' => 'Laravel']],
    ]);

    $this->post(route('admin.blogs.store'), [
        'title' => 'Tagged', 'slug' => 'tagged', 'status' => 'draft',
        'cf_tags' => ['php', 'laravel'],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(Post::where('slug', 'tagged')->firstOrFail()->field('tags'))->toBe(['php', 'laravel']);
});

test('an unknown content-field group 404s', function () {
    $this->get(route('admin.content-fields.index', 'blogs'))->assertSuccessful();
    $this->get('/admin/content-fields/widgets')->assertNotFound();
});

test('managing custom fields requires the edit permission', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.content-fields.index', 'blogs'))->assertForbidden();
});
