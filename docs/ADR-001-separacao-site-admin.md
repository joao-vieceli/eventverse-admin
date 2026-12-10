# ADR-001 — Separação total Site x Admin

- **Status:** Aceito (2026-10-20)
- **Contexto:** EventVerse é um e-commerce de eventos com experiências 3D (Matterport). O Admin evoluiu para backoffice operacional (EV Eventos, EV Pocket, financeiro, check-in, roles) enquanto o e-commerce público foi congelado (registro `403`, login só admin) dentro de uma única SPA, um único `client.ts`, uma única store de auth e um único `AuthController`.

## Decisão

Separação total na **borda**, núcleo de domínio **compartilhado**:

| Camada | Site | Admin | Compartilhado |
|---|---|---|---|
| Host | `eventverse.com` (dev: `:8000`) | `admin.eventverse.com` (dev: `admin.localhost:8000` / `:8001`) | — |
| App Vue | `frontend-site` | `frontend-admin` | `cópias locais em cada projeto (sem pacote compartilhado)` (tipos, client base, branding) |
| API | `/api/site/*` (público + loja) | `/api/admin/*` | Mesma aplicação Laravel, mesmo banco |
| Auth | `Site\AuthController` — registro aberto, login de cliente, token `site-auth` | `Admin\AuthController` — sem registro, só admin, token `admin-auth` | Sanctum, model `User`, roles/permissões |
| Deploy | Build Vite próprio | Build Vite próprio | Backend único |

## Regras de fronteira

1. Site **nunca** importa view, store, rota ou qualquer arquivo do Admin (e vice-versa). Não há pacote compartilhado no frontend: tipos, client HTTP, `BrandLogo`/`Icon` e CSS existem como **cópias independentes** em `frontend-site/` e `frontend-admin/` (projetos raiz separados, cada um com seu `package.json`).
2. Tokens são escopados por contexto (`site-auth` x `admin-auth`); token de um contexto não autoriza rotas do outro (middleware `token-context`).
3. Rotas legadas (`/api/login`, `/api/events`, `/api/checkout`, `/api/admin/*`) permanecem como aliases durante a migração; o contrato canônico passa a ser o namespace por contexto.
4. Saídas públicas nunca expõem rascunhos, métricas internas ou dados administrativos; a visão completa é exclusiva do contexto admin.
5. **Não** haverá segundo backend, segundo repositório ou segundo banco nesta etapa: checkout (Site) e reembolso/check-in (Admin) escrevem nas mesmas tabelas `purchases`/`tickets`.

## Consequências

- O registro público só é reaberto no contexto Site, após a separação de auth — nunca no Admin.
- Admin pode endurecer sessão/segurança sem impactar a loja; a loja pode evoluir (gateway real, cupons) sem tocar no backoffice.
- Reavaliar backend separado apenas se um produto (ex.: EV Pocket) ganhar operação desacoplada.
