# ADR-002 — Ecommerce saiu deste repositório

- **Status:** Aceito (2026-12-09)
- **Contexto:** A loja e o backoffice dividiam este Git. A loja passa a ser um produto com repositório, banco e versão próprios.

## Decisão

A loja está em `C:\Users\joaov\Documents\Projetos\Uni-EventVerse\eventverse-ecommerce`.

Este repositório deixa de servir `frontend-site` e as rotas `/api/site/*`. Permanecem o backoffice (`frontend-admin`), a API `/api/admin/*` e os aliases de login usados pelo admin.

## Consequências

- Subir a loja: `docker compose -f deploy/docker-compose.yml --profile dev up --build` no repositório novo, em http://localhost:8000.
- Este compose continua com o admin em http://localhost:8001.
- O schema da loja (eventos, compras, carrinho) ainda está nas migrations daqui porque o admin opera esses dados até a extração do backoffice.
