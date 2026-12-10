# Mapa de Processos - Area Admin EventVerse

> Documento completo de referencia para todos os modulos administrativos do sistema.

---

## Visao Geral dos Modulos

```mermaid
flowchart TD
    subgraph admin [Area Administrativa]
        DASH[Dashboard]
        EVT[Gestao de Eventos]
        USR[Gestao de Usuarios]
        ROLE[Gestao de Roles e Permissoes]
        PUR[Gestao de Compras]
        TKT[Ingressos e Check-in]
        CPN[Cupons de Desconto]
        RPT[Relatorios e Exportacao]
        CFG[Configuracoes do Sistema]
        NTF[Notificacoes e Comunicacao]
    end

    DASH --> EVT
    DASH --> USR
    DASH --> PUR
    EVT --> TKT
    EVT --> CPN
    PUR --> TKT
    USR --> ROLE
    NTF --> USR
    NTF --> EVT
    RPT --> EVT
    RPT --> PUR
    RPT --> TKT
```

---

## 1. Dashboard

```mermaid
flowchart TD
    A[Admin acessa /admin] --> B[Carregar metricas em paralelo]
    B --> C[Total de eventos por status]
    B --> D[Vendas do periodo]
    B --> E[Usuarios ativos]
    B --> F[Receita total]
    B --> G[Check-ins realizados]
    B --> H[Graficos de tendencia]
    H --> H1[Vendas ultimos 30 dias]
    H --> H2[Eventos por categoria]
    H --> H3[Top 5 eventos por receita]
    B --> I[Alertas e acoes rapidas]
    I --> I1[Eventos proximos sem ingresso vendido]
    I --> I2[Reembolsos pendentes]
    I --> I3[Notificacoes nao lidas]
```

**Metricas:**
- Contadores: eventos (por status), usuarios, compras, receita total
- Graficos: vendas/dia (30d), distribuicao por categoria, top eventos
- Alertas: eventos sem venda, reembolsos pendentes, compras recentes

---

## 2. Gestao de Eventos

```mermaid
flowchart TD
    A[/admin/events] --> B[Listagem com filtros]
    B --> B1[Filtrar por status: draft/published/live/ended]
    B --> B2[Filtrar por categoria]
    B --> B3[Busca por nome]
    B --> C[Acoes]
    C --> C1[Criar evento]
    C --> C2[Editar evento]
    C --> C3[Excluir evento]
    C --> C4[Alterar status]
    C --> C5[Duplicar evento]

    C1 --> D[Formulario de evento]
    D --> D1[Dados basicos: nome, descricao, categoria]
    D --> D2[Datas: inicio, fim]
    D --> D3[Imagem de capa: upload]
    D --> D4[Capacidade e local]
    D --> D5[Matterport URL]
    D --> D6[Tipo: presencial / online / hibrido]
    D --> D7[Tipos de ingresso: nome, preco, qtd]

    C3 --> E{Tem compras?}
    E -->|Sim| F[Bloqueia exclusao - 422]
    E -->|Nao| G[Exclui evento + ticket_types]

    C4 --> H[Maquina de estados]
    H --> H1D[draft] -->|Publicar| H2P[published]
    H2P -->|Iniciar| H3L[live]
    H3L -->|Encerrar| H4E[ended]
    H2P -->|Voltar rascunho| H1D
```

**Sub-fluxos:**
- Upload de imagem de capa (armazenamento local ou S3)
- Gerenciamento de tipos de ingresso (CRUD inline no form do evento)
- Duplicar evento (copia dados + ticket_types, gera novo slug, status draft)
- Tipo de evento: presencial, online, hibrido (afeta check-in e acesso)

---

## 3. Gestao de Usuarios

```mermaid
flowchart TD
    A[/admin/users] --> B[Listagem com filtros]
    B --> B1[Filtrar por role]
    B --> B2[Filtrar por status: ativo/bloqueado]
    B --> B3[Busca por nome/email/CPF]
    B --> C[Acoes]
    C --> C1[Ver perfil completo]
    C --> C2[Editar dados]
    C --> C3[Alterar role]
    C --> C4[Bloquear/Desbloquear]
    C --> C5[Resetar senha]

    C1 --> D[Perfil do usuario]
    D --> D1[Dados pessoais]
    D --> D2[Historico de compras]
    D --> D3[Ingressos]
    D --> D4[Log de acoes]

    C4 --> E[Bloquear usuario]
    E --> E1[Revoga tokens ativos]
    E --> E2[Impede novo login]
```

