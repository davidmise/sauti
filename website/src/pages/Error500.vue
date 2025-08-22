<template>
  <DefaultLayout>
    <div class="error-page">
      <div class="error-content">
        <div class="error-image">
          <img src="/Sauti-Yetu-main/sylogo1.png" alt="Sauti Yetu Foundation" class="logo" />
        </div>
        <h1 class="error-code">500</h1>
        <h2 class="error-title">Server Error</h2>
        <p class="error-message">
          We're experiencing some technical difficulties. Please try again later or contact us if
          the problem persists.
        </p>
        <div class="error-actions">
          <button @click="tryAgain" class="btn-primary">Try Again</button>
          <router-link to="/contact" class="btn-secondary">Contact Support</router-link>
        </div>
      </div>
    </div>
  </DefaultLayout>
</template>

<script setup>
import DefaultLayout from '../components/DefaultLayout.vue'

function tryAgain() {
  window.location.reload()
}
</script>

<style scoped>
.error-page {
  min-height: 60vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  text-align: center;
}

.error-content {
  max-width: 500px;
}

.error-image .logo {
  width: 100px;
  height: auto;
  margin-bottom: 2rem;
}

.error-code {
  font-size: 6rem;
  font-weight: bold;
  color: #e74c3c;
  margin: 0;
  line-height: 1;
}

.error-title {
  font-size: 2rem;
  color: #333;
  margin: 1rem 0;
}

.error-message {
  font-size: 1.1rem;
  color: #666;
  margin-bottom: 2rem;
  line-height: 1.6;
}

.error-actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
  flex-wrap: wrap;
}

.btn-primary,
.btn-secondary {
  padding: 0.75rem 2rem;
  text-decoration: none;
  border: none;
  border-radius: 5px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-primary {
  background-color: #e74c3c;
  color: white;
}

.btn-primary:hover {
  background-color: #c0392b;
}

.btn-secondary {
  background-color: transparent;
  color: #3498db;
  border: 2px solid #3498db;
}

.btn-secondary:hover {
  background-color: #3498db;
  color: white;
  text-decoration: none;
}
</style>
