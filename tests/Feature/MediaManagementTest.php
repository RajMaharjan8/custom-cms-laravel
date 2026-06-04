<?php

use App\Models\Media;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('a super admin can browse the media library', function () {
    $this->actingAs(superAdmin());

    $this->get(route('admin.media.index'))
        ->assertSuccessful()
        ->assertSee('Media library');
});

test('a super admin can upload a file to the media library', function () {
    Storage::fake('public');
    $admin = superAdmin();
    $this->actingAs($admin);

    $this->post(route('admin.media.store'), [
        'name' => 'Hero image',
        'alt_text' => 'A hero banner',
        'file' => UploadedFile::fake()->image('hero.jpg', 800, 600),
    ])->assertRedirect(route('admin.media.index'));

    $media = Media::first();

    expect($media)->not->toBeNull()
        ->and($media->name)->toBe('Hero image')
        ->and($media->width)->toBe(800)
        ->and($media->height)->toBe(600)
        ->and($media->uploaded_by)->toBe($admin->id);

    Storage::disk('public')->assertExists($media->path);
});

test('uploading an image also generates a compressed thumbnail', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $this->post(route('admin.media.store'), [
        'name' => 'Wide',
        'file' => UploadedFile::fake()->image('wide.jpg', 1200, 800),
    ])->assertRedirect();

    $media = Media::firstOrFail();

    expect($media->thumbnail_path)->not->toBeNull()
        ->and($media->thumbnail_url)->toContain($media->thumbnail_path);

    Storage::disk('public')->assertExists($media->thumbnail_path);
});

test('thumbnail_url falls back to the original when no thumbnail exists', function () {
    $media = Media::factory()->create(['thumbnail_path' => null, 'path' => 'media/x.jpg']);

    expect($media->thumbnail_url)->toBe($media->url);
});

test('uploading without a file fails validation', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.media.store'), ['name' => 'No file'])
        ->assertSessionHasErrors('file');
});

test('a super admin can update media metadata', function () {
    $this->actingAs(superAdmin());
    $media = Media::factory()->create(['name' => 'Old name']);

    $this->put(route('admin.media.update', $media), [
        'name' => 'New name',
        'alt_text' => 'Updated alt',
    ])->assertRedirect(route('admin.media.index'));

    $media->refresh();

    expect($media->name)->toBe('New name')
        ->and($media->alt_text)->toBe('Updated alt');
});

test('deleting media removes the record and the underlying file', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $path = UploadedFile::fake()->image('photo.png')->store('media', 'public');
    $media = Media::factory()->create(['disk' => 'public', 'path' => $path]);

    $this->delete(route('admin.media.destroy', $media))
        ->assertRedirect(route('admin.media.index'));

    $this->assertModelMissing($media);
    Storage::disk('public')->assertMissing($path);
});

test('a user without the browse permission is forbidden', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.media.index'))->assertForbidden();
});

test('the inline upload endpoint stores a file and returns its id as json', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $response = $this->postJson(route('admin.media.upload'), [
        'file' => UploadedFile::fake()->image('inline.jpg', 600, 400),
    ]);

    $response->assertSuccessful()->assertJsonStructure(['id', 'thumbnail_url']);

    $media = Media::find($response->json('id'));
    expect($media)->not->toBeNull();
    Storage::disk('public')->assertExists($media->path);
});

test('the inline upload endpoint rejects non-image files', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $this->postJson(route('admin.media.upload'), [
        'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
    ])->assertJsonValidationErrorFor('file');

    expect(Media::count())->toBe(0);
});

test('the inline upload endpoint requires the create permission', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create());

    $this->postJson(route('admin.media.upload'), [
        'file' => UploadedFile::fake()->image('inline.jpg'),
    ])->assertForbidden();
});

test('the picker auto-selects uploaded media, replacing in single mode', function () {
    $this->actingAs(superAdmin());
    $a = Media::factory()->create(['mime_type' => 'image/jpeg']);
    $b = Media::factory()->create(['mime_type' => 'image/jpeg']);

    Livewire::test('admin.media-picker', ['name' => 'photo'])
        ->call('selectUploaded', [$a->id])
        ->assertSet('selected', [$a->id])
        ->call('selectUploaded', [$b->id])
        ->assertSet('selected', [$b->id]);
});

test('the picker auto-selects uploaded media, appending in multiple mode', function () {
    $this->actingAs(superAdmin());
    $existing = Media::factory()->create(['mime_type' => 'image/jpeg']);
    $a = Media::factory()->create(['mime_type' => 'image/jpeg']);
    $b = Media::factory()->create(['mime_type' => 'image/jpeg']);

    Livewire::test('admin.media-picker', ['name' => 'gallery', 'multiple' => true, 'value' => [$existing->id]])
        ->call('selectUploaded', [$a->id, $b->id])
        ->assertSet('selected', [$existing->id, $a->id, $b->id]);
});
