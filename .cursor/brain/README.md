# EventVerse Admin — Cérebro da IA

Produto: **backoffice**. Front em `frontend/`, API em `/api/admin/*`. A loja está em `eventverse-ecommerce`.

> **Consulte antes de implementar, debugar ou responder sobre o projeto.**
> Localização exclusiva para agentes: `.cursor/brain/`

## Estrutura

```
.cursor/
├── brain/                    ← CÉREBRO (contexto do sistema)
│   ├── README.md             ← entrada
│   ├── manifest.yaml         ← índice machine-readable
│   ├── registry/             ← dados estruturados (YAML)
│   ├── knowledge/            ← contexto profundo (Markdown)
│   └── connections/          ← matriz E2E + checklist sync
└── rules/                    ← regras do agente (MDC)
    ├── core/
    ├── documentation/
    ├── backend/
    └── frontend/
```

## Fluxo de consulta

1. **`manifest.yaml`** — visão geral e links
2. **`registry/connections.yaml`** — achar feature e arquivos relacionados
3. **`knowledge/*.md`** — detalhes da camada
4. **`connections/sync-checklist.md`** — após mudanças

## Registries

| Arquivo | Conteúdo |
|---------|----------|
| [registry/api-routes.yaml](registry/api-routes.yaml) | 17 endpoints API |
| [registry/frontend-routes.yaml](registry/frontend-routes.yaml) | 12 rotas Vue |
| [registry/api-client.yaml](registry/api-client.yaml) | client.ts → backend |
| [registry/connections.yaml](registry/connections.yaml) | features → arquivos |
| [registry/models.yaml](registry/models.yaml) | schema e relationships |
| [registry/tests.yaml](registry/tests.yaml) | cobertura de testes |

## Knowledge

| Arquivo | Quando consultar |
|---------|------------------|
| [knowledge/backend.md](knowledge/backend.md) | API, controllers, middleware |
| [knowledge/frontend.md](knowledge/frontend.md) | Views, router, store, client |
| [knowledge/data.md](knowledge/data.md) | Models, migrations, enums |
| [knowledge/flows.md](knowledge/flows.md) | Jornadas do usuário |
| [knowledge/infra.md](knowledge/infra.md) | Docker, nginx, env |
| [knowledge/files.md](knowledge/files.md) | Índice de arquivos |

## Connections

| Arquivo | Conteúdo |
|---------|----------|
| [connections/matrix.md](connections/matrix.md) | Matriz end-to-end |
| [connections/sync-checklist.md](connections/sync-checklist.md) | Checklist pós-mudança |

## Docs humanas (complementares)

- [docs/SISTEMA.md](../../docs/SISTEMA.md) · [docs/API.md](../../docs/API.md) · [README.md](../../README.md)

## Snapshot

**53** endpoints · **2** apps frontend (Site + Admin, ADR-001) · **28** rotas frontend · **11** models · **3** stores · **130** testes
