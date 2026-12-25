<?php

namespace App\Support\Google;

/**
 * What we read from Google: its id for the person, and their address.
 */
readonly class GoogleIdentity
{
    public function __construct(
        public string $id,
        public string $email,
        public bool $emailVerified,
        /** Google itself runs this mailbox, so it surely belongs to the person now. */
        public bool $googleRunsMailbox,
    ) {}
}
