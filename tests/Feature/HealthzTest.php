<?php

declare(strict_types=1);

it('reports ok when database and redis answer', function () {
    $this->get('/healthz')
        ->assertOk()
        ->assertJson(['status' => 'ok']);
});
