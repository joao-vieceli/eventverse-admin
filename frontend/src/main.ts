import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { setUnauthorizedHandler } from './api/client'
import { useAuthStore } from './stores/auth'
import { goToAuthverseLogin } from './config/authverse'
import './assets/style.css'
import './assets/eventverse.css'

const app = createApp(App)
const pinia = createPinia()
app.use(pinia)
app.use(router)

setUnauthorizedHandler(() => {
  const auth = useAuthStore(pinia)
  auth.clearAuth()
  goToAuthverseLogin(router.currentRoute.value.fullPath)
})

const auth = useAuthStore(pinia)
if (auth.isLoggedIn) {
  auth.fetchUser().catch(() => {})
}

app.mount('#app')
