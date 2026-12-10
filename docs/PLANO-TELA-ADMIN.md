# Plano — Tela de Administração (Eventos)

## Objetivo
Tela para o administrador **cadastrar, listar, editar e excluir** eventos que aparecem na tela principal (Home). Apenas usuários com `role === 'admin'` têm acesso.

## Tema e consistência
- Usar **o mesmo tema** do sistema: variáveis CSS do `eventverse.css` (`--bg`, `--bg2`, `--surface`, `--accent`, `--text`, `--text-muted`, `--border`, etc.).
- Mesma tipografia: **Syne** (títulos), **DM Sans** (texto).
- Componentes reutilizados: `.auth-card` (formulários), `.form-group`, `.form-input`, `.btn-primary`, `.btn-ghost`, navegação fixa no topo no estilo do `HomeView`.

## Backend (já existente)
- **Rotas admin** (exigem `auth:sanctum` + middleware `admin`):
  - `GET /api/admin/events` — listar eventos
  - `POST /api/admin/events` — criar evento
  - `GET /api/admin/events/{id}` — detalhe
  - `PUT/PATCH /api/admin/events/{id}` — atualizar
  - `DELETE /api/admin/events/{id}` — excluir (só se não houver compras)
- **Payload evento**: `name`, `description`, `category` (show|corporativo|conferencia), `starts_at`, `ends_at`, `capacity`, `image_url`, `status` (draft|published|live|ended), `ticket_types` (array com name, description, price, quantity_available).

## Frontend — escopo

### 1. API client
- Novo módulo `admin.events`: `list()`, `get(id)`, `create(body)`, `update(id, body)`, `delete(id)`.
- Todas as requisições já enviam o token (auth:sanctum).

### 2. Rotas
- **`/admin`** — listagem de eventos (painel admin).
- **`/admin/events/new`** — formulário de novo evento.
- **`/admin/events/:id/edit`** — formulário de edição.
- Guard: se não estiver logado ou não for admin, redirecionar para `/login` ou `/`.

### 3. Layout da área admin
- **Nav** igual ao do sistema (logo EventVerse, links), com destaque para "Admin" e submenu ou breadcrumb (Admin > Eventos).
- Conteúdo em container com `max-width` e padding, fundo `var(--bg2)` / `var(--bg)`.

### 4. Listagem (`/admin`)
- Título: "Eventos" ou "Gerenciar eventos".
- Botão "Novo evento" (primary).
- Filtros opcionais: categoria, status.
- Tabela ou grid de cards com: nome, categoria, data início, status, ações (Editar | Excluir).
- Excluir: confirmar; se backend retornar erro (ex.: evento com compras), exibir mensagem.

### 5. Formulário (criar/editar)
- Campos: Nome, Descrição, Categoria (select), Data/hora início, Data/hora fim, Capacidade, URL da imagem (opcional), Status (select).
- **Tipos de ingresso** (ticket_types): lista dinâmica — Nome, Descrição, Preço, Quantidade disponível; botão "Adicionar tipo".
- Validação básica no front (required, datas, números).
- Submit: chamar `admin.events.create` ou `admin.events.update`; em sucesso, redirecionar para `/admin` e opcionalmente toast/mensagem.

### 6. Navegação geral
- No nav do **HomeView** (e se houver layout compartilhado): se `auth.isAdmin`, exibir link "Admin" apontando para `/admin`.
- Na própria área admin, link "Voltar ao site" para `/`.

## Resumo de arquivos
| Onde | O que |
|------|--------|
| `frontend/src/api/client.ts` | Adicionar `admin.events` |
| `frontend/src/router/index.ts` | Rotas `/admin`, `/admin/events/new`, `/admin/events/:id/edit` + guard |
| `frontend/src/views/AdminView.vue` | Listagem de eventos (ou AdminEventsView.vue) |
| `frontend/src/views/AdminEventFormView.vue` | Formulário criar/editar evento |
| `frontend/src/views/HomeView.vue` | Link "Admin" no nav quando `isAdmin` |
| `frontend/src/assets/eventverse.css` | (opcional) classes extras para tabela admin se necessário |

## Ordem de implementação
1. API client (admin.events).
2. Rotas + guard.
3. Tela de listagem (/admin).
4. Formulário criar/editar.
5. Link Admin no nav da home.
