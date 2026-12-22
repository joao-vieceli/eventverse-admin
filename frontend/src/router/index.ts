import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { goToAuthverseLogin } from '../config/authverse'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/login', name: 'login', component: () => import('../views/AuthRedirectView.vue'), meta: { title: 'Entrar — Admin' } },
    { path: '/auth/callback', name: 'auth-callback', component: () => import('../views/AuthCallbackView.vue'), meta: { title: 'Entrando — Admin' } },
    {
      path: '/',
      component: () => import('../views/admin/AdminLayout.vue'),
      meta: { requiresAdmin: true },
      children: [
        { path: '', name: 'admin-dashboard', component: () => import('../views/admin/AdminDashboardView.vue'), meta: { title: 'Dashboard' } },
        { path: 'ev-eventos', name: 'admin-ev-eventos', component: () => import('../views/admin/AdminEvEventosHubView.vue'), meta: { title: 'EV - Eventos' } },
        { path: 'ev-pocket', name: 'admin-ev-pocket', component: () => import('../views/admin/AdminEvPocketHubView.vue'), meta: { title: 'EV - Pocket', permission: 'pocket.access' } },
        { path: 'events', name: 'admin-events', component: () => import('../views/admin/AdminEventsView.vue'), meta: { title: 'Eventos' } },
        { path: 'events/new', name: 'admin-event-new', component: () => import('../views/AdminEventFormView.vue'), meta: { title: 'Novo evento' } },
        { path: 'events/:id/edit', name: 'admin-event-edit', component: () => import('../views/AdminEventFormView.vue'), meta: { title: 'Editar evento' } },
        { path: 'events/:id', name: 'admin-event-manage', component: () => import('../views/admin/AdminEventManageView.vue'), meta: { title: 'Gerenciar evento' } },
        { path: 'users', name: 'admin-users', component: () => import('../views/admin/AdminUsersView.vue'), meta: { title: 'Usuários' } },
        { path: 'users/:id/edit', name: 'admin-user-edit', component: () => import('../views/admin/AdminUserFormView.vue'), meta: { title: 'Editar usuário' } },
        { path: 'roles', name: 'admin-roles', component: () => import('../views/admin/AdminRolesView.vue'), meta: { title: 'Roles e Permissões' } },
        { path: 'roles/new', name: 'admin-role-new', component: () => import('../views/admin/AdminRoleFormView.vue'), meta: { title: 'Nova Role' } },
        { path: 'roles/:id/edit', name: 'admin-role-edit', component: () => import('../views/admin/AdminRoleFormView.vue'), meta: { title: 'Editar Role' } },
        { path: 'purchases', redirect: { name: 'admin-finance' } },
        { path: 'finance', name: 'admin-finance', component: () => import('../views/admin/AdminFinanceView.vue'), meta: { title: 'Financeiro' } },
        { path: 'events/:id/finance', name: 'admin-event-finance', component: () => import('../views/admin/AdminFinanceView.vue'), meta: { title: 'Financeiro do evento' } },
        { path: 'check-in', name: 'admin-check-in', component: () => import('../views/admin/AdminCheckInView.vue'), meta: { title: 'Check-in' } },
      ],
    },
  ],
})

router.beforeEach((to, _from, next) => {
  document.title = 'EventVerse Admin'
  const requiresAdmin = to.matched.some((r) => r.meta.requiresAdmin)
  if (requiresAdmin) {
    const auth = useAuthStore()
    if (!auth.isLoggedIn) {
      goToAuthverseLogin(to.fullPath)
      next(false)
      return
    }
    if (!auth.isAdmin) {
      goToAuthverseLogin('/')
      next(false)
      return
    }
    const permission = to.matched.map((r) => r.meta.permission as string | undefined).find((p) => !!p)
    if (permission && !auth.hasPermission(permission)) {
      next({ name: 'admin-ev-eventos' })
      return
    }
  }
  next()
})

export default router
