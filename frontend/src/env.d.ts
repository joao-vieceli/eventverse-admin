/// <reference types="vite/client" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue'
  const component: DefineComponent<{}, {}, unknown>
  export default component
}

export {}

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    hideTopNav?: boolean
    hideBottomNav?: boolean
    compactBack?: boolean
    requiresAdmin?: boolean
  }
}