**Regras:**
- Admin nao pode bloquear a si mesmo
- Alterar role requer confirmacao
- Bloqueio revoga sessoes ativas imediatamente
- Campo `status` no User: active, blocked

---

## 4. Gestao de Roles e Permissoes

```mermaid
flowchart TD
    A[/admin/roles] --> B[Listagem de roles]
    B --> C[Acoes]
    C --> C1[Criar role]
    C --> C2[Editar role]
    C --> C3[Excluir role]

    C1 --> D[Formulario de role]
    D --> D1[Nome da role]
    D --> D2[Descricao]
    D --> D3[Permissoes granulares]

    D3 --> P1[Eventos: ver/criar/editar/excluir/publicar]
    D3 --> P2[Usuarios: ver/editar/bloquear/alterar-role]
    D3 --> P3[Compras: ver/reembolsar]
    D3 --> P4[Ingressos: ver/check-in]
    D3 --> P5[Cupons: ver/criar/editar/excluir]
    D3 --> P6[Relatorios: ver/exportar]
    D3 --> P7[Configuracoes: ver/editar]
    D3 --> P8[Notificacoes: enviar]

    C3 --> E{Role em uso?}
    E -->|Sim| F[Bloqueia - reatribuir usuarios primeiro]
    E -->|Nao| G[Exclui role]
```

**Modelo de dados:**
- Tabela `roles`: id, name, slug, description, is_system (protege admin/user)
- Tabela `permissions`: id, name, slug, group
- Tabela `role_permission`: role_id, permission_id
- User.role migra de string para `role_id` (FK para roles)

**Roles iniciais (seed):**
- `admin` (todas permissoes, is_system=true, nao pode excluir)
- `organizador` (eventos proprios + ver compras/ingressos dos seus eventos)
- `moderador` (ver usuarios + check-in)
- `user` (sem acesso admin, is_system=true)

---

## 5. Gestao de Compras

```mermaid
flowchart TD
    A[/admin/purchases] --> B[Listagem com filtros]
    B --> B1[Filtrar por status: pending/paid/refunded/partial_refund]
    B --> B2[Filtrar por evento]
    B --> B3[Filtrar por periodo]
    B --> B4[Busca por usuario/codigo]
    B --> C[Acoes]
    C --> C1[Ver detalhes da compra]
    C --> C2[Reembolso total]
    C --> C3[Reembolso parcial]

    C1 --> D[Detalhes]
    D --> D1[Dados do comprador]
    D --> D2[Evento e ingressos]
    D --> D3[Valor, metodo, data]
    D --> D4[Historico de reembolsos]

    C2 --> E[Reembolso total]
    E --> E1[Muda status para refunded]
    E --> E2[Cancela todos ingressos]
    E --> E3[Devolve qtd ao ticket_type]
    E --> E4[Notifica usuario]

    C3 --> F[Reembolso parcial]
    F --> F1[Seleciona ingressos para reembolsar]
    F --> F2[Calcula valor proporcional]
    F --> F3[Muda status para partial_refund]
    F --> F4[Cancela ingressos selecionados]
    F --> F5[Devolve qtd ao ticket_type]
    F --> F6[Notifica usuario]
```

**Modelo de dados (novo):**
- Tabela `refunds`: id, purchase_id, amount, reason, refunded_by, created_at
- Purchase.status ganha valor `partial_refund`
- Ticket ganha campo `status`: active, cancelled, used

---

## 6. Ingressos e Check-in

```mermaid
flowchart TD
    A[/admin/checkin] --> B{Tipo de evento}
    B -->|Presencial| C[Check-in presencial]
    B -->|Online| D[Check-in online automatico]
    B -->|Hibrido| E[Ambos]

    C --> C1[Selecionar evento]
    C1 --> C2[Tela de check-in]
    C2 --> C3[Ler QR Code via camera]
    C2 --> C4[Digitar codigo manual]
    C3 --> C5{Ingresso valido?}
    C4 --> C5
    C5 -->|Sim + nao usado| C6[Marca used_at = now]
    C5 -->|Ja usado| C7[Alerta: ja utilizado]
    C5 -->|Invalido/cancelado| C8[Alerta: invalido]
    C6 --> C9[Exibe dados do portador]

    D --> D1[Usuario acessa tour/stream]
    D1 --> D2[Sistema verifica compra valida]
    D2 --> D3[Marca presenca automatica]
    D3 --> D4[Admin ve log de acessos]

    A --> F[/admin/tickets]
    F --> F1[Listagem de ingressos por evento]
    F1 --> F2[Filtrar: ativos/usados/cancelados]
    F1 --> F3[Exportar lista de presenca]
```

