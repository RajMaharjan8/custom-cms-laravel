<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;

test('an admin can create a category and the slug is derived from the name', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.categories.store'), ['name' => 'Product News'])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHasNoErrors();

    expect(Category::where('slug', 'product-news')->firstOrFail()->name)->toBe('Product News');
});

test('a category slug must be unique', function () {
    $this->actingAs(superAdmin());
    Category::factory()->create(['slug' => 'news']);

    $this->post(route('admin.categories.store'), ['name' => 'Other', 'slug' => 'news'])
        ->assertSessionHasErrors('slug');
});

test('an admin can assign categories to a blog post', function () {
    $this->actingAs(superAdmin());
    $categories = Category::factory()->count(2)->create();

    $this->post(route('admin.blogs.store'), [
        'title' => 'Tagged Post',
        'slug' => 'tagged-post',
        'status' => 'published',
        'categories' => $categories->pluck('id')->all(),
    ])->assertRedirect(route('admin.blogs.index'))->assertSessionHasNoErrors();

    expect(Post::where('slug', 'tagged-post')->firstOrFail()->categories)->toHaveCount(2);
});

test('updating a post syncs its categories', function () {
    $this->actingAs(superAdmin());
    $post = Post::factory()->create();
    [$first, $second] = Category::factory()->count(2)->create()->all();
    $post->categories()->attach($first);

    $this->put(route('admin.blogs.update', $post), [
        'title' => $post->title,
        'slug' => $post->slug,
        'status' => 'published',
        'categories' => [$second->id],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($post->fresh()->categories->pluck('id')->all())->toBe([$second->id]);
});

test('only an existing category can be assigned', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.blogs.store'), [
        'title' => 'Bad', 'slug' => 'bad', 'status' => 'draft',
        'categories' => [999],
    ])->assertSessionHasErrors('categories.0');
});

test('the category archive lists published posts and hides drafts and other categories', function () {
    $category = Category::factory()->create(['slug' => 'news', 'name' => 'News']);
    $other = Category::factory()->create(['slug' => 'misc']);

    $published = Post::factory()->create(['title' => 'Visible Post', 'status' => 'published']);
    $draft = Post::factory()->create(['title' => 'Hidden Draft', 'status' => 'draft']);
    $elsewhere = Post::factory()->create(['title' => 'Elsewhere Post', 'status' => 'published']);

    $published->categories()->attach($category);
    $draft->categories()->attach($category);
    $elsewhere->categories()->attach($other);

    $this->get(route('blog.category', $category))
        ->assertSuccessful()
        ->assertSee('News')
        ->assertSee('Visible Post')
        ->assertDontSee('Hidden Draft')
        ->assertDontSee('Elsewhere Post');
});

test('deleting a category detaches it from posts but keeps the posts', function () {
    $this->actingAs(superAdmin());
    $category = Category::factory()->create();
    $post = Post::factory()->create();
    $post->categories()->attach($category);

    $this->delete(route('admin.categories.destroy', $category))->assertRedirect();

    expect(Post::whereKey($post->id)->exists())->toBeTrue()
        ->and($post->fresh()->categories)->toHaveCount(0);
});

test('managing categories requires permission', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.categories.index'))->assertForbidden();
});
