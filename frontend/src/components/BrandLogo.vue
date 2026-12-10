<script setup lang="ts">
withDefaults(
  defineProps<{
    to?: string
    size?: 'nav' | 'auth' | 'footer' | 'admin'
    wordmark?: boolean
  }>(),
  {
    to: '/',
    size: 'nav',
    wordmark: false,
  }
)
</script>

<template>
  <component
    :is="to ? 'router-link' : 'div'"
    :to="to || undefined"
    class="brand"
    :class="[`brand--${size}`, { 'brand--wordmark': wordmark }]"
  >
    <img src="/logo.png" alt="EventVerse" class="brand-mark" />
    <span v-if="wordmark" class="brand-wordmark" aria-hidden="true">
      Event<span class="brand-verse">Verse</span><span class="brand-dot">.</span>
    </span>
  </component>
</template>

<style scoped>
.brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--text);
  flex-shrink: 0;
  min-width: 0;
}

.brand-mark {
  display: block;
  height: auto;
  width: auto;
  object-fit: contain;
  flex-shrink: 0;
}

.brand-wordmark {
  font-family: 'Inter', system-ui, sans-serif;
  font-weight: 700;
  letter-spacing: -0.04em;
  line-height: 1;
  white-space: nowrap;
  color: #fff;
}

.brand-verse {
  color: var(--accent);
}

.brand-dot {
  color: var(--accent2);
}

.brand--nav .brand-mark { height: 52px; }
.brand--admin .brand-mark { height: 36px; }
.brand--footer .brand-mark { height: 48px; }
.brand--auth .brand-mark { height: 140px; }

.brand--admin.brand--wordmark .brand-wordmark {
  font-size: 1.15rem;
}

@media (max-width: 960px) {
  .brand--nav .brand-mark { height: 34px; }
  .brand--auth .brand-mark { height: 88px; }
}
</style>
