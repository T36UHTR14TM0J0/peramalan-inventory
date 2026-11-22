<?php

use App\Models\User;

test('halaman dashboard admin dapat diakses setelah login', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $response = $this->actingAs($admin)->get('/Admin');

    $response->assertStatus(200);
});
