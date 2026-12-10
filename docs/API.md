# EventVerse — Referência da API

Base URL: `/api` (proxy via nginx ou Vite em dev).

Autenticação: header `Authorization: Bearer {token}` (Sanctum).

---

## Auth

## Auth por contexto (ADR-001 — canônico)

Tokens são escopados: `site-auth` (30 dias) só autoriza rotas `/site/*`; `admin-auth` (12 horas) só autoriza rotas `/admin/*` (middleware `token-context`).

### Site — POST /site/auth/register
Registro público do e-commerce. Rate limit: 6/min.

**Body:** `{ "name", "email", "password", "password_confirmation", "cpf?", "cep?" }`
**201:** `{ user (role: "user"), token, token_type: "Bearer", context: "site" }`
**422:** validação (e-mail duplicado, senha < 8, etc.)

### Site — POST /site/auth/login
Rate limit: 10/min. Somente **clientes**: contas `admin` recebem `403` (devem usar o painel).

**Body:** `{ "email", "password" }` · **200:** `{ user, token, token_type, context: "site" }` · **422:** credenciais inválidas

### Site — POST /site/auth/logout
Requer auth. **200:** `{ "message": "Logged out." }`

### Site — Login com Google (OAuth 2.0 via Socialite)
A pessoa pode **continuar com o Google** ou usar e-mail/senha — contas com o mesmo e-mail verificado são a **mesma conta** (os dois logins funcionam).

- `GET /site/auth/google/redirect` — navegação do browser (não fetch). Query opcional `?redirect=/checkout/...` (só paths relativos). **302** para o Google.
- `GET /site/auth/google/callback` — callback do Google. Cria a conta (role `user`, sem senha) ou vincula `google_id` à conta existente, emite token `site-auth` e **302** para `{SITE_URL}/auth/google/callback#token={token}&redirect={path}` (fragmento — não vai a logs/servidor). Erros: **302** para `{SITE_URL}/login?error=google_failed|google_email|google_unverified|google_admin`. Contas `admin` são rejeitadas (backoffice não tem login social).

Requer `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` no `.env` (redirect URI autorizado no Google Cloud: `http://localhost:8000/api/site/auth/google/callback`).

### Site — PUT /site/user (Minha conta)
Requer token `site-auth`. Edita os dados do **próprio** usuário.

**Body:** `{ "name" (obrigatório), "cpf?", "cep?" }` · **200:** `{ user }` (inclui `avatar_url`, `has_password`, `google_linked`) · **422:** validação · **401:** sem token

E-mail e role **não** são alteráveis por este endpoint.

### Admin — POST /admin/auth/login
Rate limit: 10/min. **Somente administradores**; demais roles recebem `403`. **Não há registro no contexto admin** (`POST /admin/auth/register` → `404`).

**Body:** `{ "email", "password" }` · **200:** `{ user, token, token_type, context: "admin" }`

### Admin — POST /admin/auth/logout
Requer auth. **200:** `{ "message": "Logged out." }`

### Contexto Site autenticado
Mesmos contratos das seções abaixo, sob o prefixo `/site`: `GET /site/user`, `GET /site/events`, `GET /site/events/{slug}`, `POST /site/checkout`, `POST /site/checkout/{id}/confirm-payment`, `GET /site/user/tickets`, `GET /site/user/purchases`, além do carrinho: `GET /site/cart`, `POST /site/cart/items`, `PATCH /site/cart/items/{item}`, `DELETE /site/cart/items/{item}`, `DELETE /site/cart`, `POST /site/cart/checkout`.

---

## Auth (legado, aliases mantidos na migração)
### POST /register
**Temporariamente desabilitado.** Sempre retorna `403` com mensagem informando que o cadastro de novas contas está desabilitado.

### POST /login
Rate limit: 10/min. **Somente administradores.** Contas sem role `admin` recebem `403`.

**Body:** `{ "email", "password" }`

**200:** `{ user, token, token_type: "Bearer" }`

**403:** usuário autenticável, mas não administrador

**422:** credenciais inválidas

### POST /logout
Requer auth.

**200:** `{ "message": "Logged out." }`

---

## Usuário autenticado

