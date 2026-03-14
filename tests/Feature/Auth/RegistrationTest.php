<?php

test('registration routes are not available', function () {
    $response = $this->get('/register');

    $response->assertNotFound();
    $this->post('/register', [])->assertNotFound();
});
