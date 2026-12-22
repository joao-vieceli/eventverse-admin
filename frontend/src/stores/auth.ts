import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { User } from '@/types'
import * as api from '../api/client'

export const useAuthStore = defineStore('admin-auth', () => {
  const token = ref<string | null>(localStorage.getItem(api.TOKEN_KEY))
  let initialUser: User | null = null
  try {
    const s = localStorage.getItem(api.USER_KEY)
    initialUser = s ? JSON.parse(s) : null
  } catch {
    initialUser = null
  }
  const user = ref<User | null>(initialUser)

  const isLoggedIn = computed(() => !!token.value)
  const isAdmin = computed(() => user.value?.role === 'admin')

  function hasPermission(slug: string): boolean {
    if (!user.value) return false
    if (user.value.role === 'admin') return true
    return (user.value.permissions ?? []).includes(slug)
  }

  function setAuth(newUser: User, newToken: string) {
    user.value = newUser
    token.value = newToken
    localStorage.setItem(api.TOKEN_KEY, newToken)
    localStorage.setItem(api.USER_KEY, JSON.stringify(newUser))
  }

  function clearAuth() {
    user.value = null
    token.value = null
    localStorage.removeItem(api.TOKEN_KEY)
    localStorage.removeItem(api.USER_KEY)
  }

  async function fetchUser() {
    if (!token.value) return
    const res = await api.auth.me()
    if (res && 'id' in res) {
      user.value = res as unknown as User
      localStorage.setItem(api.USER_KEY, JSON.stringify(user.value))
    }
  }

  async function login(email: string, password: string) {
    const res = await api.auth.login({ email, password })
    if (res && 'user' in res && 'token' in res) {
      setAuth((res as { user: User; token: string }).user, (res as { token: string }).token)
      return res
    }
    throw res
  }

  async function completeTokenLogin(newToken: string) {
    token.value = newToken
    localStorage.setItem(api.TOKEN_KEY, newToken)
    try {
      await fetchUser()
      if (!user.value) throw new Error('Falha ao carregar usuário.')
    } catch (e) {
      clearAuth()
      throw e
    }
  }

  async function logout() {
    try {
      await api.auth.logout()
    } finally {
      clearAuth()
    }
  }

  return { token, user, isLoggedIn, isAdmin, hasPermission, setAuth, clearAuth, fetchUser, login, completeTokenLogin, logout }
})
