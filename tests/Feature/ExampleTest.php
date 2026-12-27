<?php

test('halaman utama diarahkan ke dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});