### GET /user
Retorna o usuário autenticado.

### GET /user/tickets
Ingressos de compras com status `paid`.

**200:** `{ "data": [{ id, code, holder_name, used_at, ticket_type, event }] }`

### GET /user/purchases
Histórico de compras do usuário.

**200:** `{ "data": [{ id, total_amount, status, paid_at, event, tickets }] }`

---

## Eventos (público)

### GET /events
Query params opcionais: `category`, `upcoming` (bool), `live` (bool).

**200:** `{ "data": [event] }` — apenas status `published` ou `live`.

### GET /events/{slug}
**200:** `{ "data": event }`

**404:** evento draft/ended ou inexistente

---

## Carrinho (Site, persistido por conta)

Requer auth do contexto site (`/api/site/*`). O carrinho é salvo no banco (1 por usuário) e **não reserva estoque** — a disponibilidade é revalidada no fechamento. Cada item tem seu próprio titular (`holder_name`, `holder_email`, `holder_cpf?`), aplicado a todos os ingressos daquele item.

### GET /site/cart
**200:** `{ "cart": { "id", "items": [{ "id", "ticket_type_id", "quantity", "holder_name", "holder_email", "holder_cpf", "unit_price", "subtotal", "available", "ticket_type", "event" }], "total", "item_count" } }` — `item_count` é a soma das quantidades (badge). Preços sempre recalculados do valor atual do tipo.

### POST /site/cart/items
**Body:** `{ "ticket_type_id": 1, "quantity": 2, "holder_name": "João Silva", "holder_email": "joao@example.com", "holder_cpf": "12345678900" }`

**201:** carrinho atualizado. Adicionar o mesmo `ticket_type_id` soma a quantidade (teto 10) e atualiza o titular.
**422:** validação, quantidade acima do estoque/teto ou evento não publicado.

### PATCH /site/cart/items/{item}
Atualiza `quantity` e/ou o titular do item. **404:** item de outro usuário.

### DELETE /site/cart/items/{item} · DELETE /site/cart
Remove o item ou esvazia o carrinho. **200:** carrinho atualizado.

### POST /site/cart/checkout
Fecha o carrinho em **um único pedido multi-evento**: cria 1 `Purchase` com `event_id: null`, `payment_method: "pix"` (fixo, forçado no servidor) e `status: "pending"`, gera os tickets de todos os itens (cada um com o titular do seu item) e limpa o carrinho, tudo em transação com revalidação de estoque.

**201:** `{ "message": "...", "purchase": { "id", "total_amount", "status": "pending", "payment_method": "pix", "events": [...], "tickets": [...] } }`
**422:** carrinho vazio ou item indisponível (sem criar compra parcial).

Confirme com `POST /site/checkout/{id}/confirm-payment` (abaixo).

---

## Checkout

### POST /checkout
Requer auth.

**Body:**
```json
{
  "event_id": 1,
  "ticket_type_id": 1,
  "quantity": 2,
  "holder_name": "João Silva",
  "holder_email": "joao@example.com",
  "holder_cpf": "12345678900",
  "payment_method": "pix"
}
```

**201:** Pedido criado com `status: "pending"`. Ingressos já reservados, mas só aparecem em `/user/tickets` após pagamento.

```json
{ "message": "...", "purchase": { "id", "total_amount", "status": "pending", "paid_at": null, "event", "tickets" } }
```

**422:** quantidade indisponível ou validação

### POST /checkout/{id}/confirm-payment
Requer auth (dono do pedido). Simula confirmação do gateway (PIX/cartão).

**200:** `{ "message": "Pagamento confirmado.", "purchase": { ..., "status": "paid", "paid_at": "..." } }`  
**403:** pedido de outro usuário  
**422:** já pago ou status inválido

---

## Admin

Requer auth + role `admin`. Prefixo: `/admin`.

### GET /admin/dashboard
Métricas agregadas: events (total/published/live), users.total, purchases (total/paid/pending), revenue.paid_total, tickets (total/checked_in).

### GET /admin/events
Query: `category` (opcional).

### POST /admin/events
Cria evento + ticket_types.

**Body:** `name`, `description`, `category`, `starts_at`, `ends_at`, `capacity`, `image_url`, `matterport_url`, `status`, `ticket_types[]`

