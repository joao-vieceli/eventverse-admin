<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { admin } from '../../api/client'
import type { AdminUser } from '../../api/client'

const router = useRouter()
const users = ref<AdminUser[]>([])
const loading = ref(true)
const error = ref('')
const searchQuery = ref('')

async function loadUsers() {
  loading.value = true
  error.value = ''
  try {
    const res = await admin.users.list() as { data?: AdminUser[] } | AdminUser[]
    let data: AdminUser[] | undefined
    if (Array.isArray(res)) {
      data = res
    } else if (res && typeof res === 'object' && 'data' in res) {
      data = res.data
    }
    users.value = Array.isArray(data) ? data : []
  } catch (err) {
    users.value = []
    error.value = 'Não foi possível carregar os usuários. Verifique se você está logado como administrador.'
    console.error('Admin users load error:', err)
  } finally {
    loading.value = false
  }
}

onMounted(loadUsers)

const filteredUsers = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return users.value
  return users.value.filter(
    (u) =>
      u.name.toLowerCase().includes(q) ||
      (u.email && u.email.toLowerCase().includes(q)) ||
      (u.cpf && u.cpf.replace(/\D/g, '').includes(q.replace(/\D/g, '')))
  )
})

function formatDate(iso: string) {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

function roleLabel(r: string) {
  const map: Record<string, string> = {
    admin: 'Administrador',
    user: 'Usuário',
    organizador: 'Organizador',
    moderador: 'Moderador',
  }
  return map[r] || r
}

function goEdit(user: AdminUser) {
  router.push({ name: 'admin-user-edit', params: { id: String(user.id) } })
}
</script>

<template>
  <div class="erp-page">
    <div class="admin-header">
      <p class="section-desc">Usuários cadastrados no sistema. Use a busca para filtrar por nome, e-mail ou CPF.</p>
      <div class="admin-header-actions">
        <input
          v-model="searchQuery"
          type="search"
          class="form-input search-input"
          placeholder="Buscar por nome, e-mail ou CPF..."
        />
        <button type="button" class="btn-ghost" :disabled="loading" @click="loadUsers">
          {{ loading ? 'Carregando...' : 'Atualizar' }}
        </button>
      </div>
    </div>

    <div v-if="loading" class="admin-loading">Carregando usuários...</div>
    <div v-else-if="error" class="admin-error">
      {{ error }}
      <button type="button" class="btn-ghost" style="margin-top: 12px;" @click="loadUsers">Tentar novamente</button>
    </div>
    <div v-else-if="users.length === 0" class="admin-empty">
      Nenhum usuário cadastrado. Execute no backend: <code>php artisan db:seed --class=EventVerseSeeder</code>
    </div>
    <div v-else class="admin-table-wrap">
      <p class="admin-table-count">{{ users.length }} usuário(s) cadastrado(s)</p>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Nome</th>
            <th>E-mail</th>
            <th>CPF</th>
            <th>CEP</th>
            <th>Perfil</th>
            <th>Cadastro</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="u in filteredUsers" :key="u.id">
            <td><strong class="ev-name">{{ u.name }}</strong></td>
            <td>{{ u.email }}</td>
            <td>{{ u.cpf || '—' }}</td>
            <td>{{ u.cep || '—' }}</td>
            <td><span class="status-badge" :class="'role-' + (u.role || 'user')">{{ roleLabel(u.role || 'user') }}</span></td>
            <td>{{ formatDate(u.created_at) }}</td>
            <td>
              <button type="button" class="ev-btn" @click="goEdit(u)">Editar</button>
            </td>
          </tr>
        </tbody>
      </table>
      <div v-if="searchQuery && filteredUsers.length === 0" class="admin-table-empty">
        Nenhum usuário encontrado para "{{ searchQuery }}".
      </div>
      <div v-else-if="searchQuery && filteredUsers.length < users.length" class="admin-table-footer">
        Mostrando {{ filteredUsers.length }} de {{ users.length }} usuários
      </div>
    </div>
  </div>
</template>

<style scoped>
.erp-page { max-width: 100%; }
.admin-header {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
}
.section-desc { color: var(--text-muted); margin: 0; }
.admin-header-actions {
  display: flex;
  gap: 12px;
  align-items: center;
}
.search-input {
  min-width: 260px;
  padding: 10px 14px;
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
.admin-error { color: var(--accent2); }
.admin-table-wrap {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  overflow: hidden;
}
.admin-table-count {
  margin: 0;
  padding: 12px 20px;
  font-size: 0.875rem;
  color: var(--text-muted);
  background: var(--surface2);
  border-bottom: 1px solid var(--border);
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
.admin-table-empty,
.admin-table-footer {
  padding: 14px 20px;
  font-size: 0.875rem;
  color: var(--text-muted);
  background: var(--surface2);
  border-top: 1px solid var(--border);
}
.admin-table-empty { color: var(--accent2); }
.ev-name { font-family: 'Syne', sans-serif; font-size: 0.95rem; }
.status-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 100px;
  font-size: 0.78rem;
  font-weight: 600;
}
.role-admin { background: rgba(108, 99, 255, 0.2); color: var(--accent); }
.role-user { background: rgba(123, 138, 184, 0.2); color: var(--text-muted); }
.role-organizador { background: rgba(0, 229, 195, 0.15); color: var(--accent3); }
.role-moderador { background: rgba(255, 180, 0, 0.18); color: #d89a00; }
</style>
