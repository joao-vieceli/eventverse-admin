<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import BrandLogo from '@/components/BrandLogo.vue'
import Icon from '@/components/Icon.vue'
import { goToAuthverseLogin } from '../../config/authverse'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

interface MenuItem {
  path: string
  name: string
  label: string
  icon: string
  match?: 'exact' | 'ev-eventos' | 'prefix'
}

interface MenuGroup {
  label: string
  items: MenuItem[]
}

const menuGroups: MenuGroup[] = [
  {
    label: '',
    items: [
      { path: '/ev-eventos', name: 'admin-ev-eventos', label: 'EV - Eventos', icon: 'ticket', match: 'ev-eventos' },
      { path: '/ev-pocket', name: 'admin-ev-pocket', label: 'EV - Pocket', icon: 'device', match: 'prefix' },
    ],
  },
  {
    label: 'Administração',
    items: [
      { path: '/users', name: 'admin-users', label: 'Usuários', icon: 'users', match: 'prefix' },
      { path: '/roles', name: 'admin-roles', label: 'Roles e Permissões', icon: 'shield', match: 'prefix' },
    ],
  },
]

const mobileTabItems: MenuItem[] = [
  { path: '/ev-eventos', name: 'admin-ev-eventos', label: 'Eventos', icon: 'ticket', match: 'ev-eventos' },
  { path: '/ev-pocket', name: 'admin-ev-pocket', label: 'Pocket', icon: 'device', match: 'prefix' },
  { path: '/users', name: 'admin-users', label: 'Admin', icon: 'users', match: 'prefix' },
]

const evEventosPaths = [
  '/ev-eventos',
  '/',
  '/events',
  '/check-in',
  '/finance',
]

const isActive = (item: MenuItem) => {
  if (item.match === 'exact') return route.path === item.path
  if (item.match === 'ev-eventos') {
    if (route.name === 'admin-dashboard') return true
    if (route.name === 'admin-event-finance') return true
    // Exact /admin only (dashboard), not every admin path
    if (route.path === '/') return true
    return evEventosPaths
      .filter((p) => p !== '/')
      .some((p) => route.path === p || route.path.startsWith(p + '/'))
  }
  return route.path === item.path || route.path.startsWith(item.path + '/')
}

const canAccessPocket = computed(() => auth.hasPermission('pocket.access'))

const visibleMenuGroups = computed(() =>
  menuGroups
    .map((group) => ({
      ...group,
      items: group.items.filter((item) => {
        if (item.path === '/ev-pocket') return canAccessPocket.value
        return true
      }),
    }))
    .filter((group) => group.items.length > 0)
)

const visibleMobileTabItems = computed(() =>
  mobileTabItems.filter((item) => {
    if (item.path === '/ev-pocket') return canAccessPocket.value
    return true
  })
)

const userInitials = computed(() => {
  const name = auth.user?.name || ''
  const parts = name.trim().split(/\s+/)
  if (parts.length >= 2) return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
  return (name[0] || '?').toUpperCase()
})

const roleLabel = computed(() => {
  const r = auth.user?.role
  const map: Record<string, string> = {
    admin: 'Administrador',
    user: 'Usuário',
    organizador: 'Organizador',
    moderador: 'Moderador',
  }
  return map[r || ''] || r || ''
})

const siteUrl = import.meta.env.VITE_SITE_URL || 'http://localhost:8000'

function logout() {
  auth.logout()
  goToAuthverseLogin('/')
}
</script>

<template>
  <div class="erp-wrap">
    <aside class="erp-sidebar">
      <div class="erp-sidebar-header">
        <BrandLogo size="admin" wordmark />
        <span class="erp-badge">Admin</span>
      </div>

      <div class="erp-nav" role="navigation">
        <template v-for="(group, gi) in visibleMenuGroups" :key="gi">
          <span v-if="group.label" class="erp-nav-group-label">{{ group.label }}</span>
          <router-link
            v-for="item in group.items"
            :key="item.path"
            :to="item.path"
            class="erp-nav-item"
            :class="{ active: isActive(item) }"
          >
            <span class="erp-nav-icon"><Icon :name="item.icon" :size="18" /></span>
            <span class="erp-nav-label">{{ item.label }}</span>
          </router-link>
        </template>
      </div>

      <div class="erp-sidebar-footer">
        <a :href="siteUrl" class="erp-nav-item">
          <span class="erp-nav-icon"><Icon name="home" :size="18" /></span>
          <span class="erp-nav-label">Voltar ao site</span>
        </a>
      </div>
    </aside>

    <div class="erp-main">
      <header class="erp-topbar">
        <div class="erp-topbar-left">
          <a :href="siteUrl" class="erp-menu-btn" aria-label="Voltar ao site">
            <Icon name="home" :size="18" />
          </a>
          <h1 class="erp-page-title">{{ (route.meta.title as string) || 'Painel' }}</h1>
        </div>
        <div class="erp-topbar-right">
          <div class="erp-topbar-avatar">{{ userInitials }}</div>
          <div class="erp-topbar-user-info">
            <span class="erp-user-name">{{ auth.user?.name }}</span>
            <span class="erp-user-role">{{ roleLabel }}</span>
          </div>
          <button type="button" class="btn-ghost btn-sm" @click="logout">Sair</button>
        </div>
      </header>

      <main class="erp-content">
        <router-view />
      </main>
    </div>

    <nav class="ev-tabbar erp-tabbar" aria-label="Admin">
      <router-link
        v-for="item in visibleMobileTabItems"
        :key="item.path"
        :to="item.path"
        class="ev-tab"
        :class="{ active: isActive(item) }"
      >
        <Icon :name="item.icon" :size="22" />
        <span>{{ item.label }}</span>
      </router-link>
    </nav>
  </div>
