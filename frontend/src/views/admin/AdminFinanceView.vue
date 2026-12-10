<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { admin } from '../../api/client'
import type { AdminFinanceSummary, AdminPurchase, AdminPurchaseDetail } from '../../api/client'

const route = useRoute()
const router = useRouter()

const summary = ref<AdminFinanceSummary | null>(null)
const movements = ref<AdminPurchase[]>([])
const loading = ref(true)
const error = ref('')
const exporting = ref(false)

const from = ref('')
const to = ref('')
const status = ref('')

const detailOpen = ref(false)
const detailLoading = ref(false)
const detail = ref<AdminPurchaseDetail | null>(null)
const refundReason = ref('')
const refunding = ref(false)
const refundError = ref('')

const eventId = computed(() => {
  const raw = route.params.id ?? route.query.event_id
  if (raw === undefined || raw === null || raw === '') return undefined
  const n = Number(raw)
  return Number.isFinite(n) ? n : undefined
})

const isEventScope = computed(() => eventId.value !== undefined)

const pageTitle = computed(() =>
  isEventScope.value
    ? summary.value?.event?.name
      ? `Financeiro · ${summary.value.event.name}`
      : 'Financeiro do evento'
    : 'Financeiro da plataforma'
)

const filters = computed(() => ({
  event_id: eventId.value,
  from: from.value || undefined,
  to: to.value || undefined,
  status: status.value || undefined,
}))

watch(
  () => [route.params.id, route.query.event_id],
  () => load(),
)

onMounted(load)

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [sumRes, movRes] = await Promise.all([
      admin.finance.summary(filters.value),
      admin.finance.movements(filters.value),
    ])
    summary.value = (sumRes as { data?: AdminFinanceSummary }).data ?? null
    movements.value = (movRes as { data?: AdminPurchase[] }).data ?? []
  } catch (err: unknown) {
    const e = err as { message?: string; status?: number }
    if (e.status === 404) error.value = 'Evento não encontrado.'
    else error.value = e.message || 'Não foi possível carregar o financeiro.'
    summary.value = null
    movements.value = []
  } finally {
    loading.value = false
  }
}

async function exportCsv() {
  exporting.value = true
  try {
    await admin.finance.export(filters.value)
  } catch {
    error.value = 'Falha ao exportar CSV.'
  } finally {
    exporting.value = false
  }
}

async function openDetail(id: number) {
  detailOpen.value = true
  detailLoading.value = true
  detail.value = null
  refundReason.value = ''
  refundError.value = ''
  try {
    const res = await admin.purchases.get(id)
    detail.value = (res as { data?: AdminPurchaseDetail }).data ?? null
  } catch {
    refundError.value = 'Não foi possível carregar a compra.'
  } finally {
    detailLoading.value = false
  }
}

function closeDetail() {
  detailOpen.value = false
  detail.value = null
}

