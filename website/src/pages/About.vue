<template>
  <DefaultLayout>
    <!-- Render original static HTML (headers + section) directly for pixel parity -->
    <div v-if="content.bodyHtml" v-html="content.bodyHtml"></div>
    <div v-else>Loading...</div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getPageContent } from '../services/content'

const content = ref({})

onMounted(async () => {
  try {
    content.value = await getPageContent('about-us')
  } catch (e) {
    console.error('[ABOUT] Fallback content used:', e)
  }
})
</script>

<!-- No extra scoped styles: rely solely on original global styles (styles.css) -->
