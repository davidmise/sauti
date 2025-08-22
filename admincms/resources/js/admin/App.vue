<template>
  <div id="app">
    <div v-if="!isAuthenticated" class="min-h-screen bg-gray-100">
      <router-view />
    </div>
    <div v-else class="min-h-screen bg-gray-100">
      <AdminLayout>
        <router-view />
      </AdminLayout>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { useAuthStore } from './stores/auth';
import AdminLayout from './components/AdminLayout.vue';

const authStore = useAuthStore();

const isAuthenticated = computed(() => authStore.isAuthenticated);

onMounted(async () => {
  await authStore.checkAuth();
});
</script>

<style>
/* Add any global styles here */
</style>
