<?php

namespace App\Support\Sms;

use RuntimeException;

/**
 * Its message must never hold the number or the text.
 */
class SmsFailed extends RuntimeException {}
