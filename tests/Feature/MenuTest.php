<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Support\Facades\Blade;

beforeEach(function () {
    $this->actingAs(superAdmin());
});

/**
 * The builder's JSON update payload for a menu.
 */
function menuPayload(string $name, string $slug, array $items): array
{
    return ['payload' => json_encode(['name' => $name, 'slug' => $slug, 'items' => $items])];
}

test('a menu can be created and opens its builder', function () {
    $this->post(route('admin.menus.store'), ['name' => 'Header', 'slug' => 'header'])
        ->assertRedirect();

    $menu = Menu::firstOrFail();

    expect($menu->name)->toBe('Header')->and($menu->slug)->toBe('header');
    $this->get(route('admin.menus.edit', $menu))->assertSuccessful();
});

test('the slug is derived from the name when left blank', function () {
    $this->post(route('admin.menus.store'), ['name' => 'Main Nav', 'slug' => ''])
        ->assertRedirect();

    expect(Menu::firstOrFail()->slug)->toBe('main-nav');
});

test('the builder saves items and nests sub-menus by parent', function () {
    $menu = Menu::factory()->create(['slug' => 'header']);

    $this->put(route('admin.menus.update', $menu), menuPayload('Header', 'header', [
        ['uid' => 'a', 'title' => 'Home', 'url' => '/', 'target' => '_self', 'parent' => ''],
        ['uid' => 'b', 'title' => 'Products', 'url' => '/products', 'target' => '_self', 'parent' => ''],
        ['uid' => 'c', 'title' => 'Shoes', 'url' => '/products/shoes', 'target' => '_blank', 'parent' => 'b'],
    ]))->assertRedirect(route('admin.menus.index'));

    $tree = $menu->fresh()->tree();

    expect($tree)->toHaveCount(2)
        ->and($tree[0]->title)->toBe('Home')
        ->and($tree[1]->title)->toBe('Products')
        ->and($tree[1]->children)->toHaveCount(1)
        ->and($tree[1]->children[0]->title)->toBe('Shoes')
        ->and($tree[1]->children[0]->opensInNewTab())->toBeTrue();
});

test('saving a menu requires a title for every item', function () {
    $menu = Menu::factory()->create();

    $this->put(route('admin.menus.update', $menu), menuPayload('X', 'x', [
        ['uid' => 'a', 'title' => '', 'url' => '/', 'target' => '_self', 'parent' => ''],
    ]))->assertSessionHasErrors('items.0.title');
});

test('the menu() helper returns a nested tree by slug', function () {
    $menu = Menu::factory()->create(['slug' => 'footer']);
    $parent = MenuItem::factory()->for($menu)->create(['title' => 'Legal', 'order' => 0]);
    MenuItem::factory()->for($menu)->create(['title' => 'Privacy', 'parent_id' => $parent->id, 'order' => 1]);

    $tree = menu('footer');

    expect($tree)->toHaveCount(1)
        ->and($tree->first()->title)->toBe('Legal')
        ->and($tree->first()->children->first()->title)->toBe('Privacy');

    expect(menu('does-not-exist'))->toBeEmpty();
});

test('the x-menu component renders a nested list', function () {
    $menu = Menu::factory()->create(['slug' => 'header']);
    $parent = MenuItem::factory()->for($menu)->create(['title' => 'Shop', 'url' => '/shop', 'order' => 0]);
    MenuItem::factory()->for($menu)->create(['title' => 'Sale', 'url' => '/sale', 'parent_id' => $parent->id, 'order' => 1]);

    $html = Blade::render('<x-menu location="header" />');

    expect($html)->toContain('class="menu menu-header"')
        ->toContain('Shop')
        ->toContain('sub-menu')
        ->toContain('Sale');
});

test('a user without the menu permission is forbidden', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.menus.index'))->assertForbidden();
});
