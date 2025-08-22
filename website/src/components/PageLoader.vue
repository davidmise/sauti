<template>
  <div class="page-loading" v-if="loading">
    <div class="page-loading-spinner"></div>
    <div class="page-loading-text">{{ message }}</div>
  </div>
  <div v-else class="content-fade-in">
    <slot></slot>
  </div>
</template>

<script setup>
defineProps({
  loading: {
    type: Boolean,
    default: false
  },
  message: {
    type: String,
    default: 'Loading content...'
  }
})
</script>

<style scoped>
/* Page loading styles are imported from transitions.css */
</style>
