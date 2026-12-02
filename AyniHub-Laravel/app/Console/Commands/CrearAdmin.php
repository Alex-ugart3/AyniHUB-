<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;


class CrearAdmin extends Command
{
    protected $signature = 'aynihub:admin {correo : Correo con el que ingresará} {nombre=Administrador : Nombre visible}';

    protected $description = 'Crea un administrador (rol gestor) o cambia la contraseña de uno existente';

    public function handle(): int
    {
        $correo = User::normalizeContact($this->argument('correo'));
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }

        $clave = $this->secret('Contraseña (mínimo 8 caracteres, con letras y números)');
        if (strlen($clave) < 8 || ! preg_match('/[A-Za-z]/', $clave) || ! preg_match('/[0-9]/', $clave)) {
            $this->error('La contraseña debe tener 8 o más caracteres, con letras y números.');

            return self::FAILURE;
        }

        $admin = User::firstOrNew(['contact' => $correo]);
        $admin->forceFill([
            'name' => $admin->exists ? $admin->name : $this->argument('nombre'),
            'email' => $correo,
            'password' => Hash::make($clave),
            'role' => 'gestor',
            'is_active' => true,
        ])->save();

        $this->info("Administrador listo: {$correo}");

        return self::SUCCESS;
    }
}