</template>

<style scoped>
.erp-wrap {
  min-height: 100vh;
  background: var(--bg);
  color: var(--text);
}

.erp-sidebar {
  position: fixed;
  left: 0; top: 0; bottom: 0;
  width: 260px;
  background: var(--bg2);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  z-index: 50;
  overflow-y: auto;
}
.erp-sidebar-header {
  padding: 20px;
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
}
.erp-badge {
  display: inline-block;
  margin-top: 6px;
  font-size: 0.72rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--accent);
  background: rgba(108, 99, 255, 0.15);
  padding: 4px 10px;
  border-radius: 6px;
}
.erp-nav {
  flex: 1;
  padding: 12px 12px 16px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.erp-nav-group-label {
  display: block;
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  color: var(--text-muted);
  padding: 16px 14px 6px;
  opacity: 0.7;
}
.erp-nav-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 14px;
  border-radius: 10px;
  color: var(--text-muted);
  text-decoration: none;
  font-size: 0.88rem;
  font-weight: 500;
  transition: all 0.15s;
  border: 1px solid transparent;
}
.erp-nav-item:hover {
  color: var(--text);
  background: rgba(108, 99, 255, 0.08);
}
.erp-nav-item.active {
  color: var(--text);
  background: rgba(108, 99, 255, 0.15);
  border-color: rgba(108, 99, 255, 0.3);
}
.erp-nav-icon {
  width: 22px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: inherit;
  flex-shrink: 0;
}
.erp-sidebar-footer {
  padding: 12px;
  border-top: 1px solid var(--border);
  flex-shrink: 0;
}

.erp-main {
  margin-left: 260px;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.erp-topbar {
  height: 64px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 28px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  gap: 12px;
}
.erp-topbar-left {
  display: flex;
  align-items: center;
  gap: 12px;
}
.erp-menu-btn {
  display: none;
  width: 38px; height: 38px;
  border-radius: 8px;
  background: transparent;
  border: 1px solid var(--border);
  color: var(--text);
  cursor: pointer;
  align-items: center;
  justify-content: center;
  text-decoration: none;
}
.erp-page-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.15rem;
  font-weight: 700;
  margin: 0;
  color: var(--text);
  letter-spacing: -0.01em;
}
.erp-topbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}
.erp-topbar-avatar {
  width: 34px; height: 34px; border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 0.8rem; color: #fff; flex-shrink: 0;
}
.erp-topbar-user-info {
  display: flex; flex-direction: column;
  min-width: 0;
}
.erp-user-name {
  font-size: 0.88rem; font-weight: 600;
  color: var(--text); line-height: 1.2;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 160px;
}
.erp-user-role {
  font-size: 0.76rem;
  color: var(--text-muted);
}
.btn-sm {
  padding: 6px 12px;
  font-size: 0.82rem;
}

.erp-content {
  flex: 1;
  padding: 28px 32px 40px;
  overflow: auto;
}

.erp-tabbar {
  display: none;
}

@media (max-width: 960px) {
  .erp-sidebar { display: none; }
  .erp-main {
    margin-left: 0;
    padding-bottom: var(--bottom-nav-h, 64px);
  }
  .erp-menu-btn { display: flex; }
  .erp-tabbar { display: flex; }
}

@media (max-width: 640px) {
  .erp-topbar { padding: 0 12px; height: 56px; }
  .erp-topbar-user-info { display: none; }
  .erp-page-title { font-size: 1rem; }
  .erp-content { padding: 16px 12px; }
}
</style>
