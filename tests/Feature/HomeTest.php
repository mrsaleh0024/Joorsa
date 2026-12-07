<?php

declare(strict_types=1);

it('renders the minimal home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(__('ui.app.tagline'));
});
