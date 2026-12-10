# Plano EventVerse — Laravel + Vue.js + SQLite

## Stack

| Camada      | Tecnologia |
|------------|------------|
| Backend    | **Laravel 12** (PHP 8.2+) — API REST, autenticação, regras de negócio |
| Banco      | **SQLite** (desenvolvimento) — migrável para MySQL/PostgreSQL em produção |
| Auth API   | **Laravel Sanctum** — tokens para SPA e usuários |
| Frontend   | **Vue 3** (Composition API, TypeScript opcional) + **Vite** — SPA consumindo a API Laravel |
| Estilo     | Migração do template `eventverse-prototype.html` para componentes Vue |

---

## 1. Estrutura do projeto

```
Eventos/
├── backend/                    # Laravel (API)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   ├── Middleware/
│   │   │   └── Requests/
│   │   ├── Models/
│   │   └── Policies/
│   ├── config/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   │   └── api.php
│   ├── .env
│   └── ...
├── frontend/                  # Vue 3 SPA (ou dentro de backend com Inertia)
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── views/
│   │   ├── router/
│   │   ├── stores/
│   │   ├── api/
│   │   └── App.vue
│   ├── index.html
│   └── vite.config.js
├── eventverse-prototype.html   # Referência de UI (será migrada para Vue)
└── PLANO-EVENTVERSE.md
```

**Opção alternativa (tudo no Laravel):** usar **Laravel + Inertia.js + Vue 3** dentro de um único projeto Laravel (rotas web servem páginas Vue via Inertia). Nesse caso não há pasta `frontend/` separada; fica `resources/js/Pages/` com componentes Vue.

---

## 2. Banco de dados (SQLite)

### 2.1 Tabelas e relacionamentos

- **users** — id, name, email, email_verified_at, password, cpf, cep, role (user|admin), remember_token, timestamps  
- **events** — id, name, slug, description, category (show|corporativo|conferencia), starts_at, ends_at, capacity, image_url, is_live, status (draft|published|live|ended), created_at, updated_at  
- **ticket_types** — id, event_id, name, description, price, quantity_available, timestamps  
- **purchases** — id, user_id, event_id, total_amount, payment_method (pix|card), status (pending|paid|refunded), paid_at, timestamps  
- **tickets** — id, purchase_id, ticket_type_id, holder_name, holder_email, holder_cpf, code (único), used_at (nullable), timestamps  
- **password_reset_tokens** — padrão Laravel  
- **personal_access_tokens** — Sanctum  

### 2.2 Segurança no banco

- CPF e dados sensíveis: considerar criptografia em repouso (Laravel encryption) se exigido por LGPD.
- Senhas: apenas hash (bcrypt) via Laravel; nunca armazenar em texto plano.
- Índices em: `users.email`, `events.slug`, `tickets.code`, `purchases.user_id`, `purchases.event_id`.

---

## 3. Backend (Laravel) — arquitetura e segurança

### 3.1 Autenticação (Sanctum)

- **Registro:** `POST /api/register` — nome, email, cpf, cep, password, password_confirmation; validação forte; criar usuário e retornar token.
- **Login:** `POST /api/login` — email, password; retornar token + user.
- **Logout:** `POST /api/logout` — invalidar token (middleware auth:sanctum).
- **Usuário atual:** `GET /api/user` — dados do usuário autenticado.
- **SPA:** configurar Sanctum para cookies (se frontend no mesmo domínio) ou token no header `Authorization: Bearer {token}`.

### 3.2 API pública (sem auth)

- `GET /api/events` — listar eventos (filtros: category, status, is_live, upcoming).
- `GET /api/events/{slug}` — detalhe do evento (com ticket_types).

### 3.3 API autenticada (usuário)

- `GET /api/user/tickets` — ingressos do usuário.
- `GET /api/user/purchases` — compras do usuário.
- `POST /api/checkout` — criar compra + ingressos (validação: evento ativo, vagas, tipo de ingresso, dados do titular). Retornar compra + ingressos.

### 3.4 API admin (middleware + policy)

- Middleware: `role:admin` ou gate `admin` (verificar `user->role === 'admin'`).
- **Eventos:** `GET/POST /api/admin/events`, `GET/PUT/DELETE /api/admin/events/{id}`.
- **Tipos de ingresso:** CRUD vinculado ao evento.
- **Usuários:** `GET /api/admin/users` (lista; sem expor senha).
- **Compras/Inscrições:** `GET /api/admin/purchases` (com filtros).

### 3.5 Segurança aplicada

