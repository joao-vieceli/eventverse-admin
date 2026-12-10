# Infraestrutura — EventVerse

---

## Docker Compose

**Arquivo:** `docker-compose.yml`

```mermaid
flowchart TB
    SiteBrowser["Site :8000"] --> nginx
    AdminBrowser["Admin :8001 ou admin.localhost:8000"] --> nginx
    nginx -->|"/api/*"| backend["backend :8000"]
    nginx -->|"site /*"| site["frontend-site :5173"]
    nginx -->|"admin /*"| admin["frontend-admin :5174"]
    backend --> sqlite[("sqlite-data volume")]
    backend -->|"OTLP :4318 (traces/logs)"| clickstack[("ClickStack/HyperDX :8080")]
    SiteBrowser -.->|"Clarity (externo)"| clarity["Microsoft Clarity"]
```

| Service | Imagem | Função |
|---------|--------|--------|
| backend | `./backend/Dockerfile` | Laravel `artisan serve` (API única, contextos site/admin) |
| frontend-site | node:20-alpine | Vite dev do projeto `frontend-site/` (`npm run dev`) |
| frontend-admin | node:20-alpine | Vite dev do projeto `frontend-admin/` (`npm run dev`) |
| nginx | nginx:alpine | Reverse proxy por host (ADR-001) |
| clickstack | clickhouse/clickstack-all-in-one:latest | Observabilidade do backend (ClickHouse + HyperDX + OTel Collector + Mongo). All-in-one oficial p/ dev/POC; produção = componentes separados/Helm |

**Portas host:** 8000 → nginx:80 (Site), 8001 → nginx:81 (Admin), 8080/4317/4318 → ClickStack (**só 127.0.0.1**)

**ClickStack:** UI HyperDX em http://localhost:8080 (criar conta no 1º acesso — só então o coletor abre as pipelines OTLP). Volumes `clickstack-db`, `clickstack-ch-data`, `clickstack-ch-logs`. Backend instrumentado com OpenTelemetry: extensão PHP `opentelemetry` (Dockerfile via PECL), pacotes `open-telemetry/sdk` + `exporter-otlp` + `opentelemetry-auto-laravel` + `opentelemetry-logger-monolog` (atenção: `tbachert/spi` precisa estar no `allow-plugins` do composer.json, senão a auto-instrumentação não registra). `OTEL_PHP_AUTOLOAD_ENABLED=true`, exporter OTLP http/protobuf para `http://clickstack:4318`, `OTEL_SERVICE_NAME=eventverse-backend`. Logs: canal `otel` (`app/Logging/OtelLoggerFactory.php`) no stack padrão (`LOG_STACK=single,otel`). Nos testes, OTEL é desligado via `phpunit.xml` (`OTEL_SDK_DISABLED` + exporters `none`, com `force`). Prova local: exporter `console` mostrou spans HTTP/SQL/Eloquent/cache e log records INFO/ERROR. O ClickStack tem seu próprio ClickHouse interno — não confundir com o antigo serviço `clickhouse` de cliques (removido).

**Deploy VPS (produção):** nginx do host (Ubuntu) na frente do Docker — config versionada em `deploy/nginx/eventverse.com.br.conf`: `eventverse.com.br`/`www` → `127.0.0.1:8000`, `admin.eventverse.com.br` → `127.0.0.1:8001`, HTTPS via Certbot (certificado único expandido p/ os 3 nomes), `www` → raiz. ClickStack nunca exposto (túnel SSH). Passo a passo no `README.md` (seção Deploy). Atenção: o upstream do host tem que casar com as portas publicadas no compose (8000/8001) — desencontro gera 502.

**Volumes:**
- `sqlite-data:/data` — apenas o arquivo SQLite (`DB_DATABASE=/data/database.sqlite`); **não** montar em `/app/database` (esconde migrations/seeders do bind mount)
- `backend-vendor`, `frontend-node-modules` — deps

