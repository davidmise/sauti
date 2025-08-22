<template>
  <div class="custom-loader-overlay" :class="{ 'fade-out': !show }">
    <div class="loader-content">
      <div class="loader-spinner"></div>
      <div class="loader-text">{{ title }}</div>
      <div class="loader-subtitle">{{ subtitle }}</div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  show: {
    type: Boolean,
    default: true
  },
  title: {
    type: String,
    default: 'Loading'
  },
  subtitle: {
    type: String,
    default: 'Please wait while we load your content'
  }
})
</script>

<style scoped>
/* Loader styles are imported from transitions.css */
</style>
