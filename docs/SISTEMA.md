# EventVerse — Documentação do Sistema

> Mantenha este arquivo atualizado sempre que o código mudar. Ver regra em `.cursor/rules/documentation.mdc`.

## Visão geral

EventVerse Admin é o backoffice. API Laravel 12 e um app Vue 3. A loja está em `eventverse-ecommerce` ([ADR-003](./ADR-003-repositorio-admin.md)).

| Camada | Tecnologia | Pasta |
|--------|------------|-------|
| API | Laravel 12, PHP 8.2+, Sanctum | `backend/` |
| Backoffice | Vue 3, Vite, Pinia, TypeScript | `frontend/` |
| Deploy | Docker Compose (profiles dev e prod) | `deploy/` |
| Banco (dev) | SQLite em volume Docker | volume `admin-sqlite` |

## Arquitetura

```
Site (eventverse.com)          Admin (admin.eventverse.com)
frontend-site :5173       frontend-admin :5174
          \                              /
           └──── nginx ──── /api/* ─────┘
                            ↓
                   backend:8000 (Laravel)
              contextos /api/site/* e /api/admin/*
                            ↓
                        SQLite (volume)
```

Em dev via Docker: Site em **http://localhost:8000**, Admin em **http://localhost:8001** (ou `http://admin.localhost:8000`). Os dois apps compartilham a mesma API e o mesmo banco; nunca importam código um do outro (só via `cópias locais de cada projeto`).

A lógica de negócio está nos **controllers** (`app/Http/Controllers/Api/`, com `Site/` e `Admin/` para auth). Não há camada Service separada.

## Autenticação (por contexto — ADR-001)

- **Sanctum** com tokens Bearer (`Authorization: Bearer {token}`), escopados por contexto
- Roles: `user` (padrão) e `admin`, com roles/permissões dinâmicas
- **Site:** `POST /api/site/auth/register` aberto (role `user`), `POST /api/site/auth/login` só para clientes (admin recebe `403`); token `site-auth` expira em 30 dias; sessão em `localStorage.eventverse_site_token`. **Login com Google** (Socialite): `GET /api/site/auth/google/redirect|callback` cria/vincula conta por e-mail verificado (`users.google_id`, senha nullable p/ contas só-Google) e emite o mesmo `site-auth`; admins rejeitados
- **Admin:** `POST /api/admin/auth/login` só para role `admin`; **sem registro público**; token `admin-auth` expira em 12 horas; sessão em `localStorage.eventverse_admin_token`
- Middleware `token-context` impede usar token de um contexto nas rotas do outro; middleware `admin` bloqueia rotas administrativas (403 se não for admin)
- Rate limit: register 6/min, login 10/min (por contexto)
- Rotas legadas sem contexto (`/login`, `/register`, `/events`, `/checkout`…) seguem como aliases durante a migração

## Modelo de dados

### User
- Campos: `name`, `email`, `password`, `cpf`, `cep`, `role`
- Relacionamentos: `hasMany Purchase`

### Event
- Campos: `name`, `slug`, `description`, `category`, `starts_at`, `ends_at`, `capacity`, `image_url`, `matterport_url`, `is_live`, `status`
- Status: `draft`, `published`, `live`, `ended`
- Categorias: `show`, `corporativo`, `conferencia`
- Scopes: `published()` (status published/live), `upcoming()` (starts_at > now)
- Relacionamentos: `hasMany TicketType`, `hasMany Purchase`

### TicketType
- Campos: `event_id`, `name`, `description`, `price`, `quantity_available`
- Atributos computados: `sold_count`, `available` (quantity_available - sold_count)

### Purchase
- Campos: `user_id`, `event_id`, `total_amount`, `payment_method`, `status`, `paid_at`
- Status: `pending`, `paid`, `refunded`
- Pagamento: `pix` ou `card` — checkout cria pedido `pending`; `POST /checkout/{id}/confirm-payment` confirma (simula gateway) e libera ingressos
- **`event_id` pode ser nulo:** pedidos fechados pelo carrinho são multi-evento (vários eventos num só pedido/pagamento); os eventos são derivados dos tipos dos ingressos (`Purchase::distinctEvents()`)
- Reembolso admin: compra `paid` → `refunded` (`refunded_at`, `refund_reason`); ingressos ganham `cancelled_at` e deixam de contar em `sold_count`

