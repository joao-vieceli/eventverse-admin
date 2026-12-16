/**
 * Entrada única de autenticação: o admin não tem mais tela própria de login.
 * Tudo leva ao Authverse; `return_to` é a URL de volta após o SSO (fase OIDC).
 */

const DEV_AUTHVERSE_URL = 'http://auth.localhost:8000'

function isLocalHost(host: string): boolean {
  return host === 'localhost' || host.endsWith('.localhost') || host === '127.0.0.1'
}

function authverseUrlFromHost(host: string): string {
  const domain = host.replace(/^(www|admin|ambience|auth)\./, '')
  return `https://auth.${domain}`
}

export function authverseBaseUrl(): string {
  const host = window.location.hostname
  const raw = (import.meta.env.VITE_AUTHVERSE_URL as string | undefined)?.trim() ?? ''
  const rawIsLocal = /localhost|127\.0\.0\.1/.test(raw)

  if (isLocalHost(host)) {
    return (raw || DEV_AUTHVERSE_URL).replace(/\/$/, '')
  }
  if (raw && !rawIsLocal) {
    return raw.replace(/\/$/, '')
  }
  return authverseUrlFromHost(host)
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
