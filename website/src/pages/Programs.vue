<template>
  <DefaultLayout>
    <div v-if="content.bodyHtml" v-html="content.bodyHtml"></div>
    <div v-else>Loading...</div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getProgramsContent } from '../services/content'

const content = ref({})

onMounted(async () => {
  try {
    content.value = await getProgramsContent()
  } catch (error) {
    console.error('[PROGRAMS] Error loading content:', error)
  }
})
</script>

<!-- No extra scoped styles: rely on original CSS -->
