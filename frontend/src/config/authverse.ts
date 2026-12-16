/**
 * Entrada única de autenticação: o admin não tem mais tela própria de login.
 * Tudo leva ao Authverse; `return_to` é a URL de volta após o SSO (fase OIDC).
 */

const DEFAULT_AUTHVERSE_URL = 'http://auth.localhost:8000'

export function authverseBaseUrl(): string {
  const raw = import.meta.env.VITE_AUTHVERSE_URL as string | undefined
  return (raw?.trim() || DEFAULT_AUTHVERSE_URL).replace(/\/$/, '')
}

function absoluteReturnTo(pathOrUrl?: string | null): string {
  if (!pathOrUrl) return window.location.origin + '/'
  if (/^https?:\/\//i.test(pathOrUrl)) return pathOrUrl
  const path = pathOrUrl.startsWith('/') ? pathOrUrl : `/${pathOrUrl}`
  return `${window.location.origin}${path}`
}

export function authverseLoginUrl(returnTo?: string | null): string {
  const url = new URL('/login', authverseBaseUrl())
  url.searchParams.set('return_to', absoluteReturnTo(returnTo ?? window.location.href))
  url.searchParams.set('client', 'admin')
  return url.toString()
}

export function goToAuthverseLogin(returnTo?: string | null): void {
  window.location.assign(authverseLoginUrl(returnTo))
}
