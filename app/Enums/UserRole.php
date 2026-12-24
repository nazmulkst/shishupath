<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Staff roles. Users without a role (parents, from Phase 11) are not staff.
 */
enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Reviewer = 'reviewer';
    case Editor = 'editor';

    public function getLabel(): string
    {
        return __('admin.roles.'.$this->value);
    }

    /**
     * Reviewers and admins may publish lessons.
     */
    public function canPublish(): bool
    {
        return $this === self::Admin || $this === self::Reviewer;
    }

    /**
     * Roles that can publish or manage staff must use an authenticator app.
     */
    public function requiresMfa(): bool
    {
        return $this->canPublish();
    }
}
