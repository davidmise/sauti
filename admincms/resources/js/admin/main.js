import { createApp } from 'vue';
import { createPinia } from 'pinia';
import router from './router';
import App from './App.vue';
import axios from 'axios';

// Configure axios
axios.defaults.baseURL = import.meta.env.VITE_API_URL || 'https://api.sautiyetufoundation.or.tz';
axios.defaults.withCredentials = true;

// Add CSRF token to requests
window.axios = axios;

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

app.mount('#app');
