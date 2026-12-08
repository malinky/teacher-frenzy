<?php

use App\Models\User;

it('sends guests to the login page', function () {
    $this->get('/')->assertRedirect(route('login'));
});

it('sends teachers to their dashboard', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
});
