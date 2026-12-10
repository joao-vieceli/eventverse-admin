<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { admin } from '../api/client'
import type { Event, AdminEventCreateBody } from '../api/client'

const router = useRouter()
const route = useRoute()

const id = computed(() => {
  const p = route.params.id
  if (p == null || p === '' || p === 'new') return null
  const n = Number(Array.isArray(p) ? p[0] : p)
  return Number.isFinite(n) ? n : null
})
const isEdit = computed(() => id.value != null)

const loading = ref(true)
const saving = ref(false)
const error = ref('')

const form = ref({
  name: '',
  description: '',
  category: 'show' as 'show' | 'corporativo' | 'conferencia',
  starts_at: '',
  ends_at: '',
  capacity: 1000,
  image_url: '',
  matterport_url: '',
  status: 'draft' as 'draft' | 'published' | 'live' | 'ended',
  ticket_types: [] as Array<{
    id?: number
    name: string
    description: string
    price: number
    quantity_available: number
  }>,
})

function toDatetimeLocal(iso: string): string {
  if (!iso) return ''
  const d = new Date(iso)
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  const h = String(d.getHours()).padStart(2, '0')
  const min = String(d.getMinutes()).padStart(2, '0')
  return `${y}-${m}-${day}T${h}:${min}`
}

function fromDatetimeLocal(local: string): string {
  if (!local) return ''
  return new Date(local).toISOString()
}

onMounted(async () => {
  if (!isEdit.value) {
    loading.value = false
    addTicketType()
    return
  }
  try {
    const res = await admin.events.get(id.value!)
    const ev = (res as { data?: Event }).data
    if (!ev) {
      error.value = 'Evento não encontrado.'
      loading.value = false
      return
    }
    form.value = {
      name: ev.name,
      description: ev.description || '',
      category: ev.category as 'show' | 'corporativo' | 'conferencia',
      starts_at: toDatetimeLocal(ev.starts_at),
      ends_at: toDatetimeLocal(ev.ends_at),
      capacity: ev.capacity,
      image_url: ev.image_url || '',
      matterport_url: ev.matterport_url || '',
      status: ev.status as 'draft' | 'published' | 'live' | 'ended',
      ticket_types: (ev.ticket_types || []).map((tt) => ({
        id: tt.id,
        name: tt.name,
        description: tt.description || '',
        price: tt.price,
        quantity_available: tt.quantity_available ?? 0,
      })),
    }
    if (form.value.ticket_types.length === 0) addTicketType()
  } catch {
    error.value = 'Não foi possível carregar o evento.'
  } finally {
    loading.value = false
  }
})

function addTicketType() {
  form.value.ticket_types.push({
    name: '',
    description: '',
    price: 0,
    quantity_available: 0,
  })
}

function removeTicketType(index: number) {
  form.value.ticket_types.splice(index, 1)
}

function buildPayload(): AdminEventCreateBody {
  return {
    name: form.value.name.trim(),
    description: form.value.description.trim() || undefined,
    category: form.value.category,
    starts_at: fromDatetimeLocal(form.value.starts_at),
    ends_at: fromDatetimeLocal(form.value.ends_at),
    capacity: Number(form.value.capacity) || 0,
    image_url: form.value.image_url.trim() || undefined,
    matterport_url: form.value.matterport_url.trim() || undefined,
    status: form.value.status,
    ticket_types: form.value.ticket_types
      .filter((tt) => tt.name.trim())
      .map((tt) => ({
        ...(tt.id ? { id: tt.id } : {}),
        name: tt.name.trim(),
        description: tt.description.trim() || undefined,
        price: Number(tt.price) || 0,
        quantity_available: Number(tt.quantity_available) || 0,
      })),
  }
}

async function submit() {
  error.value = ''
  if (!form.value.name.trim()) {
    error.value = 'Preencha o nome do evento.'
    return
  }
  if (!form.value.starts_at || !form.value.ends_at) {
    error.value = 'Preencha data e hora de início e fim.'
    return
  }
  saving.value = true
  try {
    const payload = buildPayload()
    if (isEdit.value) {
      await admin.events.update(id.value!, payload)
    } else {
      await admin.events.create(payload)
    }
    router.push('/events')
  } catch (err: unknown) {
    const e = err as { message?: string; errors?: Record<string, string[]> }
    error.value =
      e.message ||
      (e.errors && Object.values(e.errors).flat().length ? Object.values(e.errors).flat()[0] : 'Erro ao salvar.')
  } finally {
    saving.value = false
  }
}

function cancel() {
  router.push('/events')
}
</script>

