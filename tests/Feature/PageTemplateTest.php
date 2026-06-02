<?php

test('a static blade-file page renders at its registered route', function () {
    $this->get('/contact')
        ->assertSuccessful()
        ->assertSee('Send message');
});

test('the contact form validates and flashes a success message', function () {
    $this->post(route('contact.send'), ['name' => 'Ada', 'email' => 'ada@example.com', 'message' => 'Hello'])
        ->assertRedirect()
        ->assertSessionHas('status');
});

test('the contact form requires name, email and message', function () {
    $this->post(route('contact.send'), [])
        ->assertSessionHasErrors(['name', 'email', 'message']);
});
