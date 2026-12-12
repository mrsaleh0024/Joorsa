<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Enums;

/**
 * The role vocabulary (S08 4.2, registry key membership.role).
 * owner is never assignable, transferable or revocable — exactly
 * one owner per shop, enforced by a partial unique index.
 */
enum MembershipRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Sales = 'sales';
    case Packer = 'packer';
    case Viewer = 'viewer';
    case Custom = 'custom';
}
