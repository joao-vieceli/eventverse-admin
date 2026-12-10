<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import BrandLogo from '@/components/BrandLogo.vue'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

const redirectTo = computed(() => (route.query.redirect as string) || '/')
const email = ref('')
const password = ref('')
const loginError = ref('')
const loginLoading = ref(false)

async function submitLogin() {
  loginError.value = ''
  loginLoading.value = true
  try {
    await auth.login(email.value.trim(), password.value)
    router.push(redirectTo.value)
  } catch (e: unknown) {
    const err = e as { message?: string; errors?: Record<string, string[]> }
    loginError.value = err.message || err.errors?.email?.join(' ') || 'Falha ao entrar.'
  } finally {
    loginLoading.value = false
  }
}
</script>

<template>
  <div class="auth-page-wrap">
    <div class="auth-page-center">
      <div class="auth-page-head">
        <BrandLogo size="auth" />
        <p class="auth-page-sub">Acesso administrativo à plataforma</p>
      </div>
      <div class="auth-card">
        <!-- <p class="auth-disabled-note">
          <b>Área restrita.</b> 
          Somente administradores podem entrar.
        </p> -->
        <form @submit.prevent="submitLogin" class="auth-form">
          <div v-if="loginError" class="form-error">{{ loginError }}</div>
          <div class="form-group">
            <label class="form-label">E-mail</label>
            <input v-model="email" type="email" class="form-input" placeholder="seu@email.com" autocomplete="username" required />
          </div>
          <div class="form-group">
            <label class="form-label">Senha</label>
            <input v-model="password" type="password" class="form-input" placeholder="••••••••" autocomplete="current-password" required />
          </div>
          <button type="submit" class="btn-form" :disabled="loginLoading">
            {{ loginLoading ? 'Entrando...' : 'Entrar' }}
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.auth-page-head { text-align: center; margin-bottom: 32px; }
.auth-page-sub { color: var(--text-muted); font-size: 0.9rem; margin: 0; }
.auth-form { margin-top: 0; }
.auth-disabled-note {
  margin: 0 0 16px; padding: 12px 14px; border-radius: 10px;
  background: rgba(108, 99, 255, 0.08); border: 1px solid var(--border);
  color: var(--text-muted); font-size: 0.85rem; line-height: 1.5;
}
.form-error {
  background: rgba(255, 80, 80, 0.15); border: 1px solid rgba(255, 80, 80, 0.4);
  color: #ff8080; padding: 0.65rem 0.75rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.8rem;
}
</style>
