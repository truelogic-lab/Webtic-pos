import { createApp } from 'vue'
import './assets/scss/main.scss'
import 'remixicon/fonts/remixicon.css'
import 'aos/dist/aos.css'
import App from './App.vue'
import router from './router'
import { useSettings } from './composables/useSettings'

const app = createApp(App)
app.use(router)

// Fetch settings globally on startup
const { fetchSettings } = useSettings()
fetchSettings()

app.mount('#app')