<template>
  <div class="erp-page">
    <div class="admin-header">
      <div>
        <router-link to="/events" class="btn-ghost btn-sm">← Voltar aos eventos</router-link>
        <h1 class="section-title">{{ isEdit ? 'Editar evento' : 'Novo evento' }}</h1>
        <p class="section-desc">Preencha os dados do evento. Os campos com * são obrigatórios.</p>
      </div>
    </div>

    <div v-if="loading" class="admin-loading">Carregando...</div>
    <form v-else class="admin-form" @submit.prevent="submit">
      <div v-if="error" class="error-msg">{{ error }}</div>

      <div class="form-grid">
        <section class="form-section">
          <h3>Dados do evento</h3>
          <div class="form-group">
            <label class="form-label">Nome do evento *</label>
            <input v-model="form.name" type="text" class="form-input" required placeholder="Ex: Electra Festival 2025" />
          </div>
          <div class="form-group">
            <label class="form-label">Descrição</label>
            <textarea
              v-model="form.description"
              class="form-input"
              rows="4"
              placeholder="Descrição do evento (opcional)"
            ></textarea>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Categoria *</label>
              <select v-model="form.category" class="form-input" required>
                <option value="show">Show · Festival</option>
                <option value="corporativo">Corporativo</option>
                <option value="conferencia">Conferência</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Status</label>
              <select v-model="form.status" class="form-input">
                <option value="draft">Rascunho</option>
                <option value="published">Publicado</option>
                <option value="live">Ao vivo</option>
                <option value="ended">Encerrado</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Data e hora início *</label>
              <input v-model="form.starts_at" type="datetime-local" class="form-input" required />
            </div>
            <div class="form-group">
              <label class="form-label">Data e hora fim *</label>
              <input v-model="form.ends_at" type="datetime-local" class="form-input" required />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Capacidade</label>
              <input v-model.number="form.capacity" type="number" class="form-input" min="0" />
            </div>
            <div class="form-group">
              <label class="form-label">URL da imagem</label>
              <input v-model="form.image_url" type="url" class="form-input" placeholder="https://..." />
              <img
                v-if="form.image_url.trim()"
                :src="form.image_url.trim()"
                alt="Prévia da capa"
                class="image-preview"
              />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Matterport (link do iframe)</label>
            <input
              v-model="form.matterport_url"
              type="url"
              class="form-input"
              placeholder="https://my.matterport.com/show/?m=..."
            />
          </div>
        </section>

        <section class="form-section">
          <div class="form-label-row">
            <h3>Tipos de ingresso</h3>
            <button type="button" class="ev-btn" @click="addTicketType">+ Adicionar tipo</button>
          </div>
          <p class="section-hint">Defina nome, preço e quantidade de cada tipo.</p>
          <div
            v-for="(tt, index) in form.ticket_types"
            :key="index"
            class="ticket-type-block"
          >
            <div class="ticket-type-row">
              <input v-model="tt.name" type="text" class="form-input" placeholder="Nome (ex: Pista)" />
              <input v-model.number="tt.price" type="number" class="form-input" min="0" step="0.01" placeholder="Preço" />
              <input v-model.number="tt.quantity_available" type="number" class="form-input" min="0" placeholder="Quantidade" />
              <button type="button" class="ev-btn ev-btn-danger" @click="removeTicketType(index)">Remover</button>
            </div>
            <input v-model="tt.description" type="text" class="form-input" placeholder="Descrição (opcional)" />
          </div>
        </section>
      </div>

      <div class="form-actions">
        <button type="button" class="btn-ghost" @click="cancel">Cancelar</button>
        <button type="submit" class="btn-primary" :disabled="saving">
          {{ saving ? 'Salvando...' : isEdit ? 'Salvar alterações' : 'Criar evento' }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.erp-page { width: 100%; max-width: none; }
.admin-header { margin-bottom: 24px; }
.section-title { margin: 8px 0 4px; font-size: 1.4rem; }
.section-desc { color: var(--text-muted); margin: 0; }
.section-hint { color: var(--text-muted); font-size: 0.85rem; margin: 0 0 16px; }
.admin-loading {
  color: var(--text-muted); padding: 2rem;
  background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
}
.error-msg {
  color: var(--accent2); font-size: 0.9rem;
  margin-bottom: 16px; padding: 12px 16px;
  background: rgba(255, 79, 163, 0.08); border-radius: 10px;
}
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  align-items: start;
}
.form-section {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 24px;
  min-width: 0;
}
.form-section h3 {
  margin: 0 0 16px;
  font-family: 'Syne', sans-serif;
  font-size: 1rem;
  font-weight: 700;
}
.form-group { margin-bottom: 16px; }
.form-group:last-child { margin-bottom: 0; }
.form-label {
  display: block; font-size: 0.85rem; font-weight: 600;
  color: var(--text-muted); margin-bottom: 6px;
}
.form-input {
  width: 100%; padding: 10px 14px; border-radius: 10px;
  border: 1px solid var(--border); background: var(--bg);
  color: var(--text); font-size: 0.9rem; box-sizing: border-box;
}
.form-input:focus { outline: none; border-color: var(--accent); }
.image-preview {
  display: block;
  margin-top: 10px;
  width: 100%;
  max-height: 160px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--bg);
}
.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
.form-label-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 4px;
}
.form-label-row h3 { margin: 0; }
.ticket-type-block {
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px;
  margin-bottom: 12px;
}
.ticket-type-row {
  display: grid;
  grid-template-columns: 1.4fr 0.8fr 0.8fr auto;
  gap: 8px;
  align-items: center;
  margin-bottom: 8px;
}
.form-actions {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 24px;
  padding-top: 20px;
  border-top: 1px solid var(--border);
}
.btn-sm { padding: 6px 12px; font-size: 0.8rem; }

@media (max-width: 1100px) {
  .form-grid { grid-template-columns: 1fr; }
}
@media (max-width: 720px) {
  .form-row, .ticket-type-row { grid-template-columns: 1fr; }
}
</style>
