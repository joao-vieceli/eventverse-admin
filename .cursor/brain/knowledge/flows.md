# Fluxos de Negócio — EventVerse

---

## 1. Registro / Login

```mermaid
sequenceDiagram
    participant U as Usuário
    participant V as AuthView
    participant S as auth store
    participant A as API AuthController
    participant DB as SQLite

    U->>V: preenche formulário
    V->>S: login() ou register()
    S->>A: POST /login ou /register
    A->>DB: User create/find
    A-->>S: { user, token }
    S->>S: localStorage token + user
    V->>U: redirect (home ou ?redirect)
```

**Throttle:** register 6/min, login 10/min

**Login com Google (Site):** AuthView → `GET /api/site/auth/google/redirect` (browser) → Google → `GET /api/site/auth/google/callback` → cria/vincula usuário (e-mail verificado; admin rejeitado) → 302 p/ `/auth/google/callback#token=site-auth` → store salva token, busca `/site/user` e redireciona. Conta Google com mesmo e-mail de conta com senha **vincula** — os dois logins continuam funcionando.

**Contextos (ADR-001):** o fluxo acima acontece em dois apps separados — Site (`POST /api/site/auth/register|login`, token `site-auth`, só clientes) e Admin (`POST /api/admin/auth/login`, token `admin-auth`, só admin, sem registro). Sessões em `localStorage` distintas por app.

---

## 2. Compra de ingresso (Carrinho → Checkout Pix)

```mermaid
sequenceDiagram
    participant U as Usuário
    participant H as HomeView
    participant C as CheckoutView (evento)
    participant K as CartView / CartCheckoutView
    participant A as Site CartController
    participant DB as SQLite

    U->>H: clica "Comprar"
    H->>C: /checkout/{slug}
    C->>C: guard login
    U->>C: tipo + qty + titular do item
    C->>A: POST /site/cart/items (salvo na conta)
    U->>K: /carrinho (revisa/edita itens de vários eventos)
    U->>K: /checkout → Gerar Pix
    K->>A: POST /site/cart/checkout
    A->>A: transação: revalida estoque/eventos
    A->>DB: 1 Purchase (event_id null, pix, pending) + N Tickets + limpa carrinho
    K->>A: POST /site/checkout/{id}/confirm-payment
    A->>DB: status=paid, paid_at=now
    K->>U: códigos dos ingressos
```

**Regras:**
- Carrinho persistido no banco por conta (`carts`/`cart_items`); sobrevive a logout/dispositivo; **não reserva estoque**
- Quantidade 1–10 por item; mesmo tipo readicionado soma (merge) e atualiza o titular do item
- Titular **por item**: todos os tickets daquele tipo herdam nome/e-mail/CPF do item
- Pagamento **fixo Pix**, forçado no servidor (`payment_method=pix`)
- Fechamento gera **1 pedido multi-evento** (`purchases.event_id = null`); eventos derivados dos tickets
- Fluxo: `pending` → `confirm-payment` → `paid` (gateway simulado)
- Código único por ticket; ingressos só em `/user/tickets` após `paid`
- Checkout direto legado (`POST /checkout`, 1 evento) continua na API, sem uso na UI do Site

---

## 3. Meus ingressos

```
Usuário logado → GET /user/tickets
  → purchases WHERE status=paid
  → flatMap tickets
  → retorna code, holder, event, ticket_type
```

---

## 4. Tour 3D (Matterport)

```mermaid
flowchart TD
    A[/tour/:slug] --> B{Logado?}
    B -->|Não| C[Redirect /login]
    B -->|Sim| D[GET /events/{slug}]
    D --> E[GET /user/purchases]
    E --> F{Compra paga deste evento?}
    F -->|Não| G[Mensagem acesso negado]
    F -->|Sim| H{matterport_url?}
    H -->|Sim| I[iframe Matterport]
    H -->|Não| J[Sem tour disponível]
```

**Slug fixo de teste:** `electra-festival-2025-4302` (seeder)

---

## 5. Admin — CRUD Eventos

### Criar
```
Admin → /admin/events/new
  → POST /admin/events { name, category, dates, status, ticket_types[] }
  → slug auto-gerado
  → ticket_types criados em loop
```

### Editar
```
Admin → /admin/events/:id/edit
  → GET /admin/events/{id}
  → PUT /admin/events/{id} (sem ticket_types)
```

### Excluir
```
Admin → DELETE /admin/events/{id}
  → 422 se purchases existem
  → 204 se ok
```

---

## 6. Admin — Dashboard

```
/admin → AdminDashboardView
  → paralelo: admin.events.list(), admin.users.list(), admin.purchases.list()
  → exibe contadores
```

---

## 7. Guards e autorização

| Camada | Mecanismo |
|--------|-----------|
| Frontend admin | router meta `requiresAdmin` |
| Frontend checkout/tickets/tour | check `isLoggedIn` na view |
| API autenticada | middleware `auth:sanctum` |
| API admin | middleware `admin` → `User::isAdmin()` |

Frontend guard **não substitui** backend — API sempre valida token e role.

---
