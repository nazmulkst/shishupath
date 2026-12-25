<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A parent's agreement that we keep a child's profile.
 *
 * @property Carbon $given_at
 * @property Carbon|null $withdrawn_at
 */
#[Fillable(['version', 'given_at', 'withdrawn_at'])]
class Consent extends Model
{
    /**
     * Change this whenever the consent text in lang/bn/parents.php changes
     * its meaning. Parents are then asked again before adding or changing
     * a child.
     */
    public const CURRENT_VERSION = '2026-12-25.2';

    public $timestamps = false;

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('withdrawn_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['given_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }
}
