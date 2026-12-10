import { createApiClient } from '@/api/http'
import type { Event, User } from '@/types'

export type { Event, TicketType, User } from '@/types'

export const TOKEN_KEY = 'eventverse_admin_token'
export const USER_KEY = 'eventverse_admin_user'

const client = createApiClient({ tokenKey: TOKEN_KEY, userKey: USER_KEY })
export const { api, setUnauthorizedHandler } = client
const downloadCsv = client.downloadCsv

export const auth = {
  login(body: { email: string; password: string }) {
    return api<{ user: User; token: string }>('/admin/auth/login', { method: 'POST', body: JSON.stringify(body) })
  },
  logout() {
    return api('/admin/auth/logout', { method: 'POST' })
  },
  me() {
    return api<User>('/user')
  },
}

export type AdminEventCreateBody = {
  name: string
  description?: string
  category: 'show' | 'corporativo' | 'conferencia'
  starts_at: string
  ends_at: string
  capacity: number
  image_url?: string
  matterport_url?: string
  status: 'draft' | 'published' | 'live' | 'ended'
  ticket_types?: Array<{ id?: number; name: string; description?: string; price: number; quantity_available: number }>
}

export type AdminEventUpdateBody = Partial<AdminEventCreateBody>

export interface AdminUser {
  id: number
  name: string
  email: string
  cpf?: string
  cep?: string
  role: string
  created_at: string
}

export interface AdminUserBody {
  name: string
  email: string
  cpf?: string
  cep?: string
  role: string
}

export interface AdminPurchase {
  id: number
  user: { id: number; name: string; email: string }
  event: { id: number; name: string; slug: string } | null
  events?: { id: number; name: string; slug: string }[]
  total_amount: number
  payment_method: string
  status: string
  paid_at?: string | null
  refunded_at?: string | null
  refund_reason?: string | null
  created_at: string
  tickets_count: number
}

export interface AdminPurchaseDetail extends Omit<AdminPurchase, 'tickets_count'> {
  tickets: Array<{
    id: number
    code: string
    holder_name: string
    holder_email?: string | null
    ticket_type?: string | null
    used_at?: string | null
    cancelled_at?: string | null
  }>
}

export interface AdminFinanceSummary {
  scope: 'platform' | 'event'
  event: { id: number; name: string; slug: string } | null
  period: { from?: string | null; to?: string | null }
  purchases: { total: number; paid: number; pending: number; refunded: number }
  revenue: { paid_total: number; pending_total: number; refunded_total: number }
  by_payment_method: { pix: { count: number; amount: number }; card: { count: number; amount: number } }
}

export type AdminFinanceParams = {
  event_id?: number
  from?: string
  to?: string
  status?: string
  payment_method?: string
}

function financeQuery(params?: AdminFinanceParams): string {
  if (!params) return ''
  const entries = Object.entries(params).filter(([, v]) => v !== undefined && v !== null && v !== '')
  const q = new URLSearchParams(entries.map(([k, v]) => [k, String(v)])).toString()
  return q ? `?${q}` : ''
}

export interface AdminTicketCheckIn {
  id: number
  code: string
  holder_name: string
  holder_email?: string
  ticket_type: string
  event: { id: number; name: string; slug: string }
  checked_in: boolean
  used_at?: string | null
  purchase_status: string
}

export interface AdminDashboardMetrics {
  events: { total: number; published: number; live: number }
  users: { total: number }
  purchases: { total: number; paid: number; pending: number }
  revenue: { paid_total: number }
  tickets: { total: number; checked_in: number }
}

export interface AdminEventManageMetrics {
  purchases_total: number
  purchases_paid: number
  purchases_pending: number
  revenue_paid: number
  tickets_sold: number
  tickets_checked_in: number
}

export interface AdminEventManagePurchase {
  id: number
  user: { id: number; name: string; email: string }
  total_amount: number
  status: string
  payment_method: string
  tickets_count: number
  created_at: string
  paid_at?: string | null
}

export interface AdminEventManage {
  event: Event
  metrics: AdminEventManageMetrics
  ticket_types: Array<{ id: number; name: string; price: number; quantity_available: number; sold_count: number }>
  purchases: AdminEventManagePurchase[]
}

