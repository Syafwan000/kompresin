<?php

use Illuminate\Support\Facades\Http;

test('the application returns a successful response', function () {
    Http::fake(fn () => Http::response(['value' => 80]));

    $response = $this->get('/');

    $response->assertStatus(200);
});
