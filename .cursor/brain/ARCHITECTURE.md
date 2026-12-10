# Arquitetura do Cérebro

O cérebro vive em **`.cursor/brain/`** — exclusivo para contexto de agentes IA.

## Camadas

| Camada | Pasta | Formato | Uso |
|--------|-------|---------|-----|
| Registry | `registry/` | YAML | Consulta rápida, dados estruturados |
| Knowledge | `knowledge/` | Markdown | Contexto profundo, regras de negócio |
| Connections | `connections/` | Markdown | Matriz E2E + checklist de sync |

## Regras do agente

Em **`.cursor/rules/`**, separadas por domínio:

```
rules/
├── core/           consultar + sincronizar cérebro
├── documentation/  docs humanas (docs/, README)
├── backend/        testes + Laravel
└── frontend/       Vue SPA
```

## Princípios

1. Código é a verdade — cérebro reflete estado atual
2. Sync obrigatório após mudanças — ver `connections/sync-checklist.md`
3. Docs humanas ficam em `docs/` — cérebro fica em `.cursor/brain/`
