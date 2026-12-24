<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateStaffCommand extends Command
{
    protected $signature = 'shishupath:create-staff';

    protected $description = 'Create a staff account (admin, reviewer or editor)';

    public function handle(): int
    {
        $name = text(label: __('admin.command.name'), required: true);
        $email = text(
            label: __('admin.command.email'),
            required: true,
            validate: fn (string $value): ?string => Validator::make(
                ['email' => $value],
                ['email' => ['email', 'unique:users,email']],
            )->errors()->first('email') ?: null,
        );
        $role = select(
            label: __('admin.command.role'),
            options: collect(UserRole::cases())->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->getLabel()])->all(),
        );
        $password = password(
            label: __('admin.command.password'),
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < 12 ? __('admin.command.password') : null,
        );

        User::create([
            'name' => $name,
            'email' => $email,
            'role' => UserRole::from((string) $role),
            'password' => $password,
        ]);

        $this->info(__('admin.command.created'));

        return self::SUCCESS;
    }
}