async function confirmRefund() {
  if (!detail.value || detail.value.status !== 'paid') return
  if (!window.confirm(`Reembolsar a compra #${detail.value.id}? Os ingressos serão cancelados.`)) return

  refunding.value = true
  refundError.value = ''
  try {
    await admin.purchases.refund(detail.value.id, { reason: refundReason.value || undefined })
    await load()
    await openDetail(detail.value.id)
  } catch (err: unknown) {
    const e = err as { message?: string }
    refundError.value = e.message || 'Não foi possível reembolsar.'
  } finally {
    refunding.value = false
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

function purchaseEventsLabel(p: AdminPurchase | AdminPurchaseDetail) {
  if (p.events?.length) return p.events.map(e => e.name).join(' + ')
  return p.event?.name ?? '—'
}

function statusLabel(s: string) {
  const map: Record<string, string> = {
    pending: 'Pendente',
    paid: 'Pago',
    refunded: 'Reembolsado',
    cancelled: 'Cancelado',
  }
  return map[s] || s
}

function paymentLabel(s: string) {
  const map: Record<string, string> = { pix: 'PIX', card: 'Cartão' }
  return map[s] || s
}

function goBack() {
  if (isEventScope.value && eventId.value) {
    router.push({ name: 'admin-event-manage', params: { id: String(eventId.value) } })
  } else {
    router.push({ name: 'admin-dashboard' })
  }
}
</script>

<template>
  <div class="erp-page">
    <div class="admin-header">
      <div class="header-copy">
        <button v-if="isEventScope" type="button" class="back-link" @click="goBack">← Voltar ao evento</button>
        <h1 class="page-title">{{ pageTitle }}</h1>
        <p class="page-desc">
          {{ isEventScope
            ? 'Extrato e indicadores financeiros deste evento.'
            : 'Controle financeiro de toda a plataforma — vendas, pendências e reembolsos.' }}
        </p>
      </div>
      <div class="header-actions">
        <button type="button" class="btn-ghost" :disabled="exporting || loading" @click="exportCsv">
          {{ exporting ? 'Exportando...' : 'Exportar CSV' }}
        </button>
      </div>
    </div>

    <div class="filters">
      <label class="filter">
        <span>De</span>
        <input v-model="from" type="date" class="form-input" @change="load" />
      </label>
      <label class="filter">
        <span>Até</span>
        <input v-model="to" type="date" class="form-input" @change="load" />
      </label>
      <label class="filter">
        <span>Status</span>
        <select v-model="status" class="form-input" @change="load">
          <option value="">Todos</option>
          <option value="paid">Pago</option>
          <option value="pending">Pendente</option>
          <option value="refunded">Reembolsado</option>
        </select>
      </label>
    </div>

    <div v-if="loading" class="admin-loading">Carregando financeiro...</div>
    <div v-else-if="error" class="admin-error">{{ error }}</div>

    <template v-else-if="summary">
      <div class="metrics">
        <div class="metric">
          <span class="metric-label">Receita paga</span>
          <span class="metric-value">{{ formatMoney(summary.revenue.paid_total) }}</span>
          <span class="metric-hint">{{ summary.purchases.paid }} compras</span>
        </div>
        <div class="metric">
          <span class="metric-label">Pendente</span>
          <span class="metric-value">{{ formatMoney(summary.revenue.pending_total) }}</span>
          <span class="metric-hint">{{ summary.purchases.pending }} pedidos</span>
        </div>
        <div class="metric">
          <span class="metric-label">Reembolsado</span>
          <span class="metric-value">{{ formatMoney(summary.revenue.refunded_total) }}</span>
          <span class="metric-hint">{{ summary.purchases.refunded }} pedidos</span>
        </div>
        <div class="metric">
          <span class="metric-label">PIX</span>
          <span class="metric-value">{{ formatMoney(summary.by_payment_method.pix.amount) }}</span>
          <span class="metric-hint">{{ summary.by_payment_method.pix.count }} pagos</span>
        </div>
        <div class="metric">
          <span class="metric-label">Cartão</span>
          <span class="metric-value">{{ formatMoney(summary.by_payment_method.card.amount) }}</span>
          <span class="metric-hint">{{ summary.by_payment_method.card.count }} pagos</span>
        </div>
      </div>

      <section class="panel">
        <div class="panel-head">
          <h2 class="panel-title">Movimentações</h2>
          <span class="panel-count">{{ movements.length }}</span>
        </div>
        <div v-if="movements.length === 0" class="admin-empty compact">Nenhuma movimentação no período.</div>
        <div v-else class="admin-table-wrap scroll-x">
          <table class="admin-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th v-if="!isEventScope">Evento</th>
                <th>Valor</th>
                <th>Método</th>
                <th>Status</th>
                <th>Data</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="m in movements" :key="m.id">
                <td class="mono">#{{ m.id }}</td>
                <td>
                  <strong class="ev-name">{{ m.user.name }}</strong>
                  <span class="ev-slug">{{ m.user.email }}</span>
                </td>
                <td v-if="!isEventScope">{{ purchaseEventsLabel(m) }}</td>
                <td>{{ formatMoney(m.total_amount) }}</td>
                <td>{{ paymentLabel(m.payment_method) }}</td>
                <td>
                  <span class="status-badge" :class="'status-' + m.status">{{ statusLabel(m.status) }}</span>
                </td>
                <td class="nowrap">{{ formatDate(m.created_at) }}</td>
                <td>
                  <button type="button" class="link-btn" @click="openDetail(m.id)">Detalhe</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>

    <div v-if="detailOpen" class="drawer-backdrop" @click.self="closeDetail">
      <aside class="drawer">
        <div class="drawer-head">
          <h2>Compra #{{ detail?.id ?? '…' }}</h2>
          <button type="button" class="btn-ghost" @click="closeDetail">Fechar</button>
        </div>
        <div v-if="detailLoading" class="admin-loading">Carregando...</div>
        <template v-else-if="detail">
          <div class="detail-grid">
            <div>
              <span class="label">Cliente</span>
              <strong>{{ detail.user.name }}</strong>
              <span class="muted">{{ detail.user.email }}</span>
            </div>
            <div>
              <span class="label">Evento</span>
              <strong>{{ purchaseEventsLabel(detail) }}</strong>
            </div>
            <div>
              <span class="label">Valor</span>
              <strong>{{ formatMoney(detail.total_amount) }}</strong>
            </div>
            <div>
              <span class="label">Status</span>
              <span class="status-badge" :class="'status-' + detail.status">{{ statusLabel(detail.status) }}</span>
            </div>
            <div>
              <span class="label">Pagamento</span>
              <strong>{{ paymentLabel(detail.payment_method) }}</strong>
            </div>
            <div>
              <span class="label">Criado em</span>
              <strong>{{ formatDate(detail.created_at) }}</strong>
            </div>
            <div v-if="detail.refunded_at">
              <span class="label">Reembolsado em</span>
              <strong>{{ formatDate(detail.refunded_at) }}</strong>
              <span v-if="detail.refund_reason" class="muted">{{ detail.refund_reason }}</span>
            </div>
          </div>

          <h3 class="subhead">Ingressos</h3>
          <div class="admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Código</th>
                  <th>Titular</th>
                  <th>Tipo</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="t in detail.tickets" :key="t.id">
                  <td class="mono">{{ t.code }}</td>
                  <td>{{ t.holder_name }}</td>
                  <td>{{ t.ticket_type || '—' }}</td>
                  <td>
                    <span v-if="t.cancelled_at">Cancelado</span>
                    <span v-else-if="t.used_at">Usado</span>
                    <span v-else>Ativo</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="detail.status === 'paid'" class="refund-box">
            <h3 class="subhead">Reembolso total</h3>
            <label class="filter full">
              <span>Motivo (opcional)</span>
              <input v-model="refundReason" type="text" class="form-input" maxlength="500" placeholder="Ex.: solicitação do cliente" />
            </label>
            <p v-if="refundError" class="admin-error inline">{{ refundError }}</p>
            <button type="button" class="btn-danger" :disabled="refunding" @click="confirmRefund">
              {{ refunding ? 'Reembolsando...' : 'Reembolsar compra' }}
            </button>
          </div>
        </template>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.erp-page { max-width: 100%; }

.admin-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.header-copy { min-width: 0; flex: 1; }

.back-link {
  display: inline-flex;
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
.back-link:hover { color: var(--accent); }

.page-title {
  margin: 0 0 6px;
  font-family: 'Syne', sans-serif;
  font-size: clamp(1.35rem, 2.5vw, 1.75rem);
  font-weight: 800;
  letter-spacing: -0.02em;
}

.page-desc {
  margin: 0;
  color: var(--text-muted);
  font-size: 0.92rem;
}

.header-actions { display: flex; gap: 10px; flex-wrap: wrap; }

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 22px;
}

.filter {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 0.78rem;
  color: var(--text-muted);
  min-width: 140px;
}
.filter.full { width: 100%; }

.form-input {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  padding: 8px 10px;
  font: inherit;
}

.metrics {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 12px;
  margin-bottom: 24px;
}

.metric {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  text-align: left;
}

.metric-label { font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; }
.metric-value { font-family: 'Syne', sans-serif; font-size: 1.35rem; font-weight: 700; }
.metric-hint { font-size: 0.78rem; color: var(--text-muted); }

.panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  overflow: hidden;
}

.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px;
  border-bottom: 1px solid var(--border);
}

