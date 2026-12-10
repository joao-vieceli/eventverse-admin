# Índice de Arquivos — EventVerse

Referência rápida: **o que cada arquivo faz**.

---

## Raiz

| Arquivo | Função |
|---------|--------|
| `README.md` | Setup, testes, contas dev |
| `docker-compose.yml` | Orquestração Docker |
| `PLANO-EVENTVERSE.md` | Spec original (referência) |
| `AGENTS.md` | Instruções para agentes IA |
| `eventverse-prototype.html` | Protótipo UI estático |

---

## Cérebro IA (`.cursor/brain/`)

| Arquivo | Função |
|---------|--------|
| `.cursor/brain/README.md` | **Entrada do cérebro** |
| `.cursor/brain/manifest.yaml` | Índice machine-readable |
| `.cursor/brain/registry/*.yaml` | Dados estruturados |
| `.cursor/brain/knowledge/*.md` | Contexto profundo |
| `.cursor/brain/connections/matrix.md` | Matriz E2E |
| `.cursor/rules/` | Regras do agente |

## Documentação humana (`docs/`)

| Arquivo | Função |
|---------|--------|
| `SISTEMA.md` | Visão geral |
| `API.md` | Referência de endpoints |
| `PLANO-TELA-ADMIN.md` | Plano UI admin |

---

## Backend (`backend/`)

### Rotas e bootstrap
| Arquivo | Função |
|---------|--------|
| `routes/api.php` | Rotas legadas + carrega os contextos |
| `routes/api/site.php` | Rotas do contexto Site (`/api/site/*`) |
| `routes/api/admin.php` | Rotas do contexto Admin (`/api/admin/*`) |
| `bootstrap/app.php` | Middleware aliases `admin`, `permission`, `token-context` |
| `config/cors.php` | CORS restrito às origens Site/Admin |
| `phpunit.xml` | Config testes (SQLite memory) |

### Controllers
| Arquivo | Função |
|---------|--------|
| `app/Http/Controllers/Api/AuthController.php` | Auth legado (aliases) |
| `app/Http/Controllers/Api/Site/AuthController.php` | Auth do e-commerce (registro + login cliente) |
| `app/Http/Controllers/Api/Admin/AuthController.php` | Auth do backoffice (só admin) |
| `app/Http/Controllers/Api/Concerns/AuthenticatesUsers.php` | Credenciais/token por contexto |
| `app/Http/Controllers/Api/EventController.php` | Eventos públicos |
| `app/Http/Controllers/Api/CheckoutController.php` | Checkout |
| `app/Http/Controllers/Api/Site/CartController.php` | Carrinho persistido + checkout Pix multi-evento |
| `app/Models/Cart.php` · `app/Models/CartItem.php` | Carrinho por conta / item com titular |
| `app/Http/Controllers/Api/TicketController.php` | Meus ingressos |
| `app/Http/Controllers/Api/PurchaseController.php` | Minhas compras |
| `app/Http/Controllers/Api/Admin/EventController.php` | CRUD admin eventos |
| `app/Http/Controllers/Api/Admin/UserController.php` | Listar usuários |
| `app/Http/Controllers/Api/Admin/PurchaseController.php` | Listar, detalhar e reembolsar compras |
| `app/Http/Controllers/Api/Admin/FinanceController.php` | Resumo, movimentos e CSV |

### Models
| Arquivo | Função |
|---------|--------|
| `app/Models/User.php` | Usuário + Sanctum |
| `app/Models/Event.php` | Evento |
| `app/Models/TicketType.php` | Tipo de ingresso |
| `app/Models/Purchase.php` | Compra |
| `app/Models/Ticket.php` | Ingresso individual |

### Middleware
| Arquivo | Função |
|---------|--------|
| `app/Http/Middleware/EnsureUserIsAdmin.php` | Guard admin (403) |
| `app/Http/Middleware/EnsureTokenContext.php` | Token site x admin (403 entre contextos) |

### Database
| Arquivo | Função |
|---------|--------|
| `database/migrations/*.php` | Schema |
| `database/seeders/EventVerseSeeder.php` | Dados de dev |
| `database/factories/*.php` | Dados para testes |

### Testes
| Arquivo | Função |
|---------|--------|
| `tests/TestCase.php` | Base + RefreshDatabase |
| `tests/Feature/Api/*.php` | Testes de endpoints |
| `tests/Feature/Api/Admin/*.php` | Testes admin |

---

## Frontend (dois apps — ADR-001)

