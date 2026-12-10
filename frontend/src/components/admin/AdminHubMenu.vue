<script setup lang="ts">
import { useRouter } from 'vue-router'
import Icon from '@/components/Icon.vue'

export interface HubMenuItem {
  path: string
  label: string
  description: string
  icon: string
}

defineProps<{
  title: string
  description: string
  items?: HubMenuItem[]
  emptyMessage?: string
}>()

const router = useRouter()

function go(path: string) {
  router.push(path)
}
</script>

<template>
  <div class="hub-page">
    <div class="hub-intro">
      <h2 class="hub-title">{{ title }}</h2>
      <p class="hub-desc">{{ description }}</p>
    </div>

    <div v-if="items?.length" class="hub-grid">
      <button
        v-for="item in items"
        :key="item.path"
        type="button"
        class="hub-card"
        @click="go(item.path)"
      >
        <span class="hub-card-icon"><Icon :name="item.icon" :size="22" /></span>
        <span class="hub-card-copy">
          <strong>{{ item.label }}</strong>
          <span>{{ item.description }}</span>
        </span>
        <span class="hub-card-arrow" aria-hidden="true">→</span>
      </button>
    </div>

    <div v-else class="hub-empty">
      <p>{{ emptyMessage || 'Nenhuma opção disponível ainda.' }}</p>
    </div>
  </div>
</template>

<style scoped>
.hub-page {
  max-width: 820px;
}

.hub-intro {
  margin-bottom: 28px;
}

.hub-title {
  margin: 0 0 8px;
  font-family: 'Syne', sans-serif;
  font-size: clamp(1.35rem, 2.5vw, 1.7rem);
  font-weight: 800;
  letter-spacing: -0.02em;
}

.hub-desc {
  margin: 0;
  color: var(--text-muted);
  font-size: 0.95rem;
  line-height: 1.45;
}

.hub-grid {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.hub-card {
  display: flex;
  align-items: center;
  gap: 16px;
  width: 100%;
  text-align: left;
  padding: 18px 20px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  cursor: pointer;
  font: inherit;
  transition: border-color 0.15s, background 0.15s;
}

.hub-card:hover {
  border-color: rgba(108, 99, 255, 0.45);
  background: rgba(108, 99, 255, 0.08);
}

.hub-card-icon {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(108, 99, 255, 0.12);
  color: var(--accent);
  flex-shrink: 0;
}

.hub-card-copy {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
  flex: 1;
}

.hub-card-copy strong {
  font-size: 1rem;
  font-weight: 700;
}

.hub-card-copy span {
  font-size: 0.85rem;
  color: var(--text-muted);
  line-height: 1.35;
}

.hub-card-arrow {
  color: var(--text-muted);
  font-size: 1.1rem;
  flex-shrink: 0;
}

.hub-empty {
  padding: 32px 20px;
  border: 1px dashed var(--border);
  border-radius: 12px;
  color: var(--text-muted);
  text-align: center;
}

.hub-empty p {
  margin: 0;
}
</style>
