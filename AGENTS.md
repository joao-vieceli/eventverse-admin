# EventVerse Admin — Instruções para Agentes IA

Este repositório é o **backoffice**. Front em `frontend/`, API em `backend/` (`/api/admin/*`). Deploy em `deploy/docker-compose.yml` (profiles `dev` e `prod`, porta 8001). A loja não está aqui.

## Cérebro (consultar primeiro)

**`.cursor/brain/README.md`** — entrada do cérebro com mapa completo do sistema.

```
.cursor/
├── brain/          ← contexto: registry YAML + knowledge MD
└── rules/          ← regras do agente por domínio
```

### Fluxo

1. `.cursor/brain/manifest.yaml`
2. `.cursor/brain/registry/` — dados estruturados
3. `.cursor/brain/knowledge/` — contexto profundo
4. `.cursor/brain/connections/sync-checklist.md` — após mudanças

## Regras Cursor

| Pasta | Regras |
|-------|--------|
| `rules/core/` | consultar + sync cérebro + arquitetura sênior + **test-first** |
| `rules/documentation/` | docs humanas (`docs/`, README) |
| `rules/backend/` | testes + Laravel |
| `rules/frontend/` | Vue SPA |

## Ao implementar

1. Consultar cérebro
2. **Escrever teste primeiro** (TDD — `core/test-first.mdc`)
3. Implementar até testes passarem
4. **Validar banco Docker** — `php artisan eventverse:ensure-dev` (regra `core/ensure-dev-db.mdc`)
5. Sincronizar `.cursor/brain/` + docs humanas

## Stack

Laravel 12 + Sanctum + Vue 3 + Pinia + SQLite

## Contas de desenvolvimento

| E-mail | Senha |
|--------|-------|
| admin@eventverse.com | password |
| user@example.com | password |

Comando: `docker compose exec -T backend php artisan eventverse:ensure-dev`
