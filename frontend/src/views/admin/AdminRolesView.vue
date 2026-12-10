<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { admin } from '../../api/client'
import type { AdminRole } from '../../api/client'

const router = useRouter()
const roles = ref<AdminRole[]>([])
const loading = ref(true)
const error = ref('')
const deleting = ref<number | null>(null)
const deleteError = ref('')

async function loadRoles() {
  loading.value = true
  error.value = ''
  try {
    const res = await admin.roles.list()
    roles.value = (res as { data: AdminRole[] }).data ?? []
  } catch {
    error.value = 'Não foi possível carregar as roles.'
  } finally {
    loading.value = false
  }
}

async function deleteRole(role: AdminRole) {
  if (role.is_system) return
  if (!confirm(`Excluir a role "${role.name}"?`)) return
  deleting.value = role.id
  deleteError.value = ''
  try {
    await admin.roles.delete(role.id)
    roles.value = roles.value.filter((r) => r.id !== role.id)
  } catch (err: any) {
    deleteError.value = err?.message || 'Erro ao excluir.'
  } finally {
    deleting.value = null
  }
}

onMounted(loadRoles)
</script>

<template>
  <div class="erp-page">
    <div class="admin-header">
      <p class="section-desc">Gerencie roles e permissões do sistema.</p>
      <div class="admin-header-actions">
        <button type="button" class="btn-primary" @click="router.push({ name: 'admin-role-new' })">
          + Nova Role
        </button>
        <button type="button" class="btn-ghost" :disabled="loading" @click="loadRoles">
          {{ loading ? 'Carregando...' : 'Atualizar' }}
        </button>
      </div>
    </div>

    <div v-if="deleteError" class="admin-error" style="margin-bottom: 16px;">
      {{ deleteError }}
    </div>

    <div v-if="loading" class="admin-loading">Carregando roles...</div>
    <div v-else-if="error" class="admin-error">
      {{ error }}
      <button type="button" class="btn-ghost" style="margin-top: 12px;" @click="loadRoles">Tentar novamente</button>
    </div>
    <div v-else class="admin-table-wrap">
      <p class="admin-table-count">{{ roles.length }} role(s) cadastrada(s)</p>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Nome</th>
            <th>Slug</th>
            <th>Descrição</th>
            <th>Permissões</th>
            <th>Usuários</th>
            <th>Sistema</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="role in roles" :key="role.id">
            <td><strong class="ev-name">{{ role.name }}</strong></td>
            <td><code>{{ role.slug }}</code></td>
            <td>{{ role.description || '—' }}</td>
            <td>{{ role.permissions?.length ?? 0 }}</td>
            <td>{{ role.users_count }}</td>
            <td>
              <span v-if="role.is_system" class="status-badge role-system">Sistema</span>
              <span v-else class="status-badge role-custom">Custom</span>
            </td>
            <td class="actions-cell">
              <button
                type="button"
                class="btn-ghost btn-sm"
                @click="router.push({ name: 'admin-role-edit', params: { id: role.id } })"
              >
                Editar
              </button>
              <button
                v-if="!role.is_system"
                type="button"
                class="btn-ghost btn-sm btn-danger"
                :disabled="deleting === role.id"
                @click="deleteRole(role)"
              >
                {{ deleting === role.id ? '...' : 'Excluir' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.erp-page { max-width: 100%; }
.admin-header {
  display: flex; flex-wrap: wrap; align-items: flex-end;
  justify-content: space-between; gap: 16px; margin-bottom: 24px;
}
.section-desc { color: var(--text-muted); margin: 0; }
.admin-header-actions { display: flex; gap: 12px; align-items: center; }
.admin-loading, .admin-error, .admin-empty {
  color: var(--text-muted); padding: 2rem;
  background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
}
.admin-error { color: var(--accent2); }
.admin-table-wrap {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 16px; overflow: hidden;
}
.admin-table-count {
  margin: 0; padding: 12px 20px; font-size: 0.875rem;
  color: var(--text-muted); background: var(--surface2);
  border-bottom: 1px solid var(--border);
}
.admin-table { width: 100%; border-collapse: collapse; }
.admin-table th, .admin-table td { padding: 14px 20px; text-align: left; border-bottom: 1px solid var(--border); }
.admin-table th {
  font-family: 'Syne', sans-serif; font-size: 0.75rem; font-weight: 600;
  text-transform: uppercase; letter-spacing: 1px;
  color: var(--text-muted); background: var(--surface2);
}
.admin-table tbody tr:hover { background: rgba(108, 99, 255, 0.04); }
.admin-table tbody tr:last-child td { border-bottom: none; }
.ev-name { font-family: 'Syne', sans-serif; font-size: 0.95rem; }
.status-badge {
  display: inline-block; padding: 4px 10px; border-radius: 100px;
  font-size: 0.78rem; font-weight: 600;
}
.role-system { background: rgba(108, 99, 255, 0.2); color: var(--accent); }
.role-custom { background: rgba(123, 138, 184, 0.2); color: var(--text-muted); }
.actions-cell { display: flex; gap: 8px; }
.btn-sm { padding: 6px 12px; font-size: 0.82rem; }
.btn-danger { color: var(--accent2); }
.btn-danger:hover { background: rgba(255, 99, 108, 0.1); }
.btn-primary {
  padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.9rem;
  background: var(--accent); color: #fff; border: none; cursor: pointer;
}
.btn-primary:hover { opacity: 0.9; }
</style>
