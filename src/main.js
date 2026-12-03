import '@fontsource-variable/inter'
import '@fontsource-variable/space-grotesk'
import './styles/tokens.css'
import './styles/base.css'

import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import { initTheme } from './lib/theme'
import { auth, resetAuth } from './lib/auth'

initTheme()

// Sesi kedaluwarsa: satu listener, redirect sekali. Abaikan 401 saat
// bootstrap awal (auth.user belum terisi) dan duplikat selama redirect.
let handlingUnauthorized = false

window.addEventListener('ln:unauthorized', () => {
  if (handlingUnauthorized || !auth.user) {
    return
  }
  handlingUnauthorized = true
  resetAuth()
  const current = router.currentRoute.value
  const redirect = current.name !== 'login' ? current.fullPath : null
  router.replace({ name: 'login', query: redirect ? { redirect } : {} }).finally(() => {
    handlingUnauthorized = false
  })
})

const app = createApp(App)

app.use(router)

app.mount('#app')