### Cart / CartItem
- Carrinho persistido por conta: `carts` (1 por usuário) + `cart_items` (tipo de ingresso, quantidade 1–10, titular próprio por item)
- Não reserva estoque nem congela preço: tudo é revalidado/recalculado no fechamento (`POST /site/cart/checkout`, transação)
- Fechar o carrinho gera 1 Purchase Pix `pending` com todos os ingressos e esvazia o carrinho

### Ticket
- Campos: `purchase_id`, `ticket_type_id`, `holder_name`, `holder_email`, `holder_cpf`, `code`, `used_at`
- Código gerado automaticamente no checkout (10 chars uppercase)

## Funcionalidades

### Site — Público
1. **Catálogo de eventos** — listagem e detalhe por slug (apenas published/live)
2. **Registro e login de cliente** — retorna token Sanctum do contexto site (com aceite LGPD no cadastro)

### Site — Usuário autenticado
3. **Carrinho e-commerce** — ingressos de um ou vários eventos salvos na conta (`/carrinho`), titular por item; fechamento em `/checkout` gera 1 pedido com pagamento único via Pix
4. **Meus ingressos** — tickets de compras pagas
5. **Minhas compras** — histórico de purchases (pedidos multi-evento exibem todos os eventos)

### Admin (app separado, raiz do subdomínio)
6. **CRUD de eventos** — criar com ticket_types, editar, excluir (bloqueado se houver compras)
7. **Painel gerencial do evento** — `/events/:id` com métricas, compras e tipos de ingresso
8. **Hubs de produto** — `EV - Eventos` (`/ev-eventos`) com menu operacional; `EV - Pocket` (`/ev-pocket`, exige `pocket.access`)
9. **Listar usuários** — todos os cadastros
10. **Financeiro** — plataforma (`/finance`) e por evento (`/events/:id/finance`): resumo, extrato, detalhe, reembolso total, export CSV
11. **Check-in** — lookup e confirmação por código do ingresso
12. **Roles e permissões** — CRUD de roles (inclui grupo `pocket`: `pocket.access`, `pocket.manage`)

### Site — Frontend
13. **Tour 3D** — rota `/tour/:slug` embeda Matterport URL do evento

### Analytics (site + admin)
### Observabilidade
14. **Site — Microsoft Clarity** — mapa de calor sobre a tela real, gravação de sessões e cliques mortos/de raiva (só rontend-site, via CLARITY_SITE_PROJECT_ID).
15. **Backend — ClickStack (ClickHouse/HyperDX)** — traces, erros, logs e rotas mais acessadas via OpenTelemetry. Laravel instrumentado (extensão PHP + auto-instrumentação + canal de log `otel`); UI em http://localhost:8080 (serviço clickstack, acesso só local/túnel SSH).

## Testes

- Framework: PHPUnit 11
- Banco: SQLite `:memory:` (isolado do dev/Docker)
- Local: `backend/tests/Feature/Api/`
- Comando: `cd backend && vendor/bin/phpunit`

Ver detalhes em [API.md](./API.md) e regra `.cursor/rules/api-tests.mdc`.

## Docker

```bash
docker compose up -d --build
```

App em **http://localhost:8000**. SQLite persiste no volume `sqlite-data` (`/data/database.sqlite`). O serviço `clickstack` (UI em `127.0.0.1:8080`, OTLP em `4317/4318`) é a observabilidade do backend, com volumes próprios (`clickstack-*`).

## Contas de desenvolvimento (seeder)

| E-mail | Senha | Role |
|--------|-------|------|
| admin@eventverse.com | password | admin |
| user@example.com | password | user |

Rodar: `php artisan db:seed --class=EventVerseSeeder` ou (recomendado no Docker) `php artisan eventverse:ensure-dev`

## Referências

- **[.cursor/brain/](../.cursor/brain/README.md)** — cérebro IA (agentes)
- [API.md](./API.md) — referência de endpoints
- [PLANO-EVENTVERSE.md](../PLANO-EVENTVERSE.md) — spec original
- [PLANO-TELA-ADMIN.md](./PLANO-TELA-ADMIN.md) — plano da UI admin
