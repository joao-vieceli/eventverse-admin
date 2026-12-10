# Modelo de Dados — EventVerse

---

## Diagrama ER

```mermaid
erDiagram
    User ||--o{ Purchase : has
    Event ||--o{ TicketType : has
    Event ||--o{ Purchase : has
    Purchase ||--o{ Ticket : has
    TicketType ||--o{ Ticket : has

    User {
        bigint id PK
        string name
        string email UK
        string password
        string cpf
        string cep
        string role
    }
    Event {
        bigint id PK
        string name
        string slug UK
        string category
        datetime starts_at
        datetime ends_at
        int capacity
        string status
        boolean is_live
        string matterport_url
    }
    TicketType {
        bigint id PK
        bigint event_id FK
        decimal price
        int quantity_available
    }
    Purchase {
        bigint id PK
        bigint user_id FK
        bigint event_id FK
        decimal total_amount
        string payment_method
        string status
        timestamp paid_at
    }
    Ticket {
        bigint id PK
        bigint purchase_id FK
        bigint ticket_type_id FK
        string code UK
        string holder_name
        string holder_email
        timestamp used_at
    }
```

---

## Models (`backend/app/Models/`)

### User
- **Fillable:** name, email, password, google_id, avatar_url, cpf, cep, role_id
- **Google:** `google_id` nullable unique + `avatar_url` nullable; `password` nullable (contas só-Google); migration `2026_10_21_000001_add_google_auth_to_users_table`
- **Rel:** `hasMany Purchase`
- **Método:** `isAdmin()` → role === 'admin'
- **Traits:** HasApiTokens, HasFactory

### Event
- **Fillable:** name, slug, description, category, starts_at, ends_at, capacity, image_url, matterport_url, is_live, status
- **Rel:** `hasMany TicketType`, `hasMany Purchase`
- **Scopes:** `published()` (status published|live), `upcoming()` (starts_at > now)
- **Route binding público:** por slug

### TicketType
- **Fillable:** event_id, name, description, price, quantity_available
- **Rel:** `belongsTo Event`, `hasMany Ticket`
- **Accessors:** `sold_count` (tickets com cancelled_at null), `available` (qty - sold)

### Purchase
- **Fillable:** user_id, event_id, total_amount, payment_method, status, paid_at, refunded_at, refund_reason
- **`event_id` nullable** (migration `2026_10_22_000002`): pedidos do carrinho são multi-evento (`null`); legados têm evento único
- **Rel:** `belongsTo User`, `belongsTo Event`, `hasMany Ticket`
- **`distinctEvents()`:** eventos distintos via `tickets.ticketType.event` (fallback p/ o evento legado)

### Cart / CartItem (carrinho persistido)
- **Cart:** fillable `user_id` (unique — 1 por conta); `belongsTo User`, `hasMany CartItem`; `User::cartOrCreate()`
- **CartItem:** fillable `cart_id, ticket_type_id, quantity (1–10), holder_name, holder_email, holder_cpf (nullable)`; `unique(cart_id, ticket_type_id)`; `belongsTo Cart/TicketType`
- Sem snapshot de preço: total sempre recalculado de `TicketType.price`; sem reserva de estoque

### Ticket
- **Fillable:** purchase_id, ticket_type_id, holder_name, holder_email, holder_cpf, code, used_at, cancelled_at
- **Rel:** `belongsTo Purchase`, `belongsTo TicketType`, `hasOneThrough Event`

---

## Enums / valores fixos

| Campo | Valores |
|-------|---------|
| `users.role` | `user`, `admin` |
| `events.category` | `show`, `corporativo`, `conferencia` |
| `events.status` | `draft`, `published`, `live`, `ended` |
| `purchases.status` | `pending`, `paid`, `refunded` |
| `purchases.payment_method` | `pix`, `card` |

---

## Migrations (ordem)

| Arquivo | Tabela |
|---------|--------|
| `0001_01_01_000000_create_users_table.php` | users, sessions, password_reset_tokens |
| `2025_02_21_000001_add_profile_to_users_table.php` | +cpf, cep, role |
| `2025_02_21_000002_create_events_table.php` | events |
| `2026_03_19_000001_add_matterport_url_to_events_table.php` | +matterport_url |
| `2025_02_21_000003_create_ticket_types_table.php` | ticket_types |
| `2025_02_21_000004_create_purchases_table.php` | purchases |
| `2025_02_21_000005_create_tickets_table.php` | tickets |
| `2026_02_21_194618_create_personal_access_tokens_table.php` | Sanctum tokens |
| `2026_09_05_120000_add_refund_fields_to_purchases_and_tickets.php` | purchases.refunded_*, tickets.cancelled_at |
| `2026_10_22_000001_create_carts_and_cart_items_tables.php` | carts, cart_items |
| `2026_10_22_000002_make_purchases_event_id_nullable.php` | purchases.event_id nullable (pedido multi-evento) |

---

## Factories (testes)

| Factory | States |
|---------|--------|
| `UserFactory` | `admin()`, `unverified()` |
| `EventFactory` | `published()`, `live()`, `draft()` |
| `TicketTypeFactory` | — |
| `PurchaseFactory` | `pending()`, `refunded()` |
| `CartFactory` / `CartItemFactory` | — |
| `TicketFactory` | — |

---

## Seeder (`EventVerseSeeder`)

| Entidade | Dados |
|----------|-------|
| Users | admin@eventverse.com / user@example.com (password) |
| Events | Electra Festival (slug fixo), Innovation Summit, Dev & Design Con |
| TicketTypes | Criados por evento se não existirem |

Rodar: `php artisan db:seed --class=EventVerseSeeder`
