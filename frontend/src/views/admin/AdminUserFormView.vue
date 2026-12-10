<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { admin } from '../../api/client'
import type { AdminRole, AdminUser, AdminUserBody } from '../../api/client'

const route = useRoute()
const router = useRouter()

const userId = computed(() => Number(route.params.id))
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const roles = ref<AdminRole[]>([])

const form = ref<AdminUserBody>({
  name: '',
  email: '',
  cpf: '',
  cep: '',
  role: 'user',
})

async function loadData() {
  loading.value = true
  error.value = ''

  try {
    const [userRes, rolesRes] = await Promise.all([
      admin.users.get(userId.value),
      admin.roles.list(),
    ])

    const user = (userRes as { data: AdminUser }).data
    const availableRoles = (rolesRes as { data: AdminRole[] }).data ?? []

    roles.value = availableRoles
    form.value = {
      name: user.name,
      email: user.email,
      cpf: user.cpf || '',
      cep: user.cep || '',
      role: user.role || 'user',
    }
  } catch (err: any) {
    error.value = err?.message || 'Não foi possível carregar os dados do usuário.'
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  error.value = ''

  try {
    await admin.users.update(userId.value, {
      name: form.value.name.trim(),
      email: form.value.email.trim(),
      cpf: form.value.cpf?.trim() || undefined,
      cep: form.value.cep?.trim() || undefined,
      role: form.value.role,
    })

    router.push({ name: 'admin-users' })
  } catch (err: any) {
    error.value =
      err?.message ||
      (err?.errors && Object.values(err.errors).flat()[0]) ||
      'Não foi possível salvar o usuário.'
  } finally {
    saving.value = false
  }
}

function cancel() {
  router.push({ name: 'admin-users' })
}

function roleLabel(slug: string) {
  const map: Record<string, string> = {
    admin: 'Administrador',
    user: 'Usuário',
    organizador: 'Organizador',
    moderador: 'Moderador',
  }

  return map[slug] || slug
}

onMounted(loadData)
</script>

<template>
  <div class="erp-page">
    <div class="admin-header">
      <div>
        <button type="button" class="btn-ghost btn-sm" @click="cancel">← Voltar aos usuários</button>
        <h1 class="section-title">Editar usuário</h1>
        <p class="section-desc">Atualize os dados principais e o perfil de acesso do usuário.</p>
      </div>
    </div>

    <div v-if="loading" class="admin-loading">Carregando...</div>
    <div v-else-if="error && !form.name" class="admin-error">{{ error }}</div>
    <form v-else class="admin-form" @submit.prevent="save">
      <div v-if="error" class="error-msg">{{ error }}</div>

      <div class="form-grid">
        <section class="form-section">
          <h3>Dados principais</h3>

          <div class="form-group">
            <label class="form-label">Nome *</label>
            <input v-model="form.name" type="text" class="form-input" required maxlength="255" />
          </div>

          <div class="form-group">
            <label class="form-label">E-mail *</label>
            <input v-model="form.email" type="email" class="form-input" required maxlength="255" />
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">CPF</label>
              <input v-model="form.cpf" type="text" class="form-input" maxlength="14" placeholder="000.000.000-00" />
            </div>

            <div class="form-group">
              <label class="form-label">CEP</label>
              <input v-model="form.cep" type="text" class="form-input" maxlength="10" placeholder="00000-000" />
            </div>
          </div>
        </section>

        <section class="form-section">
          <h3>Perfil de acesso</h3>
          <p class="section-hint">Escolha a role que define o que este usuário pode acessar no admin.</p>

          <div class="form-group">
            <label class="form-label">Role *</label>
            <select v-model="form.role" class="form-input" required>
              <option v-for="role in roles" :key="role.id" :value="role.slug">
                {{ roleLabel(role.slug) }}
              </option>
            </select>
          </div>
        </section>
      </div>

      <div class="form-actions">
        <button type="button" class="btn-ghost" :disabled="saving" @click="cancel">Cancelar</button>
        <button type="submit" class="btn-primary" :disabled="saving || !form.name.trim() || !form.email.trim()">
          {{ saving ? 'Salvando...' : 'Salvar alterações' }}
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
.admin-loading,
.admin-error {
  color: var(--text-muted);
  padding: 2rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
}
.admin-error { color: var(--accent2); }
.error-msg {
  color: var(--accent2);
  font-size: 0.9rem;
  margin-bottom: 16px;
  padding: 12px 16px;
  background: rgba(255, 79, 163, 0.08);
  border-radius: 10px;
}
.admin-form {
  display: flex;
  flex-direction: column;
  gap: 24px;
}
.form-grid {
  display: grid;
  grid-template-columns: 1.2fr 0.8fr;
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
  display: block;
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--text-muted);
  margin-bottom: 6px;
}
.form-input {
  width: 100%;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text);
  font-size: 0.9rem;
  box-sizing: border-box;
}
.form-input:focus { outline: none; border-color: var(--accent); }
.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
.form-actions {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 4px;
  padding-top: 20px;
  border-top: 1px solid var(--border);
}
.btn-sm { padding: 6px 12px; font-size: 0.8rem; }

@media (max-width: 980px) {
  .form-grid { grid-template-columns: 1fr; }
}

@media (max-width: 720px) {
  .form-row { grid-template-columns: 1fr; }
}
</style>
