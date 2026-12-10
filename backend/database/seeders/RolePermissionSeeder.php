<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'Ver eventos', 'slug' => 'events.view', 'group' => 'events'],
            ['name' => 'Criar eventos', 'slug' => 'events.create', 'group' => 'events'],
            ['name' => 'Editar eventos', 'slug' => 'events.edit', 'group' => 'events'],
            ['name' => 'Excluir eventos', 'slug' => 'events.delete', 'group' => 'events'],
            ['name' => 'Publicar eventos', 'slug' => 'events.publish', 'group' => 'events'],

            ['name' => 'Ver usuários', 'slug' => 'users.view', 'group' => 'users'],
            ['name' => 'Editar usuários', 'slug' => 'users.edit', 'group' => 'users'],
            ['name' => 'Bloquear usuários', 'slug' => 'users.block', 'group' => 'users'],
            ['name' => 'Alterar role de usuários', 'slug' => 'users.change-role', 'group' => 'users'],

            ['name' => 'Ver compras', 'slug' => 'purchases.view', 'group' => 'purchases'],
            ['name' => 'Reembolsar compras', 'slug' => 'purchases.refund', 'group' => 'purchases'],

            ['name' => 'Ver ingressos', 'slug' => 'tickets.view', 'group' => 'tickets'],
            ['name' => 'Fazer check-in', 'slug' => 'tickets.checkin', 'group' => 'tickets'],

            ['name' => 'Ver cupons', 'slug' => 'coupons.view', 'group' => 'coupons'],
            ['name' => 'Criar cupons', 'slug' => 'coupons.create', 'group' => 'coupons'],
            ['name' => 'Editar cupons', 'slug' => 'coupons.edit', 'group' => 'coupons'],
            ['name' => 'Excluir cupons', 'slug' => 'coupons.delete', 'group' => 'coupons'],

            ['name' => 'Ver relatórios', 'slug' => 'reports.view', 'group' => 'reports'],
            ['name' => 'Exportar relatórios', 'slug' => 'reports.export', 'group' => 'reports'],

            ['name' => 'Ver configurações', 'slug' => 'settings.view', 'group' => 'settings'],
            ['name' => 'Editar configurações', 'slug' => 'settings.edit', 'group' => 'settings'],

            ['name' => 'Enviar notificações', 'slug' => 'notifications.send', 'group' => 'notifications'],

            ['name' => 'Acessar EV - Pocket', 'slug' => 'pocket.access', 'group' => 'pocket'],
            ['name' => 'Gerenciar EV - Pocket', 'slug' => 'pocket.manage', 'group' => 'pocket'],

            ['name' => 'Ver roles', 'slug' => 'roles.view', 'group' => 'roles'],
            ['name' => 'Gerenciar roles', 'slug' => 'roles.manage', 'group' => 'roles'],
        ];

        foreach ($permissions as $perm) {
            Permission::query()->updateOrCreate(['slug' => $perm['slug']], $perm);
        }

        $allPermissionIds = Permission::pluck('id')->toArray();

        $admin = Role::query()->updateOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Administrador', 'description' => 'Acesso total ao sistema', 'is_system' => true]
        );
        $admin->permissions()->sync($allPermissionIds);

        $user = Role::query()->updateOrCreate(
            ['slug' => 'user'],
            ['name' => 'Usuário', 'description' => 'Acesso público ao sistema', 'is_system' => true]
        );
        $user->permissions()->sync([]);

        $organizer = Role::query()->updateOrCreate(
            ['slug' => 'organizador'],
            ['name' => 'Organizador', 'description' => 'Gerencia eventos próprios']
        );
        $organizerPerms = Permission::whereIn('slug', [
            'events.view', 'events.create', 'events.edit',
            'purchases.view', 'tickets.view', 'tickets.checkin',
            'coupons.view', 'coupons.create',
            'reports.view',
        ])->pluck('id')->toArray();
        $organizer->permissions()->sync($organizerPerms);

        $moderator = Role::query()->updateOrCreate(
            ['slug' => 'moderador'],
            ['name' => 'Moderador', 'description' => 'Visualiza usuários e realiza check-in']
        );
        $moderatorPerms = Permission::whereIn('slug', [
            'users.view', 'tickets.view', 'tickets.checkin', 'events.view',
        ])->pluck('id')->toArray();
        $moderator->permissions()->sync($moderatorPerms);
    }
}
