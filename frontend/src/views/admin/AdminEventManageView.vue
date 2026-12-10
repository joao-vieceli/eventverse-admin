<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { admin } from '../../api/client'
import type { AdminEventManage } from '../../api/client'

const route = useRoute()
const router = useRouter()

const data = ref<AdminEventManage | null>(null)
const loading = ref(true)
const error = ref('')

const eventId = computed(() => Number(route.params.id))

const checkInRate = computed(() => {
  if (!data.value?.metrics.tickets_sold) return '0%'
  const rate = (data.value.metrics.tickets_checked_in / data.value.metrics.tickets_sold) * 100
  return `${Math.round(rate)}%`
})

onMounted(load)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await admin.events.manage(eventId.value)
    data.value = (res as { data?: AdminEventManage }).data ?? null
    if (!data.value) error.value = 'Evento não encontrado.'
  } catch (err: unknown) {
    const e = err as { status?: number; message?: string }
    if (e.status === 404) error.value = 'Evento não encontrado.'
    else if (e.status === 401) error.value = 'Sessão expirada. Faça login novamente.'
    else error.value = e.message || 'Não foi possível carregar o painel do evento.'
  } finally {
    loading.value = false
  }
}

function formatMoney(value: number) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}

function formatDate(iso: string) {
  return new Date(iso).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function formatDateShort(iso: string) {
  return new Date(iso).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

function statusLabel(s: string) {
  const map: Record<string, string> = {
    draft: 'Rascunho',
    published: 'Publicado',
    live: 'Ao vivo',
    ended: 'Encerrado',
    pending: 'Pendente',
    paid: 'Pago',
    cancelled: 'Cancelado',
  }
  return map[s] || s
}

function categoryLabel(cat: string) {
  const map: Record<string, string> = {
    show: 'Show · Festival',
    corporativo: 'Corporativo',
    conferencia: 'Conferência',
  }
  return map[cat] || cat
}

function paymentLabel(s: string) {
  const map: Record<string, string> = { pix: 'PIX', card: 'Cartão' }
  return map[s] || s
}

function goEdit() {
  router.push({ name: 'admin-event-edit', params: { id: String(eventId.value) } })
}

function goCheckIn() {
  router.push({ name: 'admin-check-in', query: { event_id: String(eventId.value) } })
}

function goFinance() {
  router.push({ name: 'admin-event-finance', params: { id: String(eventId.value) } })
}

function goBack() {
  router.push({ name: 'admin-events' })
}
</script>

<template>
  <div class="erp-page">
    <div v-if="loading" class="admin-loading">Carregando painel do evento...</div>
    <div v-else-if="error" class="admin-error">{{ error }}</div>

    <template v-else-if="data">
      <div class="admin-header">
        <div class="header-copy">
          <button type="button" class="back-link" @click="goBack">← Eventos</button>
          <div class="title-row">
            <h1 class="page-title">{{ data.event.name }}</h1>
            <span class="status-badge" :class="'status-' + data.event.status">
              {{ statusLabel(data.event.status) }}
            </span>
          </div>
          <p class="page-meta">
            {{ categoryLabel(data.event.category) }}
            <span class="dot">·</span>
            {{ formatDateShort(data.event.starts_at) }} — {{ formatDateShort(data.event.ends_at) }}
            <span class="dot">·</span>
            Capacidade {{ data.event.capacity.toLocaleString('pt-BR') }}
          </p>
        </div>
        <div class="header-actions">
          <button type="button" class="btn-ghost" @click="goFinance">Financeiro</button>
          <button type="button" class="btn-ghost" @click="goCheckIn">Check-in</button>
          <button type="button" class="btn-primary" @click="goEdit">Editar</button>
        </div>
      </div>

      <div class="metrics">
        <div class="metric">
          <span class="metric-label">Receita paga</span>
          <span class="metric-value">{{ formatMoney(data.metrics.revenue_paid) }}</span>
        </div>
        <div class="metric">
          <span class="metric-label">Ingressos vendidos</span>
          <span class="metric-value">{{ data.metrics.tickets_sold }}</span>
          <span class="metric-hint">{{ data.metrics.tickets_checked_in }} check-ins · {{ checkInRate }}</span>
        </div>
        <div class="metric">
          <span class="metric-label">Compras pagas</span>
          <span class="metric-value">{{ data.metrics.purchases_paid }}</span>
          <span class="metric-hint">{{ data.metrics.purchases_pending }} pendentes</span>
        </div>
        <div class="metric">
          <span class="metric-label">Total de pedidos</span>
          <span class="metric-value">{{ data.metrics.purchases_total }}</span>
        </div>
      </div>

      <section class="panel">
        <div class="panel-head">
          <h2 class="panel-title">Tipos de ingresso</h2>
        </div>
        <div v-if="data.ticket_types.length === 0" class="admin-empty compact">Nenhum tipo cadastrado.</div>
        <div v-else class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Tipo</th>
                <th>Preço</th>
                <th>Estoque</th>
                <th>Vendidos</th>
                <th>Restantes</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="tt in data.ticket_types" :key="tt.id">
                <td><strong class="cell-strong">{{ tt.name }}</strong></td>
                <td>{{ formatMoney(tt.price) }}</td>
                <td>{{ tt.quantity_available }}</td>
                <td>{{ tt.sold_count }}</td>
                <td>{{ Math.max(0, tt.quantity_available - tt.sold_count) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="panel">
        <div class="panel-head">
          <h2 class="panel-title">Compras</h2>
          <div class="panel-actions">
            <span class="panel-count">{{ data.purchases.length }}</span>
            <button type="button" class="link-btn" @click="goFinance">Ver financeiro</button>
          </div>
        </div>
        <div v-if="data.purchases.length === 0" class="admin-empty compact">Nenhuma compra neste evento.</div>
        <div v-else class="admin-table-wrap scroll-x">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Valor</th>
                <th>Qtd</th>
                <th>Pagamento</th>
                <th>Status</th>
                <th>Data</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in data.purchases" :key="p.id">
                <td class="mono">#{{ p.id }}</td>
                <td>
                  <strong class="ev-name">{{ p.user.name }}</strong>
                  <span class="ev-slug">{{ p.user.email }}</span>
                </td>
                <td>{{ formatMoney(p.total_amount) }}</td>
                <td>{{ p.tickets_count }}</td>
                <td>{{ paymentLabel(p.payment_method) }}</td>
                <td>
                  <span class="status-badge" :class="'status-' + p.status">{{ statusLabel(p.status) }}</span>
                </td>
                <td class="nowrap">{{ formatDate(p.created_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>

<style scoped>
.erp-page {
  max-width: 100%;
}

.admin-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 28px;
  flex-wrap: wrap;
}

.header-copy {
  min-width: 0;
  flex: 1;
}

.back-link {
  display: inline-flex;
  align-items: center;
  margin: 0 0 10px;
  padding: 0;
  border: none;
  background: none;
  color: var(--text-muted);
  font: inherit;
  font-size: 0.85rem;
  font-weight: 500;
  cursor: pointer;
}

.back-link:hover {
  color: var(--accent);
}

.title-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 8px;
}

.page-title {
  margin: 0;
  font-family: 'Syne', sans-serif;
  font-size: clamp(1.35rem, 2.5vw, 1.75rem);
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--text);
  line-height: 1.2;
}

.page-meta {
  margin: 0;
  color: var(--text-muted);
  font-size: 0.9rem;
  line-height: 1.5;
}

.dot {
  margin: 0 0.35rem;
  opacity: 0.6;
}

.header-actions {
  display: flex;
  gap: 10px;
  flex-shrink: 0;
  align-items: center;
}

.metrics {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1px;
  background: var(--border);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
  margin-bottom: 28px;
}

.metric {
  background: var(--surface);
  padding: 20px 22px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-height: 110px;
}

.metric-label {
  font-size: 0.72rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--text-muted);
}

.metric-value {
  font-family: 'Syne', sans-serif;
  font-size: 1.55rem;
  font-weight: 800;
  color: var(--text);
  letter-spacing: -0.02em;
  line-height: 1.15;
}

.metric-hint {
  font-size: 0.78rem;
  color: var(--text-muted);
  margin-top: auto;
}

.panel {
  margin-bottom: 28px;
}

.panel-head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
}

.panel-actions {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-left: auto;
}

.link-btn {
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
}

.panel-title {
  margin: 0;
  font-family: 'Syne', sans-serif;
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--text);
}

.panel-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 24px;
  height: 24px;
  padding: 0 8px;
  border-radius: 999px;
  background: rgba(108, 99, 255, 0.15);
  color: var(--accent);
  font-size: 0.75rem;
  font-weight: 700;
}

