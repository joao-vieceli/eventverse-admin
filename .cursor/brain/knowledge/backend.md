# Backend ÃÂ¢ÃÂÃÂ Mapa detalhado

**Entry point rotas:** `backend/routes/api.php` (prefixo `/api` automÃÂÃÂ¡tico)

---

## Controllers

| Arquivo | Responsabilidade |
|---------|------------------|
| `Api/AuthController.php` | Legado: register (403), login (sÃÂ³ admin), logout Ã¢ÂÂ aliases mantidos na migraÃÂ§ÃÂ£o |
| `Api/Site/AuthController.php` | Registro aberto + login de cliente (token `site-auth`, 30d); admin recebe 403 |
| `Api/Admin/AuthController.php` | Login sÃÂ³ admin (token `admin-auth`, 12h); sem registro |
| `Api/Site/GoogleAuthController.php` | Login com Google (Socialite stateless): redirect + callback; cria/vincula por google_id/e-mail verificado, emite site-auth, devolve token no fragmento p/ /auth/google/callback do Site; admin/e-mail não verificado rejeitados |
| `Api/Site/ProfileController.php` | Minha conta: `PUT /site/user` edita name/cpf/cep do próprio usuário (e-mail/role imutáveis) |
| `Api/Concerns/AuthenticatesUsers.php` | Trait compartilhada de credenciais/emissÃÂ£o de token por contexto |
| `Api/EventController.php` | listagem/detalhe pÃÂÃÂºblico de eventos |
| `Api/CheckoutController.php` | compra pending + confirm-payment |
| `Api/TicketController.php` | ingressos do usuÃÂÃÂ¡rio |
| `Api/PurchaseController.php` | compras do usuÃÂÃÂ¡rio |
| `Api/Admin/EventController.php` | CRUD admin de eventos |
| `Api/Admin/UserController.php` | listagem de usuÃÂÃÂ¡rios |
| `Api/Admin/PurchaseController.php` | listagem, detalhe e reembolso de compras |
| `Api/Admin/FinanceController.php` | resumo, movimentaÃÂÃÂ§ÃÂÃÂµes e export CSV (plataforma/evento) |

**Sem camada Service/Request** ÃÂ¢ÃÂÃÂ validaÃÂÃÂ§ÃÂÃÂ£o inline nos controllers.

---

## Rotas completas

```
GET    /api/user                          auth:sanctum
POST   /api/register                      throttle:6,1
POST   /api/login                         throttle:10,1
POST   /api/logout                        auth:sanctum
GET    /api/events
GET    /api/events/{slug}
POST   /api/checkout                      auth:sanctum
POST   /api/checkout/{id}/confirm-payment auth:sanctum
GET    /api/user/tickets                  auth:sanctum
GET    /api/user/purchases                auth:sanctum
GET    /api/admin/dashboard               auth:sanctum + admin
GET    /api/admin/events                  auth:sanctum + admin
POST   /api/admin/events                  auth:sanctum + admin
GET    /api/admin/events/{id}             auth:sanctum + admin
PUT    /api/admin/events/{id}             auth:sanctum + admin
GET    /api/admin/events/{id}/manage      auth:sanctum + admin
DELETE /api/admin/events/{id}             auth:sanctum + admin
GET    /api/admin/users                   auth:sanctum + admin
GET    /api/admin/purchases               auth:sanctum + admin
GET    /api/admin/purchases/{id}          auth:sanctum + admin
POST   /api/admin/purchases/{id}/refund   auth:sanctum + admin
GET    /api/admin/finance/summary         auth:sanctum + admin  (?event_id, from, to)
GET    /api/admin/finance/movements       auth:sanctum + admin  (?event_id, from, to, status, payment_method)
GET    /api/admin/finance/export          auth:sanctum + admin  (CSV)
GET    /api/admin/tickets/lookup          auth:sanctum + admin
POST   /api/admin/tickets/check-in        auth:sanctum + admin
```

---

## Regras de negÃÂÃÂ³cio importantes

### EventController (pÃÂÃÂºblico)
- Lista apenas `status IN (published, live)` via scope `published()`
- Detalhe por **slug** (`{event:slug}`)
- Draft/ended ÃÂ¢ÃÂÃÂ 404 no show

### CheckoutController
- Evento deve estar no scope `published()`
- TicketType deve pertencer ao evento
- Verifica `ticketType.available >= quantity`
- Cria purchase com `status: pending` e tickets reservados
- `confirmPayment`: sÃÂÃÂ³ o dono; `pending` ÃÂ¢ÃÂÃÂ `paid` + `paid_at` (simula gateway)
- Gera N tickets com `code` random 10 chars uppercase

