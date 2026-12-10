/**
 * Fábrica de cliente HTTP do Admin (ADR-001).
 * Cópia independente deste projeto — o frontend-site possui a sua própria.
 */
export interface ApiClientOptions {
  tokenKey: string
  userKey: string
  baseUrl?: string
}

export function createApiClient({ tokenKey, userKey, baseUrl }: ApiClientOptions) {
  const BASE = baseUrl || import.meta.env.VITE_API_URL || '/api'

  type UnauthorizedHandler = () => void
  let unauthorizedHandler: UnauthorizedHandler | null = null

  function setUnauthorizedHandler(handler: UnauthorizedHandler) {
    unauthorizedHandler = handler
  }

  function getToken(): string | null {
    return localStorage.getItem(tokenKey)
  }

  function handleUnauthorized() {
    localStorage.removeItem(tokenKey)
    localStorage.removeItem(userKey)
    unauthorizedHandler?.()
  }

  async function api<T>(
    path: string,
    options: RequestInit = {}
  ): Promise<{ data?: T; message?: string; errors?: Record<string, string[]> }> {
    const headers: HeadersInit = {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(options.headers as object),
    }
    const token = getToken()
    if (token) {
      ;(headers as Record<string, string>)['Authorization'] = `Bearer ${token}`
    }
    const res = await fetch(`${BASE}${path}`, { ...options, headers })
    const json = await res.json().catch(() => ({}))
    if (!res.ok) {
      if (res.status === 401) handleUnauthorized()
      return Promise.reject({ status: res.status, ...json })
    }
    return json
  }

  async function downloadCsv(path: string, filename: string) {
    const headers: Record<string, string> = { Accept: 'text/csv' }
    const token = getToken()
    if (token) headers.Authorization = `Bearer ${token}`
    const res = await fetch(`${BASE}${path}`, { headers })
    if (!res.ok) {
      if (res.status === 401) handleUnauthorized()
      const json = await res.json().catch(() => ({}))
      return Promise.reject({ status: res.status, ...json })
    }
    const blob = await res.blob()
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    a.click()
    URL.revokeObjectURL(url)
  }

  return { api, downloadCsv, setUnauthorizedHandler, getToken }
}