**201:** `{ "data": event }`

### GET /admin/events/{id}
### GET /admin/events/{id}/manage
Painel gerencial do evento: métricas, tipos de ingresso e compras filtradas.

**200:**
```json
{
  "data": {
    "event": { "...": "mesmo shape do show" },
    "metrics": {
      "purchases_total": 2,
      "purchases_paid": 1,
      "purchases_pending": 1,
      "revenue_paid": 300,
      "tickets_sold": 2,
      "tickets_checked_in": 1
    },
    "ticket_types": [{ "id", "name", "price", "quantity_available", "sold_count" }],
    "purchases": [{ "id", "user", "total_amount", "status", "payment_method", "tickets_count", "created_at", "paid_at" }]
  }
}
```

### PUT /admin/events/{id}
Atualiza evento. Aceita `ticket_types[]` opcional com `id?` para sync (atualiza existentes, cria novos, remove ausentes). **422** se tentar remover tipo com vendas.

### DELETE /admin/events/{id}
**204** sucesso | **422** se evento tem compras

### GET /admin/users
Lista todos os usuários.

### GET /admin/purchases
Query: `event_id`, `status` (opcionais).

### GET /admin/purchases/{id}
Detalhe da compra com ingressos.

### POST /admin/purchases/{id}/refund
Reembolso total. Só compras `paid`. Cancela ingressos (`cancelled_at`) e libera estoque.

**Body:** `{ "reason": "opcional" }`  
**200:** `{ "message": "Compra reembolsada.", "data": purchase }`  
**422:** pending ou já refunded

### GET /admin/finance/summary
Controle financeiro da plataforma ou de um evento.

Query: `event_id?`, `from?` (YYYY-MM-DD), `to?`

**200:** `scope` (`platform`|`event`), `event`, `period`, `purchases` (total/paid/pending/refunded), `revenue` (paid_total/pending_total/refunded_total), `by_payment_method` (pix/card count+amount).

### GET /admin/finance/movements
Extrato de compras. Query: `event_id?`, `from?`, `to?`, `status?`, `payment_method?`.

### GET /admin/finance/export
Mesmos filtros do extrato; responde CSV (`text/csv`).

### GET /admin/tickets/lookup
Query: `code` (obrigatório). Retorna dados do ingresso para conferência (não marca uso).

**200:** `{ "data": { id, code, holder_name, holder_email, ticket_type, event, checked_in, used_at, purchase_status } }`  
**404:** ingresso inexistente

### POST /admin/tickets/check-in
**Body:** `{ "code": "ABC123XYZ0" }`

Marca `used_at` no ingresso. Código case-insensitive.

**200:** `{ "message": "Check-in realizado com sucesso.", "data": ... }`  
**422:** já utilizado ou compra não paga  
**404:** código inexistente

---

## Admin — Roles e Permissões

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/api/admin/roles` | Listar roles com permissões e contagem de usuários |
| POST | `/api/admin/roles` | Criar nova role (`name`, `description?`, `permissions[]`) |
| GET | `/api/admin/roles/{id}` | Detalhe de uma role |
| PUT | `/api/admin/roles/{id}` | Atualizar role (slug de system roles é protegido) |
| DELETE | `/api/admin/roles/{id}` | Excluir role (422 se system ou com usuários) |
| GET | `/api/admin/permissions` | Listar todas as permissões disponíveis |

Middleware: `auth:sanctum` + `admin`

---

## Formato do evento (resposta)

```json
{
  "id": 1,
  "name": "Festival Electra",
  "slug": "festival-electra-a1b2",
  "description": "...",
  "category": "show",
  "starts_at": "2025-12-01T20:00:00+00:00",
  "ends_at": "2025-12-02T06:00:00+00:00",
  "capacity": 5000,
  "image_url": null,
  "matterport_url": "https://my.matterport.com/show/?m=...",
  "is_live": false,
  "status": "published",
  "ticket_types": [{
    "id": 1,
    "name": "Pista",
    "description": null,
    "price": 150.0,
    "quantity_available": 100,
    "sold_count": 0,
    "available": 100
  }]
}
```
