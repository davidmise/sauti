<template>
  <DefaultLayout>
    <div v-if="content.bodyHtml" v-html="content.bodyHtml"></div>
    <div v-else>Loading...</div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getHomeContent } from '../services/content'

const content = ref({})

onMounted(async () => {
  try {
    content.value = await getHomeContent()
    // Initialize Bootstrap components after content injection
    setTimeout(() => initializeBootstrapComponents(), 0)
  } catch (error) {
    console.error('[HOME] Error loading content:', error)
  }
})

function initializeBootstrapComponents() {
  // Re-initialize Bootstrap carousel after content loads
  if (typeof window !== 'undefined' && window.bootstrap) {
    const carouselElement = document.querySelector('#carouselExampleCaptions')
    if (carouselElement) {
      new window.bootstrap.Carousel(carouselElement)
    }
  }

  // Initialize counter animations
  const counters = document.querySelectorAll('.counters span')
  const container = document.querySelector('.counters')

  if (!container || counters.length === 0) return

  let activated = false

  const handleScroll = () => {
    if (
      window.pageYOffset > container.offsetTop - container.offsetHeight - 200 &&
      activated === false
    ) {
      counters.forEach((counter) => {
        counter.innerText = 0

        // Extract numeric part from data-count (remove "+")
        const rawTarget = counter.dataset.count
        const target = parseInt(rawTarget.replace('+', ''))
        const hasPlus = rawTarget.includes('+')

        let count = 0
        const increment = Math.ceil(target / 100)

        function updateCount() {
          count += increment
          if (count < target) {
            counter.innerText = count + (hasPlus ? '+' : '')
            setTimeout(updateCount, 20)
          } else {
            counter.innerText = target + (hasPlus ? '+' : '')
          }
        }

        updateCount()
      })

      activated = true
    } else if (
      (window.pageYOffset < container.offsetTop - container.offsetHeight - 500 ||
        window.pageYOffset === 0) &&
      activated === true
    ) {
      counters.forEach((counter) => {
        counter.innerText = '0'
      })
      activated = false
    }
  }

  window.addEventListener('scroll', handleScroll)
}
</script>

<!-- No extra scoped styles: rely on original CSS -->
