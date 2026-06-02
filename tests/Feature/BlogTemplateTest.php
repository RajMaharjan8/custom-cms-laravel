<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

function setBlogTemplate(?string $view): void
{
    Setting::updateOrCreate(
        ['key' => 'blog.post_template'],
        ['group' => 'Blog', 'display_name' => 'Default post template', 'type' => 'text', 'value' => $view],
    );
}

test('every post uses blog.show when no template is set', function () {
    $post = Post::factory()->create(['status' => 'published']);

    $this->get(route('blog.show', $post->slug))
        ->assertSuccessful()
        ->assertViewIs('blog.show');
});

test('every post uses the site-wide template when one is set', function () {
    setBlogTemplate('blog.templates.featured');
    $post = Post::factory()->create(['status' => 'published']);

    $this->get(route('blog.show', $post->slug))
        ->assertSuccessful()
        ->assertViewIs('blog.templates.featured');
});

test('a site-wide template pointing at a missing view falls back to blog.show', function () {
    setBlogTemplate('blog.templates.missing');
    $post = Post::factory()->create(['status' => 'published']);

    $this->get(route('blog.show', $post->slug))
        ->assertSuccessful()
        ->assertViewIs('blog.show');
});

test('an admin can set the site-wide blog template from the listing', function () {
    $this->actingAs(superAdmin());

    $this->get(route('admin.blogs.template.edit'))->assertSuccessful();

    $this->put(route('admin.blogs.template.update'), ['template' => 'blog.templates.featured'])
        ->assertRedirect(route('admin.blogs.index'))
        ->assertSessionHasNoErrors();

    expect(setting('blog.post_template'))->toBe('blog.templates.featured');
});

test('an invalid template name is rejected', function () {
    $this->actingAs(superAdmin());

    $this->put(route('admin.blogs.template.update'), ['template' => 'has spaces/and slashes'])
        ->assertSessionHasErrors('template');
});

test('managing the blog template requires the edit permission', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.blogs.template.edit'))->assertForbidden();
    $this->put(route('admin.blogs.template.update'), ['template' => 'blog.show'])->assertForbidden();
});
