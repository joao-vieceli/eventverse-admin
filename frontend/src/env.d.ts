/// <reference types="vite/client" />

interface ImportMetaEnv {
  readonly VITE_AUTHVERSE_URL?: string
  readonly VITE_API_PROXY?: string
  readonly VITE_SITE_URL?: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}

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
