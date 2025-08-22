<script setup>
// No global loader or transitions to match original static site behavior
</script>

<template>
  <router-view />
</template>

<style>
/* Ensure Bootstrap CSS is loaded */
@import url('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css');
@import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css');

/* Load the original site CSS */
@import url('/Sauti-Yetu-main/styles.css');
@import url('/Sauti-Yetu-main/lightbox.css');

/* No additional global overrides beyond original site assets */
</style>
