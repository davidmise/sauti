<template>
  <DefaultLayout>
    <div v-if="content.bodyHtml" v-html="content.bodyHtml"></div>
    <div v-else>Loading...</div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getDonationContent } from '../services/content'

const content = ref({})

onMounted(async () => {
  try {
    content.value = await getDonationContent()
  } catch (error) {
    console.error('[DONATE] Error loading content:', error)
  }
})
</script>

<!-- No extra scoped styles: rely on original CSS -->
