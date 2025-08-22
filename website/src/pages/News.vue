<template>
  <DefaultLayout>
    <div v-if="content.bodyHtml" v-html="content.bodyHtml"></div>
    <div v-else>Loading...</div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getNewsContent } from '../services/content'

const content = ref({})

onMounted(async () => {
  try {
    content.value = await getNewsContent()
  } catch (error) {
    console.error('[NEWS] Error loading content:', error)
  }
})
</script>

<!-- No extra scoped styles: original inline styles are part of fallback content -->