export interface AdminPermission {
  id: number
  name: string
  slug: string
  group: string
}

export interface AdminRole {
  id: number
  name: string
  slug: string
  description?: string
  is_system: boolean
  permissions: AdminPermission[]
  users_count: number
}

export interface AdminRoleBody {
  name: string
  description?: string
  permissions?: number[]
}

export const admin = {
  events: {
    list(params?: { category?: string }) {
      const q = new URLSearchParams(params as Record<string, string>).toString()
      return api<{ data: Event[] }>(`/admin/events${q ? `?${q}` : ''}`)
    },
    get(id: number) {
      return api<{ data: Event }>(`/admin/events/${id}`)
    },
    manage(id: number) {
      return api<{ data: AdminEventManage }>('/admin/events/' + id + '/manage')
    },
    create(body: AdminEventCreateBody) {
      return api<{ data: Event }>('/admin/events', { method: 'POST', body: JSON.stringify(body) })
    },
    update(id: number, body: AdminEventUpdateBody) {
      return api<{ data: Event }>(`/admin/events/${id}`, { method: 'PUT', body: JSON.stringify(body) })
    },
    delete(id: number) {
      return api(`/admin/events/${id}`, { method: 'DELETE' })
    },
  },
  dashboard: {
    get() {
      return api<{ data: AdminDashboardMetrics }>('/admin/dashboard')
    },
  },
  finance: {
    summary(params?: AdminFinanceParams) {
      return api<{ data: AdminFinanceSummary }>(`/admin/finance/summary${financeQuery(params)}`)
    },
    movements(params?: AdminFinanceParams) {
      return api<{ data: AdminPurchase[] }>(`/admin/finance/movements${financeQuery(params)}`)
    },
    export(params?: AdminFinanceParams) {
      const filename = params?.event_id ? `finance-event-${params.event_id}.csv` : 'finance-platform.csv'
      return downloadCsv(`/admin/finance/export${financeQuery(params)}`, filename)
    },
  },
  users: {
    list() {
      return api<{ data: AdminUser[] }>('/admin/users')
    },
    get(id: number) {
      return api<{ data: AdminUser }>(`/admin/users/${id}`)
    },
    update(id: number, body: AdminUserBody) {
      return api<{ data: AdminUser }>(`/admin/users/${id}`, { method: 'PUT', body: JSON.stringify(body) })
    },
  },
  purchases: {
    list(params?: { event_id?: number; status?: string }) {
      const q = financeQuery(params)
      return api<{ data: AdminPurchase[] }>(`/admin/purchases${q}`)
    },
    get(id: number) {
      return api<{ data: AdminPurchaseDetail }>(`/admin/purchases/${id}`)
    },
    refund(id: number, body?: { reason?: string }) {
      return api<{ data: AdminPurchase; message: string }>(`/admin/purchases/${id}/refund`, {
        method: 'POST',
        body: JSON.stringify(body ?? {}),
      })
    },
  },
  tickets: {
    lookup(code: string) {
      const q = new URLSearchParams({ code }).toString()
      return api<{ data: AdminTicketCheckIn }>(`/admin/tickets/lookup?${q}`)
    },
    checkIn(code: string) {
      return api<{ data: AdminTicketCheckIn; message: string }>('/admin/tickets/check-in', {
        method: 'POST',
        body: JSON.stringify({ code }),
      })
    },
  },
  roles: {
    list() {
      return api<{ data: AdminRole[] }>('/admin/roles')
    },
    get(id: number) {
      return api<{ data: AdminRole }>(`/admin/roles/${id}`)
    },
    create(body: AdminRoleBody) {
      return api<{ data: AdminRole }>('/admin/roles', { method: 'POST', body: JSON.stringify(body) })
    },
    update(id: number, body: AdminRoleBody) {
      return api<{ data: AdminRole }>(`/admin/roles/${id}`, { method: 'PUT', body: JSON.stringify(body) })
    },
    delete(id: number) {
      return api(`/admin/roles/${id}`, { method: 'DELETE' })
    },
  },
  permissions: {
    list() {
      return api<{ data: AdminPermission[] }>('/admin/permissions')
    },
  },
}
