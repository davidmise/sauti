<template>
  <DefaultLayout>
    <div v-if="content.bodyHtml" v-html="content.bodyHtml"></div>
    <div v-else>Loading...</div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getGalleryContent } from '../services/content'

const content = ref({})

onMounted(async () => {
  try {
    content.value = await getGalleryContent()
    setTimeout(() => initializeLightbox(), 0)
  } catch (error) {
    console.error('[GALLERY] Error loading content:', error)
  }
})

function initializeLightbox() {
  // Load lightbox script if not already loaded
  if (typeof window !== 'undefined' && !window.lightbox) {
    const script = document.createElement('script')
    script.src = '/Sauti-Yetu-main/lightbox-plus-jquery.js'
    document.head.appendChild(script)
  }
}
</script>

<!-- No extra scoped styles: rely on original CSS -->
