# Mapa de Conexões — EventVerse

Matriz end-to-end: **funcionalidade → frontend → API client → backend → models**.

> **ADR-001 (2026-10-20):** dois apps — Site (`frontend-site`, `eventverse.com`) e Admin (`frontend-admin`, `admin.eventverse.com`) — sobre `cópias locais de cada projeto` e uma API Laravel com contextos `/api/site/*` e `/api/admin/*` (aliases legados sem contexto mantidos). Na tabela, views do Site vivem em `frontend-site/src/views/`, do Admin em `frontend-admin/src/views/`; clients em `frontend-site/src/api/client.ts` e `frontend-admin/src/api/client.ts`.

---

## Matriz principal

| Funcionalidade | Rota UI | View | Store | client.ts | Endpoint | Controller | Models |
|----------------|---------|------|-------|-----------|----------|------------|--------|
| Home / catálogo | `/` | `HomeView.vue` + `SiteLayout` | auth | `events.list()` | `GET /api/events` | `EventController@index` | Event, TicketType |
| Login | `/login` | `AuthView.vue` | `auth.login()` | `auth.login()` | `POST /api/login` | `AuthController@login` | User |
| Registro | `/register` | `AuthView.vue` | `auth.register()` | `auth.register()` | `POST /api/register` | `AuthController@register` | User |
| Login Google | `/login` + `/auth/google/callback` | `AuthView.vue` + `GoogleCallbackView.vue` | `auth.completeGoogleLogin()` | `auth.googleRedirectUrl()` | `GET /api/site/auth/google/redirect` + `callback` | `Site\GoogleAuthController` | User, Role |
| Minha conta | `/perfil` | `ProfileView.vue` + `SiteNav.vue` (canto sup. direito) | `auth.updateProfile()` | `auth.updateProfile()` + `purchases.my()` + `tickets.my()` | `PUT /api/site/user` | `Site\ProfileController` | User, Purchase, Ticket |
| Logout | (várias) | SiteNav, BottomNav, AdminLayout | `auth.logout()` | `auth.logout()` | `POST /api/logout` | `AuthController@logout` | User (token) |
| Perfil | — | — | `fetchUser()` * | `auth.me()` | `GET /api/user` | closure | User |
| Detalhe evento | `/checkout/:slug` | `CheckoutView.vue` | auth (guard) | `events.get(slug)` | `GET /api/events/{slug}` | `EventController@show` | Event, TicketType |
| Detalhe evento / adicionar | `/checkout/:slug` | `CheckoutView.vue` | auth (guard) | `cart.addItem()` (store cart) | `POST /api/site/cart/items` | `Site\CartController@addItem` | Cart, CartItem, TicketType, Event |
| Carrinho | `/carrinho` | `CartView.vue` | auth (guard) | `cart.get/updateItem/removeItem/clear()` | `GET/PATCH/DELETE /api/site/cart*` | `Site\CartController` | Cart, CartItem, TicketType, Event |
| Checkout Pix | `/checkout` | `CartCheckoutView.vue` | auth (guard) | `cart.checkout()` + `checkout.confirmPayment()` | `POST /api/site/cart/checkout` + `confirm-payment` | `Site\CartController@checkout` + `CheckoutController` | Purchase (multi-evento), Ticket |
| Checkout legado | — (sem UI) | — | auth | `checkout.create()` | `POST /api/checkout` | `CheckoutController` | Event, TicketType, Purchase, Ticket |
| Meus ingressos | `/tickets` | `TicketsView.vue` | auth (guard) | `tickets.my()` | `GET /api/user/tickets` | `TicketController@myTickets` | User, Purchase, Ticket, TicketType, Event |
| Tour 3D | `/tour/:slug` | `TourParticipationView.vue` | auth (guard) | `events.get()` + `purchases.my()` | `GET /api/events/{slug}` + `GET /api/user/purchases` | EventController + PurchaseController | Event, Purchase |
| Admin dashboard | `/admin` | `AdminDashboardView.vue` | auth | `admin.dashboard.get()` | `GET /api/admin/dashboard` | Admin\DashboardController | Event, User, Purchase, Ticket |
| Admin eventos | `/admin/events` | `AdminEventsView.vue` | — | `admin.events.list/delete()` | `GET/DELETE /api/admin/events` | Admin\EventController | Event |
| Admin criar evento | `/admin/events/new` | `AdminEventFormView.vue` | — | `admin.events.create()` | `POST /api/admin/events` | Admin\EventController@store | Event, TicketType |
| Admin editar evento | `/admin/events/:id/edit` | `AdminEventFormView.vue` | — | `admin.events.get/update()` | `GET/PUT /api/admin/events/{id}` | Admin\EventController | Event, TicketType |
| Admin gerenciar evento | `/admin/events/:id` | `AdminEventManageView.vue` | — | `admin.events.manage()` | `GET /api/admin/events/{id}/manage` | Admin\EventController@manage | Event, TicketType, Purchase, Ticket |
| Admin financeiro | `/admin/finance` · `/admin/events/:id/finance` | `AdminFinanceView.vue` | — | `admin.finance.*` + `purchases.get/refund` | `GET /api/admin/finance/*` + purchases show/refund | Admin\FinanceController + PurchaseController | Purchase, User, Event, Ticket |
| Admin check-in | `/admin/check-in` | `AdminCheckInView.vue` | — | `admin.tickets.lookup/checkIn()` | `GET/POST /api/admin/tickets/*` | Admin\TicketCheckInController | Ticket, Purchase, Event |
| Admin usuários | `/admin/users` | `AdminUsersView.vue` | — | `admin.users.list()` | `GET /api/admin/users` | Admin\UserController | User |
| Observabilidade | Site (externo) + backend | — | — | Clarity (site) / OTLP (backend) | — (sem endpoint próprio) | — | Microsoft Clarity (site) + ClickStack/HyperDX via OpenTelemetry (backend) |

