/** Tipos de domínio compartilhados entre Site e Admin (ADR-001). */

export interface User {
  id: number
  name: string
  email: string
  cpf?: string
  cep?: string
  role: string
  permissions?: string[]
}

export interface TicketType {
  id: number
  name: string
  description?: string
  price: number
  quantity_available: number
  sold_count?: number
  available?: number
}

export interface Event {
  id: number
  name: string
  slug: string
  description?: string
  category: string
  starts_at: string
  ends_at: string
  capacity: number
  image_url?: string
  matterport_url?: string
  is_live: boolean
  status: string
  ticket_types: TicketType[]
}

export interface Ticket {
  id: number
  code: string
  holder_name: string
  used_at?: string
  ticket_type: string
  event: { id: number; name: string; slug: string; starts_at: string }
}

export interface CheckoutBody {
  event_id: number
  ticket_type_id: number
  quantity: number
  holder_name: string
  holder_email: string
  holder_cpf?: string
  payment_method: 'pix' | 'card'
}

export interface PurchaseResponse {
  id: number
  total_amount: number
  status: string
  paid_at?: string | null
  event?: { id: number; name: string; slug: string; starts_at: string }
  tickets?: { id?: number; code: string; holder_name?: string; type?: string }[]
}
