<?php

namespace App\Console\Commands;

use App\Domain\Shared\Permissions\PermissionCatalog;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'convivio:admin', description: 'Crea o actualiza un administrador del convivio')]
class CreateAdminCommand extends Command
{
    protected $signature = 'convivio:admin {email} {--name=Administrador} {--role=Administrador}';

    public function handle(): int
    {
        $this->callSilent('db:seed', ['--class' => PermissionSeeder::class, '--force' => true]);

        $email = Str::lower((string) $this->argument('email'));
        $role = (string) $this->option('role');

        if (! array_key_exists($role, PermissionCatalog::roles())) {
            $this->error(__('Rol desconocido: :role', ['role' => $role]));

            return self::FAILURE;
        }

        $password = $this->input->isInteractive()
            ? (string) $this->secret(__('Contraseña (vacío = generar una)'))
            : '';

        $generated = $password === '';
        $password = $generated ? Str::password(16) : $password;

        $user = User::firstOrNew(['email' => $email]);

        // forceFill: email_verified_at no es asignable en masa en User.
        $user->forceFill([
            'name' => (string) $this->option('name'),
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ])->save();

        $user->syncRoles([$role]);

        $this->info(__('Usuario :email listo con rol :role.', ['email' => $email, 'role' => $role]));

        if ($generated) {
            $this->warn(__('Contraseña generada (cópiala ahora, no se vuelve a mostrar): :password', ['password' => $password]));
        }

        return self::SUCCESS;
    }
}
