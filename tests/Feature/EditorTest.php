<?php

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('the rich editor uploads an image to the media library and returns its url', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $this->post(route('admin.editor.upload'), [
        'upload' => UploadedFile::fake()->image('inline.jpg', 600, 400),
    ])
        ->assertSuccessful()
        ->assertJsonStructure(['url']);

    expect(Media::count())->toBe(1);
});

test('the editor upload rejects non-images', function () {
    $this->actingAs(superAdmin());

    $this->post(route('admin.editor.upload'), [
        'upload' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('upload');
});

test('guests cannot upload editor images', function () {
    $this->post(route('admin.editor.upload'), [
        'upload' => UploadedFile::fake()->image('x.jpg'),
    ])->assertRedirect(route('login'));
});