**Detalhes:**
- QR Code contem o `code` do ticket (gerado no checkout)
- Tela de check-in com camera do device (mobile-friendly)
- Contadores em tempo real: total, presentes, ausentes
- Evento online: `used_at` preenchido ao acessar o conteudo

---

## 7. Cupons de Desconto

```mermaid
flowchart TD
    A[/admin/coupons] --> B[Listagem de cupons]
    B --> B1[Filtrar: ativos/expirados/esgotados]
    B --> C[Acoes]
    C --> C1[Criar cupom]
    C --> C2[Editar cupom]
    C --> C3[Desativar cupom]
    C --> C4[Ver uso]

    C1 --> D[Formulario de cupom]
    D --> D1[Codigo do cupom]
    D --> D2[Tipo: percentual ou valor fixo]
    D --> D3[Valor do desconto]
    D --> D4[Valor minimo do pedido]
    D --> D5[Limite total de usos]
    D --> D6[Limite por usuario]
    D --> D7[Data inicio e fim validade]
    D --> D8[Eventos aplicaveis: todos ou especificos]
    D --> D9[Ticket types aplicaveis: todos ou especificos]

    C4 --> E[Historico de uso]
    E --> E1[Quem usou]
    E --> E2[Quando]
    E --> E3[Valor descontado]
```

**Modelo de dados:**
- Tabela `coupons`: id, code (unique), type (percentage/fixed), value, min_order_value, max_uses, max_uses_per_user, starts_at, ends_at, is_active, created_by
- Tabela `coupon_event`: coupon_id, event_id (escopo de eventos)
- Tabela `coupon_usages`: id, coupon_id, user_id, purchase_id, discount_amount, created_at
- Purchase ganha campo `coupon_id` e `discount_amount`

**Validacao no checkout:**
- Cupom existe e is_active
- Dentro do periodo de validade
- Nao excedeu max_uses total
- Nao excedeu max_uses_per_user para o usuario
- Evento esta no escopo do cupom
- Pedido atinge min_order_value

---

## 8. Relatorios e Exportacao

```mermaid
flowchart TD
    A[/admin/reports] --> B[Tipos de relatorio]
    B --> B1[Vendas por evento]
    B --> B2[Vendas por periodo]
    B --> B3[Receita por categoria]
    B --> B4[Check-ins por evento]
    B --> B5[Uso de cupons]
    B --> B6[Usuarios cadastrados por periodo]

    B1 --> C[Parametros]
    C --> C1[Selecionar evento ou todos]
    C --> C2[Periodo: de/ate]
    C --> C3[Agrupar por: dia/semana/mes]

    C --> D[Saida]
    D --> D1[Tabela na tela com totais]
    D --> D2[Grafico]
    D --> D3[Exportar CSV]
    D --> D4[Exportar PDF]
```

**Relatorios disponiveis:**
- Vendas: qtd ingressos, receita, por evento/periodo/categoria
- Check-in: presentes vs ausentes, taxa de comparecimento
- Cupons: usos, valor total descontado, cupons mais usados
- Usuarios: novos cadastros, usuarios ativos
- Exportacao: CSV para dados tabulares, PDF para relatorios formatados

---

## 9. Configuracoes do Sistema

