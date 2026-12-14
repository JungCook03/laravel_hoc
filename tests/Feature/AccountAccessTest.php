<?php

use App\Models\User;

test('each role lands on its own home page after login', function (string $role, string $routeName) {
    $user = User::factory()->create(['role' => $role]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($routeName, absolute: false));

    $this->assertAuthenticatedAs($user);
})->with([
    'admin' => ['admin', 'users.index'],
    'editor' => ['editor', 'orders.index'],
    'user' => ['user', 'my-orders.index'],
]);

test('locked accounts cannot log in', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a user locked while logged in is signed out on the next request', function () {
    $user = User::factory()->create(['role' => 'user']);
    $this->actingAs($user)->get(route('my-orders.index'))->assertOk();

    $user->update(['is_active' => false]);

    $this->get(route('my-orders.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('editors cannot reach user management', function () {
    $editor = User::factory()->create(['role' => 'editor']);

    $this->actingAs($editor)->get(route('users.index'))->assertForbidden();
    $this->actingAs($editor)->get(route('categories.index'))->assertOk();
});