**Backend env:**
- `DB_CONNECTION=sqlite`
- `DB_DATABASE=/data/database.sqlite`
- `SANCTUM_STATEFUL_DOMAINS=localhost,localhost:8000`

**Startup backend:** `php artisan eventverse:ensure-dev` (migrate + seed se vazio) depois `serve`. Contas: `admin@eventverse.com` / `user@example.com` (`password`).

**Nunca** `migrate:fresh` no volume Docker. Validar com:

```bash
docker compose exec -T backend php artisan eventverse:ensure-dev
```

**Composer:** o Dockerfile instala **com** `require-dev` (Pail, PHPUnit, Pint). O volume `backend-vendor` persiste o `vendor` entre rebuilds e pode esconder dependências novas do `composer.lock` ("class not found", ex.: Socialite em produção). Correção estrutural: `backend/docker-entrypoint.sh` grava o hash do lock em `vendor/.composer-lock-hash` e roda `composer install` na subida quando muda. URLs públicas do backend são configuráveis no `.env` da raiz (`APP_URL`, `SITE_URL`, `ADMIN_URL` — defaults localhost); produção usa os domínios reais (Google OAuth: `GOOGLE_REDIRECT_URI=https://eventverse.com.br/api/site/auth/google/callback`).

---

## nginx

**Arquivo:** `nginx/default.conf`

Dois `server` blocks (Site default em `:80`, Admin em `:81` e `server_name admin.localhost admin.eventverse.com` em `:80`):

| Host | Location | Target |
|------|----------|--------|
| Site | `/api/` | `http://backend:8000` |
| Site | `/@vite/`, `/__vite_ping`, `/` | `http://frontend-site:5173` (HMR) |
| Admin | `/api/` | `http://backend:8000` |
| Admin | `/@vite/`, `/__vite_ping`, `/` | `http://frontend-admin:5174` (HMR) |

Produção: `eventverse.com` → build de `apps/site`, `admin.eventverse.com` → build de `apps/admin`, `api.eventverse.com` → Laravel; CORS restrito em `backend/config/cors.php` (`SITE_URL`/`ADMIN_URL`).

---

## Dev local (sem Docker)

```bash
# Terminal 1
cd backend && php artisan serve          # :8000

# Terminal 2 (Site) e/ou 3 (Admin)
cd frontend-site && npm run dev         # :5173
cd frontend-admin && npm run dev        # :5174
```

Vite proxy (por projeto): `frontend-site/vite.config.ts` e `frontend-admin/vite.config.ts` → `/api` → localhost:8000

---

## Testes vs Dev

| Ambiente | Banco | Config |
|----------|-------|--------|
| Dev/Docker | `database/database.sqlite` (volume) | `.env` |
| Testes | SQLite `:memory:` | `phpunit.xml` |

**Testes nunca tocam o banco de dev.**

---

## Variáveis frontend

| Var | Default | Uso |
|-----|---------|-----|
| `VITE_API_URL` | `/api` | Base URL do client |
| `VITE_API_PROXY` | `http://localhost:8000` | Proxy Vite dev |

---

## Render do vídeo promocional

`marketing/promo-video/scripts/render-service.sh` instala `~/.config/systemd/user/eventverse-promo-render.service` (MemoryMax 3500M, MemoryHigh 3G, MemorySwapMax=0, Nice 10) e o inicia com `--no-block`. O job (`render-job.sh`) faz bundle uma vez, renderiza trechos de 150 frames cada um num `remotion render` próprio (retoma trechos válidos; retry com concurrency 1), renderiza áudio com/sem BGM e faz concat + mux (apad + duração exata, limiter −2 dB); efeitos com `duck` em `src/timeline.ts` abaixam a BGM em −4 dB. Log: `.render/render.log`. A captura (`npm run capture`) exige a stack Docker no ar e usa login das contas dev.

---

## CI

**Arquivo:** `backend/.github/workflows/tests.yml`

PHPUnit matrix PHP 8.2/8.3/8.4
