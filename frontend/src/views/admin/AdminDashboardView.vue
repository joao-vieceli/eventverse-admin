<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import { admin } from '../../api/client'
import type { AdminDashboardMetrics } from '../../api/client'
import Icon from '@/components/Icon.vue'

const router = useRouter()
const auth = useAuthStore()
const metrics = ref<AdminDashboardMetrics | null>(null)
const loading = ref(true)
const error = ref('')
const canAccessPocket = computed(() => auth.hasPermission('pocket.access'))

const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour < 12) return 'Bom dia'
  if (hour < 18) return 'Boa tarde'
  return 'Boa noite'
})

const firstName = computed(() => {
  const name = auth.user?.name?.trim() || ''
  return name.split(/\s+/)[0] || 'Admin'
})

const checkInRate = computed(() => {
  if (!metrics.value?.tickets.total) return '0%'
  const rate = (metrics.value.tickets.checked_in / metrics.value.tickets.total) * 100
  return `${Math.round(rate)}%`
})

onMounted(async () => {
  try {
    const res = await admin.dashboard.get()
    metrics.value = (res as { data?: AdminDashboardMetrics }).data ?? null
  } catch {
    error.value = 'Não foi possível carregar o dashboard.'
  } finally {
    loading.value = false
  }
})

function go(path: string) {
  router.push(path)
}

function formatMoney(value: number) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}
</script>

<template>
  <div class="erp-page">
    <div class="page-intro">
      <div>
        <h2 class="intro-title">{{ greeting }}, {{ firstName }}</h2>
        <p class="intro-desc">Visão geral da operação — vendas, eventos e check-ins.</p>
      </div>
      <div class="intro-actions">
        <button type="button" class="btn-ghost" @click="go('/ev-eventos')">EV - Eventos</button>
        <button type="button" class="btn-primary" @click="go('/events/new')">Novo evento</button>
      </div>
    </div>

    <div v-if="loading" class="admin-loading">Carregando painel...</div>
    <div v-else-if="error" class="admin-error">{{ error }}</div>

    <template v-else-if="metrics">
      <div class="metrics">
        <button type="button" class="metric" @click="go('/finance')">
          <span class="metric-label">Receita paga</span>
          <span class="metric-value">{{ formatMoney(metrics.revenue.paid_total) }}</span>
          <span class="metric-hint">{{ metrics.purchases.paid }} compras confirmadas</span>
        </button>
        <button type="button" class="metric" @click="go('/finance')">
          <span class="metric-label">Pedidos</span>
          <span class="metric-value">{{ metrics.purchases.total }}</span>
          <span class="metric-hint">{{ metrics.purchases.pending }} pendentes</span>
        </button>
        <button type="button" class="metric" @click="go('/check-in')">
          <span class="metric-label">Check-ins</span>
          <span class="metric-value">{{ metrics.tickets.checked_in }}</span>
          <span class="metric-hint">de {{ metrics.tickets.total }} ingressos · {{ checkInRate }}</span>
        </button>
        <button type="button" class="metric" @click="go('/events')">
          <span class="metric-label">Eventos</span>
          <span class="metric-value">{{ metrics.events.total }}</span>
          <span class="metric-hint">{{ metrics.events.published }} publicados · {{ metrics.events.live }} ao vivo</span>
        </button>
        <button type="button" class="metric" @click="go('/users')">
          <span class="metric-label">Usuários</span>
          <span class="metric-value">{{ metrics.users.total }}</span>
          <span class="metric-hint">Contas cadastradas</span>
        </button>
      </div>

      <section class="panel">
        <div class="panel-head">
          <h3 class="panel-title">Atalhos</h3>
        </div>
        <div class="actions-grid">
          <button type="button" class="action" @click="go('/ev-eventos')">
            <span class="action-icon"><Icon name="ticket" :size="20" /></span>
            <span class="action-copy">
              <strong>EV - Eventos</strong>
              <span>Menu operacional: eventos, check-in e financeiro</span>
            </span>
          </button>
          <button v-if="canAccessPocket" type="button" class="action" @click="go('/ev-pocket')">
            <span class="action-icon"><Icon name="device" :size="20" /></span>
            <span class="action-copy">
              <strong>EV - Pocket</strong>
              <span>Módulos do Pocket (em breve)</span>
            </span>
          </button>
          <button type="button" class="action" @click="go('/finance')">
            <span class="action-icon"><Icon name="receipt" :size="20" /></span>
            <span class="action-copy">
              <strong>Financeiro</strong>
              <span>Extrato da plataforma, filtros e reembolsos</span>
            </span>
          </button>
          <button type="button" class="action" @click="go('/users')">
            <span class="action-icon"><Icon name="users" :size="20" /></span>
            <span class="action-copy">
              <strong>Usuários</strong>
              <span>Contas e papéis de acesso</span>
            </span>
          </button>
        </div>
      </section>
    </template>
  </div>
</template>

<style scoped>
.erp-page {
  max-width: 100%;
}

.page-intro {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  margin-bottom: 28px;
}

.intro-title {
  margin: 0 0 6px;
  font-family: 'Syne', sans-serif;
  font-size: clamp(1.35rem, 2.4vw, 1.7rem);
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--text);
}

.intro-desc {
  margin: 0;
  color: var(--text-muted);
  font-size: 0.95rem;
}

.intro-actions {
  display: flex;
  gap: 10px;
  flex-shrink: 0;
}

.metrics {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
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
  align-items: flex-start;
  gap: 6px;
  min-height: 118px;
  border: none;
  text-align: left;
  cursor: pointer;
  font: inherit;
  color: inherit;
  transition: background 0.15s;
}

.metric:hover {
  background: var(--surface2);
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
  font-size: 1.45rem;
  font-weight: 800;
  color: var(--text);
  letter-spacing: -0.02em;
  line-height: 1.15;
}

.metric-hint {
  font-size: 0.78rem;
  color: var(--text-muted);
  margin-top: auto;
  line-height: 1.35;
}

.panel {
  margin-bottom: 8px;
}

.panel-head {
  margin-bottom: 12px;
}

.panel-title {
  margin: 0;
  font-family: 'Syne', sans-serif;
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--text);
}

.actions-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.action {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 18px 18px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 14px;
  text-align: left;
  cursor: pointer;
  font: inherit;
  color: inherit;
  transition: border-color 0.15s, background 0.15s;
}

.action:hover {
  border-color: rgba(108, 99, 255, 0.45);
  background: var(--surface2);
}

.action-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: rgba(108, 99, 255, 0.12);
  color: var(--accent);
}

.action-copy {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.action-copy strong {
  font-family: 'Syne', sans-serif;
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--text);
}

.action-copy span {
  font-size: 0.82rem;
  color: var(--text-muted);
  line-height: 1.4;
}

.admin-loading,
.admin-error {
  color: var(--text-muted);
  padding: 2rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
}

.admin-error {
  color: var(--accent2);
}

@media (max-width: 1100px) {
  .metrics {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 720px) {
  .page-intro {
    flex-direction: column;
    align-items: stretch;
  }

  .intro-actions {
    width: 100%;
  }

  .intro-actions .btn-ghost,
  .intro-actions .btn-primary {
    flex: 1;
  }

  .metrics {
    grid-template-columns: 1fr 1fr;
  }

  .actions-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .metrics {
    grid-template-columns: 1fr;
  }
}
</style>