```mermaid
flowchart TD
    A[/admin/settings] --> B[Secoes]
    B --> B1[Geral]
    B --> B2[Pagamento]
    B --> B3[Email]
    B --> B4[Termos e politicas]
    B --> B5[Integracoes]
    B --> B6[Taxas]

    B1 --> G1[Nome do site]
    B1 --> G2[Logo]
    B1 --> G3[Descricao]
    B1 --> G4[Dados de contato]

    B2 --> P1[Metodos ativos: pix/card]
    B2 --> P2[Gateway de pagamento]

    B3 --> E1[Remetente padrao]
    B3 --> E2[Templates de email]
    B3 --> E3[Config SMTP / provider]

    B4 --> T1[Termos de uso]
    B4 --> T2[Politica de privacidade]
    B4 --> T3[Politica de reembolso]

    B5 --> I1[Matterport API]
    B5 --> I2[Analytics]

    B6 --> TX1[Taxa da plataforma por ingresso]
    B6 --> TX2[Taxa percentual sobre venda]
```

**Modelo de dados:**
- Tabela `settings`: id, key, value, group, type (string/text/boolean/number/json)
- Tabela `email_templates`: id, slug, subject, body (blade/html), variables

---

## 10. Notificacoes e Comunicacao

```mermaid
flowchart TD
    A[/admin/notifications] --> B[Funcionalidades]
    B --> B1[Enviar comunicado]
    B --> B2[Notificacoes automaticas]
    B --> B3[Historico de envios]

    B1 --> C[Enviar comunicado]
    C --> C1[Selecionar destinatarios]
    C1 --> C1a[Todos usuarios]
    C1 --> C1b[Compradores de evento X]
    C1 --> C1c[Usuarios com role X]
    C --> C2[Canal: email / in-app / push]
    C --> C3[Titulo e mensagem]
    C --> C4[Agendar ou enviar agora]

    B2 --> D[Triggers automaticos]
    D --> D1[Compra confirmada - email + in-app]
    D --> D2[Reembolso processado - email + in-app]
    D --> D3[Evento proximo - lembrete 24h - email + push]
    D --> D4[Check-in realizado - in-app]
    D --> D5[Evento cancelado - email + push]

    B3 --> E[Historico]
    E --> E1[Log de envios com status]
    E --> E2[Filtrar por tipo/canal/data]
```

**Modelo de dados:**
- Tabela `notifications`: id, user_id, type, title, body, data (json), channel (email/in_app/push), read_at, sent_at
- Tabela `notification_templates`: id, event_type, channel, subject, body
- Jobs/Queues para envio assincrono de emails e push

---

## Fluxo Completo de Permissoes

```mermaid
flowchart TD
    A[Request chega] --> B[Middleware auth:sanctum]
    B --> C{Token valido?}
    C -->|Nao| D[401 Unauthorized]
    C -->|Sim| E{Usuario bloqueado?}
    E -->|Sim| F[403 Blocked]
    E -->|Nao| G[Middleware checkPermission]
    G --> H{Role tem permissao?}
    H -->|Nao| I[403 Forbidden]
    H -->|Sim| J[Controller executa]
```

---

## Navegacao Admin (Sidebar)

```
/admin                    Dashboard
/admin/events             Eventos
/admin/events/new         Novo evento
/admin/events/:id/edit    Editar evento
/admin/users              Usuarios
/admin/roles              Roles e permissoes
/admin/purchases          Compras
/admin/purchases/:id      Detalhe da compra
/admin/checkin            Check-in
/admin/checkin/:eventId   Check-in de evento
/admin/tickets            Ingressos
/admin/coupons            Cupons
/admin/coupons/new        Novo cupom
/admin/coupons/:id/edit   Editar cupom
/admin/reports            Relatorios
/admin/settings           Configuracoes
/admin/notifications      Notificacoes
/admin/notifications/new  Novo comunicado
```

---

## Resumo de Novos Models/Tabelas

| Tabela | Objetivo |
|--------|----------|
| roles | Roles dinamicas do sistema |
| permissions | Permissoes granulares |
| role_permission | Pivot role-permissao |
| refunds | Historico de reembolsos |
| coupons | Cupons de desconto |
| coupon_event | Escopo de cupom por evento |
| coupon_usages | Historico de uso de cupons |
| settings | Configuracoes chave-valor |
| email_templates | Templates de email |
| notifications | Notificacoes para usuarios |
| notification_templates | Templates de notificacao automatica |

## Alteracoes em Models Existentes

- **User**: `role` string migra para `role_id` FK, novo campo `status` (active/blocked)
- **Purchase**: novos campos `coupon_id`, `discount_amount`
- **Ticket**: novo campo `status` (active/cancelled/used)
- **Event**: novo campo `type` (presencial/online/hibrido)
