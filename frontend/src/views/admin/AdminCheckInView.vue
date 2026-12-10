<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import { admin } from '../../api/client'
import type { AdminTicketCheckIn, Event } from '../../api/client'

const route = useRoute()
const code = ref('')
const ticket = ref<AdminTicketCheckIn | null>(null)
const loading = ref(false)
const checkingIn = ref(false)
const error = ref('')
const success = ref('')
const contextEvent = ref<Event | null>(null)

const eventIdQuery = computed(() => {
  const raw = route.query.event_id
  const value = Array.isArray(raw) ? raw[0] : raw
  const n = Number(value)
  return Number.isFinite(n) && n > 0 ? n : null
})

onMounted(async () => {
  if (!eventIdQuery.value) return
  try {
    const res = await admin.events.get(eventIdQuery.value)
    contextEvent.value = (res as { data?: Event }).data ?? null
  } catch {
    contextEvent.value = null
  }
})

function normalizeCode(value: string) {
  return value.trim().toUpperCase()
}

async function lookup() {
  error.value = ''
  success.value = ''
  ticket.value = null
  const normalized = normalizeCode(code.value)
  if (!normalized) {
    error.value = 'Informe o código do ingresso.'
    return
  }
  code.value = normalized
  loading.value = true
  try {
    const res = await admin.tickets.lookup(normalized)
    ticket.value = (res as { data?: AdminTicketCheckIn }).data ?? null
  } catch (e: unknown) {
    const err = e as { message?: string; status?: number }
    error.value = err.message || 'Ingresso não encontrado.'
  } finally {
    loading.value = false
  }
}

async function checkIn() {
  error.value = ''
  success.value = ''
  const normalized = normalizeCode(code.value)
  if (!normalized) {
    error.value = 'Informe o código do ingresso.'
    return
  }
  code.value = normalized
  checkingIn.value = true
  try {
    const res = await admin.tickets.checkIn(normalized)
    ticket.value = (res as { data?: AdminTicketCheckIn }).data ?? null
    success.value = (res as { message?: string }).message || 'Check-in realizado com sucesso.'
  } catch (e: unknown) {
    const err = e as { message?: string }
    error.value = err.message || 'Não foi possível fazer o check-in.'
    if (ticket.value) {
      try {
        const res = await admin.tickets.lookup(normalized)
        ticket.value = (res as { data?: AdminTicketCheckIn }).data ?? ticket.value
      } catch {
        /* keep previous */
      }
    }
  } finally {
    checkingIn.value = false
  }
}

function formatDate(iso?: string | null) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString('pt-BR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function onSubmit() {
  if (ticket.value && !ticket.value.checked_in && ticket.value.purchase_status === 'paid') {
    checkIn()
    return
  }
  lookup()
}
</script>

<template>
  <div class="erp-page">
    <div class="admin-header">
      <div>
        <p class="section-desc">Busque pelo código do ingresso e confirme a entrada no evento.</p>
        <p v-if="contextEvent" class="context-event">Contexto: <strong>{{ contextEvent.name }}</strong></p>
      </div>
    </div>

    <form class="checkin-form" @submit.prevent="onSubmit">
      <label class="field">
        <span>Código do ingresso</span>
        <input
          v-model="code"
          type="text"
          class="code-input"
          placeholder="Ex: ABC123XYZ0"
          autocomplete="off"
          maxlength="64"
          :disabled="loading || checkingIn"
        />
      </label>
      <div class="actions">
        <button type="button" class="btn-secondary" :disabled="loading || checkingIn" @click="lookup">
          {{ loading ? 'Buscando...' : 'Buscar' }}
        </button>
        <button
          type="submit"
          class="btn-primary"
          :disabled="loading || checkingIn || !code.trim()"
        >
          {{ checkingIn ? 'Confirmando...' : 'Fazer check-in' }}
        </button>
      </div>
    </form>

    <div v-if="error" class="admin-error">{{ error }}</div>
    <div v-if="success" class="admin-success">{{ success }}</div>

    <div v-if="ticket" class="ticket-card" :class="{ used: ticket.checked_in }">
      <div class="ticket-top">
        <span class="ticket-code">{{ ticket.code }}</span>
        <span class="status-badge" :class="ticket.checked_in ? 'status-ended' : 'status-published'">
          {{ ticket.checked_in ? 'Já utilizado' : 'Válido' }}
        </span>
      </div>
      <dl class="ticket-meta">
        <div>
          <dt>Titular</dt>
          <dd>{{ ticket.holder_name }}</dd>
        </div>
        <div>
          <dt>E-mail</dt>
          <dd>{{ ticket.holder_email || '—' }}</dd>
        </div>
        <div>
          <dt>Evento</dt>
          <dd>{{ ticket.event.name }}</dd>
        </div>
        <div>
          <dt>Tipo</dt>
          <dd>{{ ticket.ticket_type }}</dd>
        </div>
        <div>
          <dt>Pagamento</dt>
          <dd>{{ ticket.purchase_status }}</dd>
        </div>
        <div>
          <dt>Check-in</dt>
          <dd>{{ formatDate(ticket.used_at) }}</dd>
        </div>
      </dl>
    </div>
  </div>
</template>

<style scoped>
.erp-page { max-width: 720px; }
.admin-header { margin-bottom: 1.25rem; }
.section-desc { margin: 0; color: var(--text-muted, #64748b); font-size: 0.95rem; }
.context-event { margin: 0.5rem 0 0; font-size: 0.9rem; color: var(--text, #0f172a); }

.checkin-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  font-size: 0.85rem;
  font-weight: 600;
  color: #334155;
}

.code-input {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 1.15rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  padding: 0.85rem 1rem;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  background: #fff;
}

.code-input:focus {
  outline: 2px solid #0f766e;
  border-color: #0f766e;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.btn-primary,
.btn-secondary {
  border: none;
  border-radius: 8px;
  padding: 0.7rem 1.1rem;
  font-weight: 600;
  cursor: pointer;
}

.btn-primary {
  background: #0f766e;
  color: #fff;
}

.btn-primary:disabled,
.btn-secondary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-secondary {
  background: #e2e8f0;
  color: #0f172a;
}

.admin-error {
  background: #fef2f2;
  color: #b91c1c;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  margin-bottom: 1rem;
}

.admin-success {
  background: #ecfdf5;
  color: #047857;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  margin-bottom: 1rem;
}

.ticket-card {
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  padding: 1.25rem;
  background: #fff;
}

.ticket-card.used {
  border-color: #fca5a5;
  background: #fff7f7;
}

.ticket-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
}

.ticket-code {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 1.25rem;
  font-weight: 700;
  letter-spacing: 0.06em;
}

.ticket-meta {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 0.85rem;
  margin: 0;
}

.ticket-meta dt {
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
  margin-bottom: 0.2rem;
}

.ticket-meta dd {
  margin: 0;
  font-weight: 600;
  color: #0f172a;
}

.status-badge {
  display: inline-block;
  padding: 0.25rem 0.6rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 700;
}

.status-published { background: #d1fae5; color: #065f46; }
.status-ended { background: #fee2e2; color: #991b1b; }
</style>
