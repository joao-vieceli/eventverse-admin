# Checklist de Sincronização do Cérebro

Após **qualquer mudança no código**, atualize os itens em `.cursor/brain/`.

> **Test-first:** ver `.cursor/rules/core/test-first.mdc` — teste antes da implementação, tarefa só termina com `phpunit` OK.

## Nova rota API

- [ ] **Teste Feature primeiro** — deve falhar antes de implementar
- [ ] `backend/tests/Feature/Api/*.php`
- [ ] `backend/routes/api.php` + controller
- [ ] `php vendor/bin/phpunit` → OK
- [ ] `.cursor/brain/registry/api-routes.yaml`
- [ ] `.cursor/brain/registry/connections.yaml`
- [ ] `.cursor/brain/registry/api-client.yaml` (se frontend chamar)
- [ ] `.cursor/brain/registry/tests.yaml`
- [ ] `.cursor/brain/knowledge/backend.md`
- [ ] `.cursor/brain/connections/matrix.md`
- [ ] `docs/API.md`

## Nova rota frontend

- [ ] `frontend-site/src/router/index.ts` ou `frontend-admin/src/router/index.ts` (do app correto) + view
- [ ] `.cursor/brain/registry/frontend-routes.yaml`
- [ ] `.cursor/brain/registry/connections.yaml`
- [ ] `.cursor/brain/knowledge/frontend.md`
- [ ] `.cursor/brain/connections/matrix.md`

## Novo model / migration

- [ ] Model + migration + factory
- [ ] `.cursor/brain/registry/models.yaml`
- [ ] `.cursor/brain/knowledge/data.md`
- [ ] `docs/SISTEMA.md`

## Novo método api/client.ts

- [ ] `frontend-site/src/api/client.ts` ou `frontend-admin/src/api/client.ts` (do app correto)
- [ ] `.cursor/brain/registry/api-client.yaml`
- [ ] `.cursor/brain/registry/connections.yaml`
- [ ] `.cursor/brain/connections/matrix.md`

## Mudança Docker / env

- [ ] `.cursor/brain/knowledge/infra.md`
- [ ] `README.md`

## Nova feature completa

- [ ] **Teste(s) primeiro** — validador do comportamento
- [ ] Implementação até testes passarem
- [ ] Todos os itens acima aplicáveis
- [ ] `.cursor/brain/knowledge/flows.md`
- [ ] `.cursor/brain/manifest.yaml` (counts)
- [ ] `docs/SISTEMA.md`