- **Senhas:** `Hash::make()` no registro e ao trocar senha; nunca logar ou retornar senha.
- **Validação:** Form Requests para register, login, checkout, CRUD de eventos; regras: email único, CPF formato, preços > 0, datas coerentes.
- **CORS:** configurar `config/cors.php` para origem do frontend (em produção restringir domínio).
- **Rate limiting:** throttling em `/api/login`, `/api/register` e `/api/checkout` (ex.: 60 req/min para login, 10/min para checkout).
- **SQL injection:** usar apenas Eloquent e Query Builder com bindings; nunca SQL bruto com input do usuário.
- **XSS:** API retorna JSON; cabe ao Vue escapar dados ao renderizar (vue faz por padrão).
- **CSRF:** com Sanctum SPA (cookie), usar CSRF cookie; com token no header, não usar CSRF para API.
- **Headers de segurança:** Helmet-style via middleware (X-Content-Type-Options, etc.) ou configuração do servidor.
- **Logs e auditoria:** logar falhas de login e alterações sensíveis (opcional: tabela `audit_log`).

---

## 4. Frontend (Vue 3)

### 4.1 Setup

- Vue 3 (Composition API), Vue Router, Pinia (estado).
- Vite para build.
- Chamadas à API: `axios` ou `fetch` com base URL do Laravel; enviar `Authorization: Bearer {token}` quando logado.
- Armazenar token: `localStorage` ou cookie (se Sanctum SPA no mesmo domínio).

### 4.2 Páginas/rotas (espelhando o fluxo do mapa mental)

- **Pública:** Home (listagem de eventos), Detalhe do evento, Login, Registro.
- **Autenticada:** Checkout, Meus ingressos, Minha conta (dados + lembretes de evento).
- **Admin:** Listagem de eventos (CRUD), Listagem de usuários, Listagem de compras/inscrições.

### 4.3 Reuso do template

- Migrar estilos do `eventverse-prototype.html` para um CSS global ou módulos (ex.: variáveis CSS, classes de layout).
- Componentes Vue para: NavBar, EventCard, EventList, FormLogin, FormRegister, CheckoutSteps, TicketList, AdminLayout, tabelas admin.

### 4.4 Segurança no frontend

- Não armazenar senha em nenhum lugar; enviar só no login/registro.
- Token em memória + localStorage (ou só cookie se SPA no mesmo domínio); em produção considerar httpOnly cookie.
- Validar formulários no cliente (UX) sem confiar apenas neles; backend sempre revalida.
- Tratar erros 401/403: redirecionar para login ou tela de “sem permissão”.

---

## 5. Fluxo de dados (resumo)

1. **Ver eventos:** Frontend chama `GET /api/events` → Laravel lê SQLite → retorna JSON → Vue exibe.
2. **Cadastro/Login:** Frontend envia credenciais → Laravel valida, cria usuário ou verifica senha, gera token Sanctum → Vue guarda token e usa em requisições.
3. **Comprar ingresso:** Frontend envia evento, tipo de ingresso, quantidade, dados do titular → `POST /api/checkout` (auth) → Laravel valida, cria purchase + tickets, atualiza disponibilidade → retorna compra e ingressos.
4. **Meus ingressos:** `GET /api/user/tickets` (auth) → Laravel retorna ingressos do user → Vue exibe.
5. **Admin:** Requisições com token de usuário admin → middleware/policy garante acesso → CRUD eventos, listagens.

---

## 6. Ordem de implementação sugerida

1. **Laravel:** criar projeto, configurar SQLite, Sanctum, migrations (users, events, ticket_types, purchases, tickets), seeders (1 admin, 2–3 eventos).
2. **Auth API:** registro, login, logout, GET user; testar com Postman/Insomnia.
3. **API pública:** listar e detalhar eventos.
4. **API checkout:** POST checkout (autenticado), geração de ingressos e código único.
5. **API admin:** CRUD eventos e tipos de ingresso; listar usuários e compras.
6. **Vue:** criar projeto (Vite + Vue 3 + Router + Pinia), configurar base URL da API e interceptor de token.
7. **Vue páginas:** Home (eventos), Login, Registro, Detalhe evento, Checkout, Meus ingressos, Minha conta.
8. **Vue admin:** layout admin, CRUD eventos, listagens.
9. **Migração visual:** aplicar estilos do `eventverse-prototype.html` nos componentes Vue.
10. **Testes e hardening:** rate limit, CORS em produção, revisão de validações e políticas.

---

## 7. Requisitos do servidor (desenvolvimento)

- **PHP 8.2+** (para Laravel 12)
- **Composer** (para instalar dependências do backend)
- **Node.js 20.19+ ou 22.12+** (recomendado para Vite 7; 22.11 pode gerar aviso)
- Extensão PHP: sqlite3, json, mbstring, openssl, bcmath (e outras padrão Laravel)

**Versões usadas no projeto:** Laravel 12, Vue 3, Vite 7, Vue Router 5, Pinia 3.

---

Este plano substitui a versão anterior (localStorage) e define a arquitetura com **Laravel + Vue.js + SQLite** e foco em **segurança** em backend e frontend.
