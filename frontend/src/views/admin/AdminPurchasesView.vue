<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { admin } from '../../api/client'
import type { AdminPurchase } from '../../api/client'

const purchases = ref<AdminPurchase[]>([])
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    const res = await admin.purchases.list()
    purchases.value = (res as { data?: AdminPurchase[] }).data ?? []
  } catch {
    purchases.value = []
    error.value = 'Não foi possível carregar as compras.'
  } finally {
    loading.value = false
  }
})

function formatDate(iso: string) {
  return new Date(iso).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function formatMoney(value: number) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}

function purchaseEventsLabel(p: AdminPurchase) {
  if (p.events?.length) return p.events.map(e => e.name).join(' + ')
  return p.event?.name ?? '—'
}

function statusLabel(s: string) {
  const map: Record<string, string> = {
    pending: 'Pendente',
    paid: 'Pago',
    cancelled: 'Cancelado',
  }
  return map[s] || s
}
</script>

<template>
  <div class="erp-page">
    <div v-if="loading" class="admin-loading">Carregando compras...</div>
    <div v-else-if="error" class="admin-error">{{ error }}</div>
    <div v-else-if="purchases.length === 0" class="admin-empty">Nenhuma compra registrada.</div>
    <div v-else class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Cliente</th>
            <th>Evento</th>
            <th>Valor</th>
            <th>Ingressos</th>
            <th>Status</th>
            <th>Data</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in purchases" :key="p.id">
            <td>#{{ p.id }}</td>
            <td>
              <strong class="ev-name">{{ p.user.name }}</strong>
              <span class="ev-slug">{{ p.user.email }}</span>
            </td>
            <td>{{ purchaseEventsLabel(p) }}</td>
            <td>{{ formatMoney(p.total_amount) }}</td>
            <td>{{ p.tickets_count }}</td>
            <td><span class="status-badge" :class="'status-' + p.status">{{ statusLabel(p.status) }}</span></td>
            <td>{{ formatDate(p.created_at) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.erp-page { max-width: 100%; }
.admin-loading,
.admin-error,
.admin-empty {
  color: var(--text-muted);
  padding: 2rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
}
.admin-error { color: var(--accent2); }
.admin-table-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
}
.admin-table { width: 100%; border-collapse: collapse; }
.admin-table th,
.admin-table td { padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border); }
.admin-table th {
  font-family: 'Syne', sans-serif;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--text-muted);
  background: var(--surface2);
}
.admin-table tbody tr:hover { background: rgba(108, 99, 255, 0.04); }
.admin-table tbody tr:last-child td { border-bottom: none; }
.ev-name { display: block; font-family: 'Syne', sans-serif; font-size: 0.95rem; }
.ev-slug { display: block; font-size: 0.78rem; color: var(--text-muted); margin-top: 2px; }
.status-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 100px;
  font-size: 0.78rem;
  font-weight: 600;
}
.status-pending { background: rgba(255, 180, 0, 0.2); color: #ffb400; }
.status-paid { background: rgba(0, 229, 195, 0.15); color: var(--accent3); }
.status-cancelled { background: rgba(123, 138, 184, 0.2); color: var(--text-muted); }
</style>
