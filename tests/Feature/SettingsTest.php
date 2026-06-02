<?php

use App\Models\Media;
use App\Models\Setting;
use Database\Seeders\SettingSeeder;

beforeEach(function () {
    $this->actingAs(superAdmin());
    $this->seed(SettingSeeder::class);
});

test('the settings page renders settings grouped by category', function () {
    $this->get(route('admin.settings.index'))
        ->assertSuccessful()
        ->assertSee('Site')
        ->assertSee('Site name')
        ->assertSee('General');
});

test('saving persists each setting value by its input name', function () {
    $this->put(route('admin.settings.save'), [
        Setting::where('key', 'site.name')->firstOrFail()->inputName() => 'My Blog',
        Setting::where('key', 'site.description')->firstOrFail()->inputName() => 'Hello world',
        Setting::where('key', 'general.maintenance_mode')->firstOrFail()->inputName() => '1',
    ])->assertRedirect();

    expect(Setting::value('site.name'))->toBe('My Blog')
        ->and(Setting::value('site.description'))->toBe('Hello world')
        ->and(Setting::value('general.maintenance_mode'))->toBeTrue();
});

test('an image setting stores the selected media id', function () {
    $media = Media::factory()->create();

    $this->put(route('admin.settings.save'), [
        Setting::where('key', 'site.name')->firstOrFail()->inputName() => 'Required',
        Setting::where('key', 'site.logo')->firstOrFail()->inputName() => $media->id,
    ])->assertRedirect();

    expect(Setting::value('site.logo'))->toBe((string) $media->id);
});

test('a required setting cannot be saved blank', function () {
    $this->put(route('admin.settings.save'), [
        Setting::where('key', 'site.name')->firstOrFail()->inputName() => '',
    ])->assertSessionHasErrors(Setting::where('key', 'site.name')->firstOrFail()->inputName());
});

test('a new setting definition can be created', function () {
    $this->post(route('admin.settings.store'), [
        'payload' => json_encode([
            'key' => 'social.twitter',
            'display_name' => 'Twitter URL',
            'group' => 'Social',
            'type' => 'text',
            'required' => false,
            'order' => 1,
            'choices' => [],
            'subfields' => [],
        ]),
    ])->assertRedirect();

    expect(Setting::where('key', 'social.twitter')->where('group', 'Social')->exists())->toBeTrue();
});

test('a dropdown setting definition stores its choices', function () {
    $this->post(route('admin.settings.store'), [
        'payload' => json_encode([
            'key' => 'site.theme',
            'display_name' => 'Theme',
            'group' => 'Site',
            'type' => 'select',
            'required' => false,
            'order' => 5,
            'choices' => [['key' => 'light', 'label' => 'Light'], ['key' => 'dark', 'label' => 'Dark']],
            'subfields' => [],
        ]),
    ])->assertRedirect();

    expect(Setting::where('key', 'site.theme')->firstOrFail()->options['choices'])
        ->toBe(['light' => 'Light', 'dark' => 'Dark']);
});

test('a duplicate key is rejected', function () {
    $this->post(route('admin.settings.store'), [
        'payload' => json_encode([
            'key' => 'site.name',
            'display_name' => 'Dupe',
            'group' => 'Site',
            'type' => 'text',
        ]),
    ])->assertSessionHasErrors('key');
});

test('a setting can be deleted', function () {
    $setting = Setting::where('key', 'site.description')->firstOrFail();

    $this->delete(route('admin.settings.destroy', $setting))->assertRedirect();

    expect(Setting::where('key', 'site.description')->exists())->toBeFalse();
});

test('the setting helper returns the typed value or a default', function () {
    Setting::where('key', 'site.name')->firstOrFail()->storeValue('Helper Co');

    expect(setting('site.name'))->toBe('Helper Co')
        ->and(setting('missing.key', 'fallback'))->toBe('fallback');
});
