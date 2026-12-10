<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { admin } from '../../api/client'
import type { Event } from '../../api/client'

const router = useRouter()
const events = ref<Event[]>([])
const loading = ref(true)
const filterCategory = ref('')
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await admin.events.list(
      filterCategory.value ? { category: filterCategory.value } : undefined
    )
    events.value = (res as { data?: Event[] }).data ?? []
  } catch (err: unknown) {
    events.value = []
    const e = err as { status?: number; message?: string }
    if (e.status === 401) {
      error.value = 'Sessão expirada. Faça login novamente.'
    } else {
      error.value = e.message || 'Não foi possível carregar os eventos.'
    }
  } finally {
    loading.value = false
  }
}

onMounted(load)

function setFilter(category: string) {
  filterCategory.value = category
  load()
}

function formatDate(iso: string) {
  return new Date(iso).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

function categoryLabel(cat: string) {
  const map: Record<string, string> = {
    show: 'Show · Festival',
    corporativo: 'Corporativo',
    conferencia: 'Conferência',
  }
  return map[cat] || cat
}

function statusLabel(s: string) {
  const map: Record<string, string> = {
    draft: 'Rascunho',
    published: 'Publicado',
    live: 'Ao vivo',
    ended: 'Encerrado',
  }
  return map[s] || s
}

function goNew() {
  router.push({ name: 'admin-event-new' })
}

function goManage(ev: Event) {
  router.push({ name: 'admin-event-manage', params: { id: String(ev.id) } })
}

function goEdit(ev: Event) {
  router.push({ name: 'admin-event-edit', params: { id: String(ev.id) } })
}

async function remove(ev: Event) {
  if (!confirm(`Excluir o evento "${ev.name}"? Não é possível desfazer.`)) return
  try {
    await admin.events.delete(ev.id)
    await load()
  } catch (err: unknown) {
    const e = err as { message?: string }
    alert(e.message || 'Não foi possível excluir. O evento pode ter compras vinculadas.')
  }
}
</script>

<template>
  <div class="erp-page">
    <div class="admin-header">
      <div>
        <p class="section-desc">Cadastre e gerencie os eventos publicados no site.</p>
      </div>
      <button type="button" class="btn-primary" @click="goNew">Novo evento</button>
    </div>

    <div class="filters" role="group" aria-label="Filtrar por categoria">
      <button
        type="button"
        class="filter-btn"
        :class="{ active: !filterCategory }"
        @click="setFilter('')"
      >
        Todos
      </button>
      <button
        type="button"
        class="filter-btn"
        :class="{ active: filterCategory === 'show' }"
        @click="setFilter('show')"
      >
        Shows
      </button>
      <button
        type="button"
        class="filter-btn"
        :class="{ active: filterCategory === 'corporativo' }"
        @click="setFilter('corporativo')"
      >
        Corporativo
      </button>
      <button
        type="button"
        class="filter-btn"
        :class="{ active: filterCategory === 'conferencia' }"
        @click="setFilter('conferencia')"
      >
        Conferências
      </button>
    </div>

    <div v-if="loading" class="admin-loading">Carregando eventos...</div>
    <div v-else-if="error" class="admin-error">{{ error }}</div>
    <div v-else-if="events.length === 0" class="admin-empty">
      Nenhum evento encontrado. Clique em "Novo evento" para cadastrar.
    </div>
    <div v-else class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th class="col-event">Evento</th>
            <th class="col-cat">Categoria</th>
            <th class="col-date">Início</th>
            <th class="col-status">Status</th>
            <th class="col-actions">Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="ev in events" :key="ev.id">
            <td class="col-event">
              <button type="button" class="ev-link" @click="goManage(ev)">
                <strong class="ev-name">{{ ev.name }}</strong>
                <span v-if="ev.slug" class="ev-slug">{{ ev.slug }}</span>
              </button>
            </td>
            <td class="col-cat">{{ categoryLabel(ev.category) }}</td>
            <td class="col-date nowrap">{{ formatDate(ev.starts_at) }}</td>
            <td class="col-status">
              <span class="status-badge" :class="'status-' + ev.status">{{ statusLabel(ev.status) }}</span>
            </td>
            <td class="col-actions">
              <div class="row-actions">
                <button type="button" class="ev-btn" @click="goManage(ev)">Gerenciar</button>
                <button type="button" class="ev-btn" @click="goEdit(ev)">Editar</button>
                <button type="button" class="ev-btn ev-btn-danger" @click="remove(ev)">Excluir</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.erp-page {
  max-width: 100%;
}

.admin-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  margin-bottom: 20px;
  flex-wrap: wrap;
  gap: 16px;
}

.section-desc {
  color: var(--text-muted);
  margin: 0;
}

.filters {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 20px;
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

.admin-error {
  color: var(--accent2);
}

.admin-table-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

.admin-table {
  width: 100%;
  min-width: 760px;
  border-collapse: collapse;
  table-layout: fixed;
}

.admin-table th,
.admin-table td {
  padding: 14px 18px;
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

.col-event {
  width: 34%;
}

.col-cat {
  width: 16%;
}

.col-date {
  width: 14%;
}

.col-status {
  width: 12%;
}

.col-actions {
  width: 24%;
}

.ev-link {
  display: block;
  width: 100%;
  max-width: 100%;
  background: none;
  border: none;
  padding: 0;
  text-align: left;
  cursor: pointer;
  color: inherit;
  font-family: inherit;
}

.ev-name {
  display: block;
  font-family: 'Syne', sans-serif;
  font-size: 0.98rem;
  color: var(--text);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ev-slug {
  display: block;
  font-size: 0.78rem;
  color: var(--text-muted);
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.ev-link:hover .ev-name {
  color: var(--accent);
}

.nowrap {
  white-space: nowrap;
}

.row-actions {
  display: flex;
  flex-wrap: nowrap;
  gap: 6px;
  justify-content: flex-end;
}

.row-actions .ev-btn {
  flex-shrink: 0;
  padding: 6px 10px;
  font-size: 0.75rem;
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

.ev-btn-danger {
  color: var(--accent2);
  border-color: rgba(255, 79, 163, 0.4);
}

.ev-btn-danger:hover {
  background: rgba(255, 79, 163, 0.15);
  border-color: var(--accent2);
}

@media (max-width: 720px) {
  .admin-header {
    flex-direction: column;
    align-items: stretch;
  }

  .admin-header .btn-primary {
    width: 100%;
  }
}
</style>
