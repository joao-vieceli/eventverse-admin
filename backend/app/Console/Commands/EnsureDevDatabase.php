<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class EnsureDevDatabase extends Command
{
    protected $signature = 'eventverse:ensure-dev
                            {--force-seed : Reaplica o seeder mesmo se já houver usuários}';

    protected $description = 'Valida o SQLite de desenvolvimento: migrate + seed se vazio; garante contas admin/user';

    public function handle(): int
    {
        $db = config('database.connections.sqlite.database');
        $this->info("DB: {$db}");

        if (config('database.default') !== 'sqlite') {
            $this->warn('Conexão padrão não é sqlite — abortando ensure-dev (evita tocar DB de produção).');

            return self::FAILURE;
        }

        Artisan::call('migrate', ['--force' => true]);
        $this->line(trim(Artisan::output()));

        $users = User::query()->count();
        $roles = Role::query()->count();
        $this->line("users={$users} roles={$roles}");

        $needsSeed = $this->option('force-seed')
            || $users === 0
            || $roles === 0
            || ! User::query()->where('email', 'admin@eventverse.com')->exists();

        if ($needsSeed) {
            $this->warn('Banco incompleto — rodando db:seed (idempotente).');
            Artisan::call('db:seed', ['--force' => true]);
            $this->line(trim(Artisan::output()));
        } else {
            $this->info('Banco OK — seed não necessário.');
        }

        $adminOk = User::query()->where('email', 'admin@eventverse.com')->exists();
        $userOk = User::query()->where('email', 'user@example.com')->exists();
        $rolesOk = Role::query()->count() > 0;

        if (! $adminOk || ! $userOk || ! $rolesOk) {
            $this->error('Falha: contas/roles de desenvolvimento ausentes após ensure-dev.');

            return self::FAILURE;
        }

        $this->info('OK — admin@eventverse.com / user@example.com (password)');

        return self::SUCCESS;
    }
}