### Site\CartController (carrinho e-commerce)
- Carrinho persistido: `carts` (1 por `user_id`) + `cart_items` (titular por item, `unique(cart_id, ticket_type_id)`)
- Rotas `/api/site/cart*` (`auth:sanctum` + `token-context:site`); item de outro usuário → 404
- Adicionar faz merge no mesmo tipo (teto 10, estoque, evento published/live senão 422); carrinho **não reserva estoque**
- `checkout`: transação + `lockForUpdate`, revalida tudo, cria **1 Purchase multi-evento** (`event_id=null`, `payment_method=pix` forçado no servidor, `pending`), tickets com o titular de cada item, limpa o carrinho; pagamento conclui no `confirmPayment` existente (que agora retorna `events[]`)
- Pedido multi-evento: `Purchase::distinctEvents()` deriva eventos de `tickets.ticketType.event`; `PurchaseController`, `TicketController`, Admin Purchase/Finance/Event usam essa derivação (filtro por evento via `whereHas('tickets.ticketType')`; receita do evento soma só seus ingressos)

### Admin\EventController
- Create: auto-gera `slug` = slug(name) + sufixo uniqid
- Create: `is_live = (status === 'live')`
- Update: sincroniza `ticket_types` (update/create/delete; 422 se tipo com vendas)
- Manage: mÃÂÃÂ©tricas + ticket_types + purchases do evento
- Delete: bloqueado se existir purchase (422)

### Admin\TicketCheckInController
- Lookup e check-in por `code` (case-insensitive)
- Check-in exige purchase `paid` e `used_at` nulo

### AuthController
- Login: **somente role `admin`**; demais usuÃÂÃÂ¡rios recebem `403`
- Login: invalida tokens anteriores com name `auth`
- Register: temporariamente desabilitado (`403`)
- Contextos (ADR-001): `Site\AuthController` (registro aberto, token `site-auth` 30d, admin → 403) e `Admin\AuthController` (só admin, token `admin-auth` 12h, sem registro)

---

## Rotas por contexto (ADR-001)

- `backend/routes/api.php` â aliases legados + carrega `routes/api/site.php` e `routes/api/admin.php`
- `routes/api/site.php` â `/api/site/auth/*`, `/api/site/events`, `/api/site/checkout`, `/api/site/user/*` (middleware `token-context:site`)
- `routes/api/admin.php` â `/api/admin/auth/login` e grupo `/api/admin/*` (`auth:sanctum + admin + token-context:admin`)
- CORS por contexto: `backend/config/cors.php` (origens Site/Admin via `SITE_URL`/`ADMIN_URL`/`CORS_ALLOWED_ORIGINS`)
- Teste do contrato: `tests/Feature/Api/ContextAuthTest.php` (9 testes)

## Observabilidade (ClickStack)

- Sem endpoints de analytics de cliques (removidos; cliques do Site são do Microsoft Clarity).
- Backend instrumentado com OpenTelemetry → **ClickStack** (serviço clickstack no compose, UI :8080, OTLP :4317/:4318): extensão PHP `opentelemetry` no Dockerfile + `open-telemetry/sdk`, `exporter-otlp`, `opentelemetry-auto-laravel` (traces HTTP/SQL/Eloquent/cache/queue) e `opentelemetry-logger-monolog` (canal `otel` via `app/Logging/OtelLoggerFactory.php`, no `LOG_STACK`). Requer `tbachert/spi` no `allow-plugins` do composer. Testes rodam com OTEL desligado (`phpunit.xml`, `force`). Detalhes em `knowledge/infra.md`.

## Middleware

| Alias | Classe | Arquivo |
|-------|--------|---------|
| `admin` | `EnsureUserIsAdmin` | `app/Http/Middleware/EnsureUserIsAdmin.php` |
| `token-context` | `EnsureTokenContext` | `app/Http/Middleware/EnsureTokenContext.php` (site-auth x admin-auth; legado `auth` sÃ³ admin) |

Registrado em `bootstrap/app.php`.

---

## Testes

- Config: `phpunit.xml` ÃÂ¢ÃÂÃÂ SQLite `:memory:`
- Base: `tests/TestCase.php` (RefreshDatabase)
- Factories: `User`, `Event`, `TicketType`, `Purchase`, `Ticket`
- Comando: `cd backend && php vendor/bin/phpunit`
