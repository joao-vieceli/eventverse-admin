<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { admin } from '../../api/client'
import type { AdminPermission, AdminRole } from '../../api/client'

const route = useRoute()
const router = useRouter()

const isEdit = computed(() => !!route.params.id)
const roleId = computed(() => Number(route.params.id))

const form = ref({ name: '', description: '' })
const selectedPermissions = ref<number[]>([])
const allPermissions = ref<AdminPermission[]>([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const isSystem = ref(false)

const permissionGroups = computed(() => {
  const groups: Record<string, AdminPermission[]> = {}
  for (const p of allPermissions.value) {
    if (!groups[p.group]) groups[p.group] = []
    groups[p.group].push(p)
  }
  return groups
})

const groupLabels: Record<string, string> = {
  events: 'Eventos',
  users: 'Usuários',
  purchases: 'Compras',
  tickets: 'Ingressos',
  coupons: 'Cupons',
  reports: 'Relatórios',
  settings: 'Configurações',
  notifications: 'Notificações',
  pocket: 'EV - Pocket',
  roles: 'Roles',
}

function isGroupFullySelected(group: string) {
  const perms = permissionGroups.value[group] || []
  return perms.every((p) => selectedPermissions.value.includes(p.id))
}

function toggleGroup(group: string) {
  const perms = permissionGroups.value[group] || []
  const allSelected = isGroupFullySelected(group)
  if (allSelected) {
    selectedPermissions.value = selectedPermissions.value.filter(
      (id) => !perms.some((p) => p.id === id)
    )
  } else {
    const ids = new Set(selectedPermissions.value)
    perms.forEach((p) => ids.add(p.id))
    selectedPermissions.value = [...ids]
  }
}

async function loadData() {
  loading.value = true
  error.value = ''
  try {
    const permRes = await admin.permissions.list()
    allPermissions.value = (permRes as { data: AdminPermission[] }).data ?? []

    if (isEdit.value) {
      const roleRes = await admin.roles.get(roleId.value)
      const role = (roleRes as { data: AdminRole }).data
      form.value.name = role.name
      form.value.description = role.description || ''
      selectedPermissions.value = role.permissions.map((p) => p.id)
      isSystem.value = role.is_system
    }
  } catch {
    error.value = 'Erro ao carregar dados.'
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    const body = {
      name: form.value.name,
      description: form.value.description || undefined,
      permissions: selectedPermissions.value,
    }
    if (isEdit.value) {
      await admin.roles.update(roleId.value, body)
    } else {
      await admin.roles.create(body)
    }
    router.push({ name: 'admin-roles' })
  } catch (err: any) {
    error.value = err?.message || 'Erro ao salvar.'
  } finally {
    saving.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <div class="erp-page">
    <div class="form-header">
      <button type="button" class="btn-ghost" @click="router.push({ name: 'admin-roles' })">
        &larr; Voltar
      </button>
    </div>

    <div v-if="loading" class="admin-loading">Carregando...</div>
    <div v-else-if="error && !form.name && isEdit" class="admin-error">{{ error }}</div>
    <form v-else class="role-form" @submit.prevent="save">
      <div v-if="error" class="admin-error" style="margin-bottom: 16px;">{{ error }}</div>

      <div class="form-section">
        <h3>Dados da Role</h3>
        <div class="form-group">
          <label>Nome *</label>
          <input v-model="form.name" type="text" class="form-input" required maxlength="100" :disabled="saving" />
        </div>
        <div class="form-group">
          <label>Descrição</label>
          <input v-model="form.description" type="text" class="form-input" maxlength="255" :disabled="saving" />
        </div>
      </div>

      <div class="form-section">
        <h3>Permissões</h3>
        <div class="permissions-grid">
          <div v-for="(perms, group) in permissionGroups" :key="group" class="perm-group">
            <div class="perm-group-header">
              <label class="perm-group-toggle">
                <input
                  type="checkbox"
                  :checked="isGroupFullySelected(group)"
                  :disabled="saving"
                  @change="toggleGroup(group)"
                />
                <strong>{{ groupLabels[group] || group }}</strong>
              </label>
            </div>
            <div class="perm-items">
              <label v-for="p in perms" :key="p.id" class="perm-item">
                <input
                  v-model="selectedPermissions"
                  type="checkbox"
                  :value="p.id"
                  :disabled="saving"
                />
                {{ p.name }}
              </label>
            </div>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-primary" :disabled="saving || !form.name.trim()">
          {{ saving ? 'Salvando...' : isEdit ? 'Salvar alterações' : 'Criar role' }}
        </button>
        <button type="button" class="btn-ghost" :disabled="saving" @click="router.push({ name: 'admin-roles' })">
          Cancelar
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.erp-page { width: 100%; max-width: none; }
.form-header { margin-bottom: 16px; }
.admin-loading, .admin-error {
  color: var(--text-muted); padding: 2rem;
  background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
}
.admin-error { color: var(--accent2); }
.role-form { display: flex; flex-direction: column; gap: 24px; }
.form-section {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 16px; padding: 24px;
}
.form-section h3 {
  margin: 0 0 16px; font-family: 'Syne', sans-serif;
  font-size: 1rem; font-weight: 700;
}
.form-group { margin-bottom: 16px; }
.form-group:last-child { margin-bottom: 0; }
.form-group label {
  display: block; font-size: 0.85rem; font-weight: 600;
  color: var(--text-muted); margin-bottom: 6px;
}
.form-input {
  width: 100%; padding: 10px 14px; border-radius: 10px;
  border: 1px solid var(--border); background: var(--bg);
  color: var(--text); font-size: 0.9rem; box-sizing: border-box;
}
.form-input:focus { outline: none; border-color: var(--accent); }

.permissions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 16px;
}
.perm-group {
  border: 1px solid var(--border); border-radius: 12px; overflow: hidden;
}
.perm-group-header {
  padding: 10px 16px; background: var(--surface2);
  border-bottom: 1px solid var(--border);
}
.perm-group-toggle {
  display: flex; align-items: center; gap: 8px; cursor: pointer;
  font-size: 0.9rem;
}
.perm-items {
  padding: 12px 16px; display: flex; flex-direction: column; gap: 8px;
}
.perm-item {
  display: flex; align-items: center; gap: 6px; cursor: pointer;
  font-size: 0.85rem; color: var(--text);
}

.form-actions { display: flex; gap: 12px; }
.btn-primary {
  padding: 12px 24px; border-radius: 10px; font-weight: 600; font-size: 0.9rem;
  background: var(--accent); color: #fff; border: none; cursor: pointer;
}
.btn-primary:hover { opacity: 0.9; }
.btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }
</style>
