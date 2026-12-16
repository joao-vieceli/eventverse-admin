<script setup lang="ts">
import { onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { goToAuthverseLogin } from '../config/authverse'

const route = useRoute()

onMounted(() => {
  const returnTo = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
  goToAuthverseLogin(returnTo)
})
</script>

<template>
  <div class="auth-redirect">
    <p>Abrindo o EventVerse…</p>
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
