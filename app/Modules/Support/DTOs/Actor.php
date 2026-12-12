<?php

declare(strict_types=1);

namespace App\Modules\Support\DTOs;

use App\Modules\Support\Enums\ActorType;

/**
 * Who performed an event or audit action (S05 4.10): a membership,
 * a customer on the public page, a super admin (label only, no id)
 * or a system job.
 */
final class Actor
{
    private function __construct(
        public readonly ActorType $type,
        public readonly ?int $id,
        public readonly string $label,
    ) {}

    public static function membership(int $id, string $label = ''): self
    {
        return new self(ActorType::Membership, $id, $label);
    }

    public static function customer(?int $id): self
    {
        return new self(ActorType::Customer, $id, '');
    }

    public static function admin(string $label): self
    {
        return new self(ActorType::Admin, null, $label);
    }

    public static function system(string $job): self
    {
        return new self(ActorType::System, null, $job);
    }

    /**
     * A logged-in seller acting on their own account (S07 section 9).
     */
    public static function user(int $id, string $label = ''): self
    {
        return new self(ActorType::User, $id, $label);
    }
}
