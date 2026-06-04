<?php

use App\Models\Bread;
use App\Models\BreadField;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A throwaway related model for has-one / has-many tests, backed by an
 * ephemeral table created within the test (rolled back by RefreshDatabase).
 */
class RelChild extends Model
{
    protected $table = 'rel_children';

    protected $guarded = [];

    public $timestamps = false;
}

/**
 * Build an unsaved relationship BreadField with the given options.
 */
function relField(string $column, array $options): BreadField
{
    return new BreadField([
        'column_name' => $column,
        'label' => ucfirst($column),
        'type' => 'relationship',
        'options' => $options,
    ]);
}

beforeEach(function () {
    Schema::create('rel_children', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->unsignedBigInteger('owner_id')->nullable();
    });
});

test('belongsToMany syncs a pivot table and reads it back', function () {
    $post = Post::factory()->create();
    [$alpha, $beta] = Category::factory()->count(2)->create()->all();

    $field = relField('categories', [
        'relationship_type' => 'belongs_to_many',
        'related_model' => Category::class,
        'pivot_table' => 'category_post',
        'foreign_key' => 'post_id',
        'related_pivot_key' => 'category_id',
        'display_label' => 'name',
    ]);

    $handler = $field->handler();
    expect($handler->isMultiple($field))->toBeTrue();

    $request = Request::create('/', 'POST', ['categories' => [$beta->id, $alpha->id]]);
    $handler->afterSave($field, $request, $post);

    expect(DB::table('category_post')->where('post_id', $post->id)->pluck('category_id')->all())
        ->toEqualCanonicalizing([$alpha->id, $beta->id])
        ->and($handler->formValue($field, $post))->toEqualCanonicalizing([$alpha->id, $beta->id]);

    // Re-syncing replaces the set rather than duplicating.
    $handler->afterSave($field, Request::create('/', 'POST', ['categories' => [$alpha->id]]), $post);
    expect(DB::table('category_post')->where('post_id', $post->id)->pluck('category_id')->all())->toBe([$alpha->id]);
});

test('belongsToMany derives the pivot keys by convention — no FK fields needed', function () {
    $bread = Bread::create([
        'name' => 'Post', 'name_plural' => 'Posts', 'slug' => 'posts-rel',
        'model' => Post::class, 'table_name' => 'posts',
    ]);

    // Only the pivot table and model are configured — keys are left blank.
    $field = $bread->fields()->create([
        'column_name' => 'categories',
        'label' => 'Categories',
        'type' => 'relationship',
        'options' => [
            'relationship_type' => 'belongs_to_many',
            'related_model' => Category::class,
            'pivot_table' => 'category_post',
            'display_label' => 'name',
        ],
    ]);

    $post = Post::factory()->create();
    [$alpha, $beta] = Category::factory()->count(2)->create()->all();

    $field->handler()->afterSave($field, Request::create('/', 'POST', ['categories' => [$alpha->id, $beta->id]]), $post);

    // Convention keys: post_id (this) and category_id (related).
    expect(DB::table('category_post')->where('post_id', $post->id)->pluck('category_id')->all())
        ->toEqualCanonicalizing([$alpha->id, $beta->id])
        ->and($field->handler()->formValue($field, $post))->toEqualCanonicalizing([$alpha->id, $beta->id]);
});

test('hasMany sets the foreign key on the chosen related rows and detaches the rest', function () {
    $owner = Post::factory()->create();
    $keep = RelChild::create(['name' => 'Keep']);
    $add = RelChild::create(['name' => 'Add']);
    $drop = RelChild::create(['name' => 'Drop', 'owner_id' => $owner->id]);

    $field = relField('kids', [
        'relationship_type' => 'has_many',
        'related_model' => RelChild::class,
        'foreign_key' => 'owner_id',
        'display_label' => 'name',
    ]);

    $field->handler()->afterSave($field, Request::create('/', 'POST', ['kids' => [$keep->id, $add->id]]), $owner);

    expect(RelChild::find($keep->id)->owner_id)->toBe($owner->id)
        ->and(RelChild::find($add->id)->owner_id)->toBe($owner->id)
        ->and(RelChild::find($drop->id)->owner_id)->toBeNull()
        ->and($field->handler()->formValue($field, $owner))->toEqualCanonicalizing([$keep->id, $add->id]);
});

test('hasOne links a single related row and clears the previous one', function () {
    $owner = Post::factory()->create();
    $old = RelChild::create(['name' => 'Old', 'owner_id' => $owner->id]);
    $new = RelChild::create(['name' => 'New']);

    $field = relField('child', [
        'relationship_type' => 'has_one',
        'related_model' => RelChild::class,
        'foreign_key' => 'owner_id',
        'display_label' => 'name',
    ]);

    expect($field->handler()->isMultiple($field))->toBeFalse();

    $field->handler()->afterSave($field, Request::create('/', 'POST', ['child' => $new->id]), $owner);

    expect(RelChild::find($new->id)->owner_id)->toBe($owner->id)
        ->and(RelChild::find($old->id)->owner_id)->toBeNull()
        ->and($field->handler()->formValue($field, $owner))->toBe($new->id);
});
