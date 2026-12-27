<?php

namespace App\Models;

use App\Support\Mail\MailEncryption;
use App\Support\Mail\MailProvider;
use Illuminate\Database\Eloquent\Model;

/**
 * The mail server saved in the admin panel (one row). An empty host means
 * the .env mail settings are used. Only admins may change it.
 *
 * @property ?MailProvider $provider
 * @property ?string $host
 * @property ?int $port
 * @property MailEncryption $encryption
 * @property ?string $username
 * @property ?string $password
 * @property ?string $from_address
 * @property ?string $from_name
 */
class MailSetting extends Model
{
    protected $fillable = ['provider', 'host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name'];

    protected $hidden = ['password'];

    protected $attributes = ['encryption' => 'starttls'];

    /**
     * The saved row, or a new empty one.
     */
    public static function current(): self
    {
        return self::query()->oldest('id')->first() ?? new self;
    }

    public function isActive(): bool
    {
        return filled($this->host) && filled($this->port);
    }

    protected function casts(): array
    {
        return [
            'provider' => MailProvider::class,
            'port' => 'integer',
            'encryption' => MailEncryption::class,
            'password' => 'encrypted',
        ];
    }
}
