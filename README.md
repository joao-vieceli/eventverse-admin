# EventVerse Admin

Backoffice do EventVerse: eventos, usuários, financeiro, check-in e permissões. Repositório próprio, extraído do monólito `eventverse`. A loja está em `eventverse-ecommerce`.

Backend **Laravel 12** + frontend **Vue 3**.

## Estrutura

- **`backend/`** — API do backoffice (`/api/admin/*` e aliases de login)
- **`frontend/`** — Vue 3 do admin
- **`deploy/`** — compose único de dev e produção
- **`docs/`** — documentação humana
- **`.cursor/brain/`** — cérebro para agentes

## Como rodar

Desenvolvimento (admin em **http://localhost:8001**):

```bash
docker compose -f deploy/docker-compose.yml --profile dev up --build
```

Produção. Defina `APP_KEY` em `deploy/.env`:

```bash
copy deploy\.env.example deploy\.env
docker compose -f deploy/docker-compose.yml --profile prod up --build
```

O Compose lê `deploy/.env`. Nginx do host com TLS: `deploy/nginx/host.conf`.

A loja, se estiver no ar, fica em `SITE_URL` (padrão `http://localhost:8000`).

### Contas de desenvolvimento

| E-mail | Senha | Função |
|--------|--------|--------|
| admin@eventverse.com | password | Admin |
| user@example.com | password | Cliente, sem acesso ao painel |

O profile `dev` roda `php artisan eventverse:ensure-dev` na subida.

## Testes

SQLite `:memory:`, separado do volume Docker.

```bash
cd backend
vendor/bin/phpunit
```
