<?php

declare(strict_types=1);

namespace App\Modules\Support\Social;

/**
 * The four social networks a shop or a customer may publish a
 * handle for (S08/S09). The string values are the canonical ids of
 * the Registry keys.
 */
enum SocialNetwork: string
{
    case Instagram = 'instagram';
    case Telegram = 'telegram';
    case Bale = 'bale';
    case Eitaa = 'eitaa';
}
