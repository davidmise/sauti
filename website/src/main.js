import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'

// Import Bootstrap's JavaScript
import 'bootstrap/dist/js/bootstrap.bundle.min.js'

// Removed custom transitions / navbar override to preserve original static styling

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
