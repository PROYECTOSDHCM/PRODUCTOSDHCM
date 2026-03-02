<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Console\Command;

class MakeApiKey extends Command
{
    protected $signature = 'make:apikey
                            {email : Email del usuario al que se asignará la clave}
                            {--name= : Nombre descriptivo para esta clave (ej. MetaTrader5-Live)}';

    protected $description = 'Genera una nueva API key para un usuario';

    public function handle(): int
    {
        $email = $this->argument('email');
        $user  = User::where('email', $email)->first();

        if ($user === null) {
            $this->error("No se encontró ningún usuario con email: {$email}");
            return self::FAILURE;
        }

        $name   = $this->option('name') ?? 'Default';
        $key    = bin2hex(random_bytes(32)); // 64 caracteres hex

        $apiKey = ApiKey::create([
            'user_id' => $user->id,
            'name'    => $name,
            'key'     => $key,
        ]);

        $this->info('API key creada correctamente.');
        $this->table(
            ['Campo', 'Valor'],
            [
                ['ID',         $apiKey->id],
                ['Usuario',    "{$user->name} <{$user->email}>"],
                ['Nombre',     $apiKey->name],
                ['API Key',    $key],
                ['Creada el',  $apiKey->created_at],
            ]
        );
        $this->warn('Guarda esta clave en un lugar seguro. No se mostrará de nuevo.');

        return self::SUCCESS;
    }
}
