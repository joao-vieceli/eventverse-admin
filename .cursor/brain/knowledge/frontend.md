# Frontend — Mapa detalhado

**Stack:** Vue 3 + Vue Router 5 + Pinia 3 + Vite 7 + TypeScript

---

## Estrutura

```
frontend-site/           # e-commerce — eventverse.com (dev :8000) — projeto independente
└── {package.json, vite.config.ts, tsconfig.json, index.html, public/, src/}
    src/{api/(client.ts,http.ts), types.ts, stores/auth.ts, router/, views/,
         components/(SiteLayout,SiteNav,BottomNav,BrandLogo,Icon), composables/, config/, assets/}

frontend-admin/          # backoffice — admin.eventverse.com (dev :8001) — projeto independente
└── {package.json, vite.config.ts, tsconfig.json, index.html, public/, src/}
    src/{api/(client.ts,http.ts), types.ts, stores/auth.ts, router/, views/(admin/,AdminEventFormView,AuthView),
         components/(admin/,BrandLogo,Icon), assets/}

# Sem pasta frontend/ e sem pacote compartilhado: http.ts, types.ts, BrandLogo e Icon
# existem como cópias independentes dentro de cada projeto.
```

---

## Routers (um por app — ADR-001)

**Site** (`frontend-site/src/router/index.ts`): rotas públicas são children de `SiteLayout.vue`; checkout/tickets/tour usam meta `requiresAuth`. O Site **não registra nenhuma rota admin**.
**Admin** (`frontend-admin/src/router/index.ts`): rotas na **raiz do subdomínio** (sem prefixo `/admin`) sob `AdminLayout`, meta `requiresAdmin`; `/login` próprio, sem registro.
Tabela legada abaixo usa os paths antigos com prefixo `/admin` — no app Admin, remova o prefixo (ex.: `/admin/finance` → `/finance`).

| Path | Name | Component | Meta |
|------|------|-----------|------|
| `/` | home | HomeView | title |
| `/login` | login | AuthView | hideTopNav |
| `/register` | register | AuthView | hideTopNav |
| `/checkout/:slug` | checkout-event | CheckoutView | hideBottomNav, compactBack |
| `/carrinho` | cart | CartView | requiresAuth |
| `/checkout` | checkout | CartCheckoutView | hideBottomNav, compactBack |
| `/tickets` | tickets | TicketsView | title |
| `/tour/:slug` | tour | TourParticipationView | hideBottomNav, compactBack |
| `/quem-somos` | about | AboutView | title |
| `/admin` | admin-dashboard | AdminLayout → AdminDashboardView | requiresAdmin |
| `/admin/ev-eventos` | admin-ev-eventos | AdminEvEventosHubView | requiresAdmin |
| `/admin/ev-pocket` | admin-ev-pocket | AdminEvPocketHubView | requiresAdmin |
| `/admin/events` | admin-events | AdminEventsView | requiresAdmin |
| `/admin/events/new` | admin-event-new | AdminEventFormView | requiresAdmin |
| `/admin/events/:id` | admin-event-manage | AdminEventManageView | requiresAdmin |
| `/admin/events/:id/edit` | admin-event-edit | AdminEventFormView | requiresAdmin |
| `/admin/check-in` | admin-check-in | AdminCheckInView | requiresAdmin |
| `/admin/users` | admin-users | AdminUsersView | requiresAdmin |
| `/admin/finance` | admin-finance | AdminFinanceView | requiresAdmin |
| `/admin/events/:id/finance` | admin-event-finance | AdminFinanceView | requiresAdmin |
| `/admin/purchases` | — | redirect → admin-finance | requiresAdmin |

**Guard global:** rotas com `requiresAdmin` → exige login + `user.role === 'admin'`

**Chrome mobile (≤960px):** tab bar inferior (`BottomNav`) — Início, Eventos, Carrinho (badge), Ingressos, Conta. Checkout e Tour usam botão Voltar no topo (sem tab bar). Admin tem tab bar própria (Painel, Eventos, Pocket, Admin).

Nav admin principal: **EV - Eventos** (hub → Painel/Eventos/Check-in/Financeiro), **EV - Pocket** (hub; exige `pocket.access`), **Administração** (Usuários, Roles).

Permissões Pocket (seed): `pocket.access`, `pocket.manage`. Login/`GET /user` devolvem `permissions[]`.

---

## Stores auth (uma por app)

| App | Store | Token (localStorage) | User (localStorage) |
|-----|-------|----------------------|---------------------|
| Site | `frontend-site/src/stores/auth.ts` (`site-auth`) | `eventverse_site_token` | `eventverse_site_user` |
| Admin | `frontend-admin/src/stores/auth.ts` (`admin-auth`) | `eventverse_admin_token` | `eventverse_admin_user` |

Sessões independentes: logout/401 em um app não derruba o outro. `isAdmin` só existe de fato no Admin; no Site é sempre `false`.

| Action | Site | Admin |
|--------|------|-------|
| `login` | POST /site/auth/login | POST /admin/auth/login |
| `register` | POST /site/auth/register | — (não existe) |
| `logout` | POST /site/auth/logout | POST /admin/auth/logout |
| `fetchUser` | GET /site/user | GET /user |

---

## API Clients (um por app, sobre `cópias locais de cada projeto`)

Fábrica compartilhada `createApiClient({ tokenKey, userKey })` em `frontend-site/src/api/http.ts e frontend-admin/src/api/http.ts (cópias independentes)`:
- Base: `VITE_API_URL || '/api'`
- Injeta `Authorization: Bearer` se token existe; 401 limpa a sessão **daquele app**
- Rejeita com `{ status, message, errors }` em !ok

