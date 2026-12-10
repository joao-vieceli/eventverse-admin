# ADR-003 — Admin em repositório próprio

- **Status:** Aceito (2026-12-09)
- **Contexto:** A loja já saiu para `eventverse-ecommerce`. O backoffice ainda estava no monólito `eventverse`, com a API `/api/admin/*` e o app `frontend-admin`.

## Decisão

O admin vive em `eventverse-admin`:

| Camada | Onde |
|---|---|
| Front | `frontend/` |
| API | `backend/`, contrato `/api/admin/*` |
| Banco | SQLite próprio (volume `admin-sqlite`) |
| Deploy | `deploy/docker-compose.yml` com profiles `dev` e `prod` |
| Cérebro | `.cursor/brain/` no mesmo formato do monólito |

A loja não mora aqui. O link para ela é `SITE_URL`.

## Consequências

- O admin versiona e sobe sem a loja, na porta **8001**.
- O schema de eventos, compras e ingressos continua nestas migrations porque o painel opera esses dados.
- Aliases `/api/login` e `/api/register` permanecem: o login legado aceita só admin, e o registro público responde 403.
