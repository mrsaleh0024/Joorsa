<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Geo Texts
    |--------------------------------------------------------------------------
    | Labels and hints of the province/city picker (S06 section 8).
    |
    */

    'province' => [
        'label' => 'استان',
        'placeholder' => 'استان را انتخاب کنید',
    ],

    'city' => [
        'label' => 'شهر',
        'placeholder' => 'شهر را انتخاب کنید',
        'disabled_hint' => 'اول استان رو انتخاب کنید',
        // :county arrives as the county name.
        'duplicate_hint' => 'شهرستان :county',
    ],

];