`*` `fetchUser()` existe no store mas **não é chamado** por nenhuma view atualmente.

---

## Conexões por camada

### Frontend → Backend (client.ts)

| Export client.ts | HTTP | Path backend |
|------------------|------|--------------|
| `auth.register` | POST | `/register` |
| `auth.login` | POST | `/login` |
| `auth.logout` | POST | `/logout` |
| `auth.me` | GET | `/user` |
| `events.list` | GET | `/events` |
| `events.get` | GET | `/events/{slug}` |
| `checkout.create` | POST | `/checkout` |
| `tickets.my` | GET | `/user/tickets` |
| `purchases.my` | GET | `/user/purchases` |
| `admin.events.list` | GET | `/admin/events` |
| `admin.events.get` | GET | `/admin/events/{id}` |
| `admin.events.create` | POST | `/admin/events` |
| `admin.events.update` | PUT | `/admin/events/{id}` |
| `admin.events.delete` | DELETE | `/admin/events/{id}` |
| `admin.users.list` | GET | `/admin/users` |
| `admin.purchases.list` | GET | `/admin/purchases` |
| `admin.purchases.get` | GET | `/admin/purchases/{id}` |
| `admin.purchases.refund` | POST | `/admin/purchases/{id}/refund` |
| `admin.finance.summary` | GET | `/admin/finance/summary` |
| `admin.finance.movements` | GET | `/admin/finance/movements` |
| `admin.finance.export` | GET | `/admin/finance/export` |

**Base URL:** `VITE_API_URL` ou `/api` (proxy Vite/nginx)

**Auth:** header `Authorization: Bearer {token}` — Site usa `localStorage.eventverse_site_token` + endpoints `/site/auth/*`; Admin usa `localStorage.eventverse_admin_token` + `/admin/auth/*`. Tokens escopados por contexto (`site-auth` x `admin-auth`, middleware `token-context`).

### Backend → Models (por controller)

| Controller | Models tocados |
|------------|----------------|
| `AuthController` | User, Sanctum tokens |
| `EventController` | Event (+ TicketType eager) |
| `CheckoutController` | Event, TicketType, Purchase, Ticket |
| `TicketController` | User → Purchase → Ticket → TicketType, Event |
| `PurchaseController` | User → Purchase → Event, Ticket |
| `Admin\EventController` | Event, TicketType |
| `Admin\UserController` | User |
| `Admin\PurchaseController` | Purchase, User, Event, Ticket |

### Middleware chain

| Grupo | Middleware | Efeito |
|-------|------------|--------|
| Público | — | Sem auth |
| Auth | `auth:sanctum` | 401 sem token |
| Admin | `auth:sanctum` + `admin` | 403 se role ≠ admin |
| Register | `throttle:6,1` | 429 após 6/min |
| Login | `throttle:10,1` | 429 após 10/min |

**Frontend espelha admin:** `router.beforeEach` checa `requiresAdmin` → login ou redirect `/`

---

## Guards client-side

| View | Guard | Redirect |
|------|-------|----------|
| `CheckoutView.vue` | `isLoggedIn` | `/login?redirect=/checkout/{slug}` |
| `TicketsView.vue` | `isLoggedIn` | `/login` |
| `TourParticipationView.vue` | `isLoggedIn` + compra paga do evento | `/login` ou mensagem de acesso negado |
| Rotas `/admin/*` | `isLoggedIn` + `isAdmin` | `/login` ou `/` |

---

## Arquivos órfãos (não conectados)

| Arquivo | Status |
|---------|--------|
| `views/LoginView.vue` | Existe, **não registrado** no router |
| `views/RegisterView.vue` | Existe, **não registrado** no router |
| `stores/auth.ts → fetchUser()` | Exportado, **nunca chamado** |

---

## Cobertura de testes

Cada endpoint tem teste em `backend/tests/Feature/Api/`:

| Endpoint | Teste |
|----------|-------|
| Auth (4 rotas) | `AuthTest.php` |
| Events (2 rotas) | `EventTest.php` |
| Checkout | `CheckoutTest.php` |
| Tickets | `TicketTest.php` |
| Purchases | `PurchaseTest.php` |
| Admin events | `Admin/EventTest.php` |
| Admin users | `Admin/UserTest.php` |
| Admin purchases | `Admin/PurchaseTest.php` |
