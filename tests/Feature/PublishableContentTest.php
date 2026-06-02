<?php

use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

test('an admin can create a blog post', function () {
    $this->post(route('admin.blogs.store'), [
        'title' => 'First Post',
        'slug' => 'first-post',
        'body' => '<p>Hello</p>',
        'status' => 'published',
    ])->assertRedirect(route('admin.blogs.index'))->assertSessionHasNoErrors();

    expect(Post::where('slug', 'first-post')->firstOrFail()->status)->toBe('published');
});

test('the blog index lists published posts and hides drafts', function () {
    Post::create(['title' => 'Shown Post', 'slug' => 'shown', 'status' => 'published']);
    Post::create(['title' => 'Drafted Post', 'slug' => 'drafted', 'status' => 'draft']);

    $this->get(route('blog.index'))
        ->assertSuccessful()
        ->assertSee('Shown Post')
        ->assertDontSee('Drafted Post');
});

test('a published blog post renders while a draft returns 404', function () {
    Post::create(['title' => 'Readable', 'slug' => 'readable', 'status' => 'published', 'body' => '<p>x</p>']);
    Post::create(['title' => 'Unreadable', 'slug' => 'unreadable', 'status' => 'draft']);

    $this->get(route('blog.show', 'readable'))->assertSuccessful()->assertSee('Readable');
    $this->get(route('blog.show', 'unreadable'))->assertNotFound();
});

test('a blog slug must be unique', function () {
    Post::create(['title' => 'A', 'slug' => 'dup', 'status' => 'draft']);

    $this->post(route('admin.blogs.store'), ['title' => 'B', 'slug' => 'dup', 'status' => 'draft'])
        ->assertSessionHasErrors('slug');
});

test('blogs are gated by permission for limited roles', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.blogs.index'))->assertForbidden();
});