### Sem compartilhamento entre os projetos
Cada projeto (`frontend-site/` e `frontend-admin/`) tem **cópias independentes** de:
| Arquivo (em cada `src/`) | Função |
|---------|--------|
| `api/http.ts` | Fábrica `createApiClient` (fetch/401) |
| `types.ts` | Tipos de domínio (User, Event, Ticket…) |
| `components/BrandLogo.vue` | Logo oficial (símbolo) |
| `components/Icon.vue` | Ícones SVG do sistema |
| `assets/eventverse.css` · `assets/style.css` | Estilos base |

### Site (`frontend-site/src/`)
| Arquivo | Função |
|---------|--------|
| `main.ts` / `App.vue` | Bootstrap Vue do e-commerce |
| `router/index.ts` | Rotas públicas + `requiresAuth` |
| `api/client.ts` | Client do contexto `/site/*` |
| `stores/auth.ts` | Sessão do cliente (`eventverse_site_token`) |
| `components/SiteLayout.vue` | Shell público: nav + tab bar |
| `components/SiteNav.vue` / `BottomNav.vue` | Nav desktop / tab bar mobile |
| `composables/` | `useUserInitials`, `useSiteSections` |
| `views/HomeView.vue` | Catálogo |
| `views/AuthView.vue` | Login/registro de cliente |
| `views/CheckoutView.vue` · `TicketsView.vue` · `TourParticipationView.vue` · `AboutView.vue` | Loja, ingressos, tour 3D, institucional |
| `views/CartView.vue` · `views/CartCheckoutView.vue` · `stores/cart.ts` | Carrinho persistido, checkout Pix, store do carrinho |

### Admin (`frontend-admin/src/`)
| Arquivo | Função |
|---------|--------|
| `main.ts` / `App.vue` | Bootstrap Vue do backoffice |
| `router/index.ts` | Rotas na raiz do subdomínio + guard admin |
| `api/client.ts` | Client do contexto `/admin/*` + tipos admin |
| `stores/auth.ts` | Sessão admin (`eventverse_admin_token`) |
| `views/AuthView.vue` | Login admin (sem registro) |
| `views/AdminEventFormView.vue` | Form evento admin |
| `views/admin/AdminLayout.vue` | Layout admin |
| `views/admin/AdminDashboardView.vue` | Dashboard |
| `views/admin/AdminEventsView.vue` | Lista eventos |
| `views/admin/AdminUsersView.vue` | Lista usuários |
| `views/admin/AdminFinanceView.vue` | Financeiro plataforma/evento |
| `views/admin/AdminPurchasesView.vue` | Legado (rota redireciona para finance) |

---

## Infra

| Arquivo | Função |
|---------|--------|
| `nginx/default.conf` | Proxy por host (Site/Admin/API) |
| `backend/Dockerfile` | Imagem backend |
| `frontend-site/vite.config.ts` | Vite do Site + proxy API |
| `frontend-admin/vite.config.ts` | Vite do Admin + proxy API |
| `frontend-site/public/` · `frontend-admin/public/` | Assets públicos por app |

---

## Marketing (`marketing/promo-video/`)

Projeto Remotion isolado (não faz parte do build do produto).

| Arquivo | Função |
|---------|--------|
| `ROTEIRO.md` · `TASKS.md` | Roteiro/storyboard e checklist |
| `src/timeline.ts` | Fonte única de tempo: SHOTS (em batidas), CUES, CAPTIONS, SFX |
| `src/theme.ts` | Tokens EventVerse, `beatF`, easings |
| `src/scenes/S*.tsx` | Cenas (S6 Programação e S7 Tour são conceitos só do vídeo) |
| `scripts/capture.mjs` · `fixtures.mjs` | Captura Puppeteer 2x com API mockada (dados fictícios) |
| `scripts/render-service.sh` · `render-job.sh` | Render via systemd --user (MemoryMax) em trechos de frames |
| `public/audio/sfx/FREESOUND-CREDITS.md` | Créditos/licenças dos efeitos |

---

## Regras Cursor (`.cursor/rules/`)

| Arquivo | Função |
|---------|--------|
| `core/consult-brain.mdc` | Consultar cérebro |
| `core/sync-brain.mdc` | Sincronizar após mudanças |
| `core/senior-architecture.mdc` | Escopo global, arquitetura otimizada |
| `core/test-first.mdc` | Teste antes da implementação (TDD) |
| `documentation/human-docs.mdc` | Docs humanas |
| `backend/api-tests.mdc` | Testes isolados |
| `backend/laravel.mdc` | Convenções Laravel |
| `frontend/vue-spa.mdc` | Convenções Vue |