Exports Site (`frontend-site/src/api/client.ts`): `auth`, `events`, `checkout`, `cart`, `tickets`, `purchases` (namespace `/site/*`)
Store Site extra: `frontend-site/src/stores/cart.ts` (`site-cart`) — espelha o carrinho persistido do backend; `SiteLayout` faz fetch ao montar/logar e `reset` ao deslogar; badge em `SiteNav`/`BottomNav`
Exports Admin (`frontend-admin/src/api/client.ts`): `auth`, `admin` (namespace `/admin/*`)

Tipos compartilhados (`src/types.ts`): `User`, `Event`, `TicketType`, `Ticket`, `CheckoutBody`, `PurchaseResponse` (com `events[]`), `Cart`, `CartItem`, `AddCartItemBody`. Tipos só do Admin ficam no client do Admin.

## Analytics e observabilidade

- **Site:** mapa de calor/sessões é do **Microsoft Clarity** — loader em rontend-site/src/analytics/clarity.ts, initClarity('site') no main.ts. Só carrega com VITE_CLARITY_PROJECT_ID (compose: CLARITY_SITE_PROJECT_ID no .env da raiz); sem ID é no-op. Admin **não** carrega Clarity.
- **Backend:** observabilidade (traces/erros/logs) é do **ClickStack** (HyperDX) via OpenTelemetry — ver knowledge/infra.md. Sem tracker próprio de cliques (removido).

---

## Views — comportamento

### HomeView.vue
- Lista eventos via `events.list({ category? })`
- Filtro por categoria
- Hash `#events` / `#tour` faz scroll (menu inferior)
- Links para checkout e tour

### AuthView.vue (existe uma por app)
- **Site:** botão "Continuar com o Google" (`auth.googleRedirectUrl(redirect)`, navegação browser) + divisor "ou" + form e-mail/senha; erros OAuth via `?error=google_*`. Callback em `GoogleCallbackView.vue` (`/auth/google/callback`): lê `#token` do fragmento, `auth.completeGoogleLogin(token)` (salva token + `fetchUser`), redireciona p/ `redirect` interno
- **Site:** login + registro de cliente com aceite LGPD; redirect `?redirect` ou `/`
- **Admin:** só login administrativo (sem registro); redirect `?redirect` ou `/`
- Sem top nav (`hideTopNav`) no Site; tab bar permanece

### ProfileView.vue — Minha conta (`/perfil`, requiresAuth)
- Estilo e-commerce: cabeçalho com avatar (foto Google ou iniciais), badges (cliente/Google/senha) e estatísticas (pedidos, ingressos, total gasto); menu lateral Resumo / Meus dados / Meus pedidos / Segurança (`?tab=`)
- Meus dados edita nome/CPF/CEP via `auth.updateProfile` (PUT /site/user); pedidos via `purchases.my()`
- Acesso: canto superior direito — deslogado mostra **Entrar / Criar conta**; logado mostra avatar+nome com dropdown (Meu perfil, Meus pedidos, Meus ingressos, Sair). Mobile: sheet Conta do BottomNav

### CheckoutView.vue (página do evento, `/checkout/:slug`)
- Carrega evento por slug; guard: redirect login se não autenticado
- Escolhe tipo + quantidade + **titular deste item** → `cartStore.addItem(...)` (salvo na conta) → tela "Adicionado ao carrinho"
- Pagamento exibido como Pix fixo (cobrado só no fechamento); mobile: barra sticky; sem tab bar

### CartView.vue (`/carrinho`)
- Itens agrupados por evento; editar quantidade/titular por item, remover, esvaziar; resumo com total → `/checkout`
- Quantidade: update otimista + debounce (~280ms) em `cart.updateQuantity` — UI responde na hora; cliques rápidos viram 1 PATCH; flush ao sair da página / antes de checkout / addItem

### CartCheckoutView.vue (`/checkout`)
- Revisão somente-leitura → `cart.checkout()` gera o pedido único → tela Pix simulada (copia-e-cola) → `checkout.confirmPayment(id)` → sucesso com códigos; pedido `pending` fica em Meus pedidos se sair antes

### TicketsView.vue
- Lista via `tickets.my()`
- Guard: requer login

### TourParticipationView.vue
- Carrega evento + `purchases.my()`
- Verifica compra paga com slug correspondente
- Embed Matterport iframe se `matterport_url` existe
- Sem tab bar; Voltar no topo

### AdminLayout.vue
- Desktop: sidebar (dashboard, eventos, usuários, vendas)
- Mobile: tab bar inferior + atalho home no topbar
- Exibe user logado + logout

### AdminDashboardView.vue
- Cards com totais: eventos, usuários, compras

### AdminEventsView.vue
- Lista + filtro categoria + delete

### AdminEventFormView.vue
- Create ou edit conforme rota
- Edit **não altera ticket_types** (limitação backend)

### AdminUsersView.vue / AdminFinanceView.vue
- Financeiro da plataforma (`/admin/finance`) e do evento (`/admin/events/:id/finance`) na mesma view
- Resumo, extrato, detalhe da compra, reembolso total e export CSV
- Listagens simples

---

## Branding

- Logo: `frontend/public/logo.png` (favicon: `frontend/public/favicon.png`)
- Componente único: `src/components/BrandLogo.vue (cópia em cada projeto)` — só o símbolo (sem wordmark)
- Tamanhos: `nav` | `auth` | `footer` | `admin`
- Ícones: `src/components/Icon.vue (cópia em cada projeto)` (SVG stroke, sem emoji)
- Título da aba: `EventVerse` (Site) / `EventVerse Admin` (Admin)

## Proxy dev

`vite.config.ts`: `/api` → `VITE_API_PROXY` ou `http://localhost:8000`

Docker: nginx roteia `/api/` → backend:8000
