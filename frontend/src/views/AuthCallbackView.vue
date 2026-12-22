<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { goToAuthverseLogin } from '../config/authverse'

const router = useRouter()
const auth = useAuthStore()
const failed = ref(false)

onMounted(async () => {
  const params = new URLSearchParams(window.location.hash.replace(/^#/, ''))
  const token = params.get('token')
  const redirect = params.get('redirect') || '/'

  window.history.replaceState(null, '', window.location.pathname)

  if (!token) {
    failed.value = true
    goToAuthverseLogin(redirect)
    return
  }

  try {
    await auth.completeTokenLogin(token)
    router.replace(redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : '/')
  } catch {
    failed.value = true
    goToAuthverseLogin(redirect)
  }
})
</script>

<template>
  <div class="auth-redirect">
    <p>{{ failed ? 'Não foi possível concluir o login.' : 'Entrando no painel…' }}</p>
  </div>
</template>

<style scoped>
.auth-redirect {
  min-height: 100dvh;
  display: grid;
  place-items: center;
  background: var(--bg, #080a10);
  color: var(--text-muted, #7b8ab8);
  font-size: 0.95rem;
}
</style>