.admin-loading,
.admin-error,
.admin-empty {
  color: var(--text-muted);
  padding: 2rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
}

.admin-empty.compact {
  padding: 1.25rem 1.5rem;
}

.admin-error {
  color: var(--accent2);
}

.admin-table-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
}

.admin-table-wrap.scroll-x {
  overflow-x: auto;
}

.admin-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 640px;
}

.admin-table th,
.admin-table td {
  padding: 14px 20px;
  text-align: left;
  border-bottom: 1px solid var(--border);
  vertical-align: middle;
}

.admin-table th {
  font-family: 'Syne', sans-serif;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--text-muted);
  background: var(--surface2);
  white-space: nowrap;
}

.admin-table tbody tr:hover {
  background: rgba(108, 99, 255, 0.04);
}

.admin-table tbody tr:last-child td {
  border-bottom: none;
}

.cell-strong,
.ev-name {
  display: block;
  font-family: 'Syne', sans-serif;
  font-size: 0.95rem;
  color: var(--text);
}

.ev-slug {
  display: block;
  font-size: 0.78rem;
  color: var(--text-muted);
  margin-top: 2px;
}

.mono {
  font-variant-numeric: tabular-nums;
  color: var(--text-muted);
}

.nowrap {
  white-space: nowrap;
}

.status-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 100px;
  font-size: 0.78rem;
  font-weight: 600;
  white-space: nowrap;
}

.status-draft { background: rgba(123, 138, 184, 0.2); color: var(--text-muted); }
.status-published { background: rgba(0, 229, 195, 0.15); color: var(--accent3); }
.status-live { background: rgba(255, 79, 163, 0.2); color: var(--accent2); }
.status-ended { background: rgba(123, 138, 184, 0.15); color: var(--text-muted); }
.status-pending { background: rgba(255, 180, 0, 0.2); color: #ffb400; }
.status-paid { background: rgba(0, 229, 195, 0.15); color: var(--accent3); }
.status-cancelled { background: rgba(123, 138, 184, 0.2); color: var(--text-muted); }

@media (max-width: 960px) {
  .metrics {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .admin-header {
    flex-direction: column;
    align-items: stretch;
  }

  .header-actions {
    width: 100%;
  }

  .header-actions .btn-ghost,
  .header-actions .btn-primary {
    flex: 1;
  }

  .metrics {
    grid-template-columns: 1fr;
  }

  .metric {
    min-height: auto;
  }
}
</style>
