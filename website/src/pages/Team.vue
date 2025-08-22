<template>
  <DefaultLayout>
    <div v-if="content.bodyHtml" v-html="content.bodyHtml"></div>
    <div v-else>Loading...</div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getTeamContent } from '../services/content'

const content = ref({})

onMounted(async () => {
  try {
    content.value = await getTeamContent()
  } catch (error) {
    console.error('[TEAM] Error loading content:', error)
  }
})
</script>

<!-- No extra scoped styles: rely on original CSS -->
