<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventVerseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $adminRole = Role::where('slug', 'admin')->first();
        $userRole = Role::where('slug', 'user')->first();

        User::query()->updateOrCreate(
            ['email' => 'admin@eventverse.com'],
            [
                'name' => 'Admin EventVerse',
                'password' => 'password',
                'role_id' => $adminRole->id,
                'cpf' => null,
                'cep' => null,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'role_id' => $userRole->id,
            ]
        );

        // Evento fixo para o Tour (slug estável para URL /tour/:slug)
        $fixedTourSlug = 'electra-festival-2025-4302';
        $electra = [
            'name' => 'Electra Festival 2025',
            'description' => 'Festival de música eletrônica com atrações internacionais.',
            'category' => 'show',
            'starts_at' => now()->addDays(30)->setHour(20)->setMinute(0),
            'ends_at' => now()->addDays(31)->setHour(4)->setMinute(0),
            'capacity' => 8400,
            'status' => 'published',
            'matterport_url' => 'https://my.matterport.com/show/?m=E8cj4FGX6V1',
            'slug' => $fixedTourSlug,
            'is_live' => false,
        ];

        $electraTicketTypes = [
            ['name' => 'Acesso Digital', 'description' => 'Transmissão ao vivo', 'price' => 49.00, 'quantity_available' => 5000],
            ['name' => 'VIP Digital', 'description' => 'Acesso + área exclusiva chat', 'price' => 120.00, 'quantity_available' => 500],
        ];

        $event = Event::query()->where('slug', $fixedTourSlug)->first();
        if (! $event) {
            $event = Event::create($electra);
        } else {
            $event->update(collect($electra)->except(['slug'])->all());
        }
        // Cria os tipos apenas se não existirem (idempotente)
        if ($event->ticketTypes()->count() === 0) {
            foreach ($electraTicketTypes as $tt) {
                $event->ticketTypes()->create($tt);
            }
        }

        $events = [
            [
                'name' => 'Innovation Summit BR',
                'slug' => 'innovation-summit-br',
                'description' => 'Conferência corporativa de inovação e tecnologia.',
                'category' => 'corporativo',
                'starts_at' => now()->addDays(45)->setHour(9)->setMinute(0),
                'ends_at' => now()->addDays(45)->setHour(18)->setMinute(0),
                'capacity' => 2000,
                'status' => 'published',
                'matterport_url' => 'https://my.matterport.com/show/?m=E8cj4FGX6V1',
                'ticket_types' => [
                    ['name' => 'Participante', 'description' => 'Acesso às palestras', 'price' => 320.00, 'quantity_available' => 1500],
                ],
            ],
            [
                'name' => 'Dev & Design Con 2025',
                'slug' => 'dev-design-con-2025',
                'description' => 'Conferência para desenvolvedores e designers.',
                'category' => 'conferencia',
                'starts_at' => now()->addDays(60)->setHour(8)->setMinute(30),
                'ends_at' => now()->addDays(62)->setHour(18)->setMinute(0),
                'capacity' => 3500,
                'status' => 'published',
                'matterport_url' => 'https://my.matterport.com/show/?m=E8cj4FGX6V1',
                'ticket_types' => [
                    ['name' => 'Acesso Digital', 'description' => 'Transmissão ao vivo', 'price' => 290.00, 'quantity_available' => 2000],
                    ['name' => 'Workshop', 'description' => 'Acesso + workshops práticos', 'price' => 450.00, 'quantity_available' => 300],
                ],
            ],
        ];

        foreach ($events as $data) {
            $ticketTypes = $data['ticket_types'];
            unset($data['ticket_types']);
            $data['is_live'] = false;
            $event = Event::query()->updateOrCreate(
                ['slug' => $data['slug']],
                collect($data)->except('slug')->all()
            );
            if ($event->ticketTypes()->count() === 0) {
                foreach ($ticketTypes as $tt) {
                    $event->ticketTypes()->create($tt);
                }
            }
        }
    }
}