.panel-title { margin: 0; font-size: 1rem; font-weight: 700; }
.panel-count { font-size: 0.8rem; color: var(--text-muted); }

.admin-table-wrap { overflow-x: auto; }
.admin-table-wrap.scroll-x { overflow-x: auto; }
.admin-table { width: 100%; border-collapse: collapse; min-width: 720px; }
.admin-table th, .admin-table td {
  padding: 12px 14px;
  border-bottom: 1px solid var(--border);
  text-align: left;
  font-size: 0.88rem;
  vertical-align: top;
}
.admin-table th {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--text-muted);
  font-weight: 600;
}

.ev-name { display: block; }
.ev-slug { display: block; font-size: 0.78rem; color: var(--text-muted); }
.mono { font-family: ui-monospace, monospace; font-size: 0.85rem; }
.nowrap { white-space: nowrap; }

.link-btn {
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
}

.status-badge {
  display: inline-flex;
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 600;
  border: 1px solid var(--border);
}
.status-paid { color: #6ee7b7; border-color: rgba(110, 231, 183, 0.35); }
.status-pending { color: #fbbf24; border-color: rgba(251, 191, 36, 0.35); }
.status-refunded { color: #fca5a5; border-color: rgba(252, 165, 165, 0.35); }

.admin-loading, .admin-empty, .admin-error {
  padding: 24px 8px;
  color: var(--text-muted);
}
.admin-empty.compact { padding: 20px 16px; }
.admin-error { color: #fca5a5; }
.admin-error.inline { padding: 0; margin: 0 0 10px; }

.drawer-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.55);
  z-index: 40;
  display: flex;
  justify-content: flex-end;
}

.drawer {
  width: min(480px, 100%);
  height: 100%;
  background: var(--bg2);
  border-left: 1px solid var(--border);
  padding: 20px;
  overflow-y: auto;
}

.drawer-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 18px;
}
.drawer-head h2 { margin: 0; font-size: 1.15rem; }

.detail-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-bottom: 20px;
}
.detail-grid .label {
  display: block;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--text-muted);
  margin-bottom: 4px;
}
.detail-grid strong { display: block; }
.muted { display: block; font-size: 0.8rem; color: var(--text-muted); margin-top: 2px; }

.subhead { margin: 0 0 10px; font-size: 0.95rem; }

.refund-box {
  margin-top: 20px;
  padding-top: 16px;
  border-top: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.btn-danger {
  align-self: flex-start;
  background: rgba(239, 68, 68, 0.15);
  color: #fca5a5;
  border: 1px solid rgba(239, 68, 68, 0.35);
  border-radius: 8px;
  padding: 10px 14px;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}
.btn-danger:disabled { opacity: 0.6; cursor: not-allowed; }

@media (max-width: 640px) {
  .detail-grid { grid-template-columns: 1fr; }
}
</style>
