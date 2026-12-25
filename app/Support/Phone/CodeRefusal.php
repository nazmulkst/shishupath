<?php

namespace App\Support\Phone;

/**
 * Why a code was not sent.
 */
enum CodeRefusal: string
{
    // A code went to this number less than a minute ago.
    case Wait = 'wait';
    // This number has had its codes for today.
    case NumberLimit = 'number_limit';
    // The site has sent its codes for today.
    case SiteLimit = 'site_limit';
}
