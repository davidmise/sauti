# API Integration Usage Guide

## How to Use the New API Services in Vue Components

### 1. Import the Content Service

Replace direct API imports with the content service layer:

```javascript
// OLD WAY (before)
import { fetchPage } from '../services/api'
import fallbackData from '../assets/fallback/news.json'

// NEW WAY (recommended)
import { getNewsContent, getHomeContent, getTeamContent } from '../services/content'
```

### 2. Update Vue Component Examples

#### Home Page Component (`src/pages/Home.vue`)

```vue
<template>
  <DefaultLayout>
    <!-- Carousel Section -->
    <div v-if="content.carousel" class="carousel-container">
      <div v-for="slide in content.carousel.slides" :key="slide.id" class="slide">
        <img :src="slide.image_url" :alt="slide.title" />
        <div class="slide-content">
          <h2>{{ slide.title }}</h2>
          <p>{{ slide.subtitle }}</p>
        </div>
      </div>
    </div>

    <!-- Statistics Counters -->
    <div v-if="content.stats" class="counters-section">
      <div v-for="counter in content.stats.counters" :key="counter.key" class="counter">
        <span :data-count="counter.value">0</span>
        <h3>{{ counter.label }}</h3>
      </div>
    </div>

    <!-- Recent News -->
    <div v-if="content.recentNews" class="news-section">
      <div v-for="article in content.recentNews" :key="article.id" class="news-item">
        <img :src="article.featured_image" :alt="article.title" />
        <h3>{{ article.title }}</h3>
        <p>{{ article.excerpt }}</p>
        <a :href="article.instagram_link" target="_blank">Read More</a>
      </div>
    </div>

    <!-- Fallback content -->
    <div v-if="!isStructuredContent" v-html="content.bodyHtml"></div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getHomeContent } from '../services/content'

const content = ref({})
const loading = ref(true)

// Check if we have structured content or just HTML
const isStructuredContent = computed(() => {
  return content.value.carousel || content.value.stats || content.value.recentNews
})

onMounted(async () => {
  try {
    content.value = await getHomeContent()
  } catch (error) {
    console.error('Failed to load home content:', error)
  } finally {
    loading.value = false
  }
})
</script>
```

#### News Page Component (`src/pages/News.vue`)

```vue
<template>
  <DefaultLayout>
    <div v-if="loading" class="loading">Loading news...</div>
    
    <div v-else-if="newsData.articles" class="news-page">
      <!-- Header -->
      <header class="news-header">
        <h1>{{ newsData.title || 'News & Events' }}</h1>
      </header>

      <!-- News Grid -->
      <div class="news-grid">
        <article 
          v-for="article in newsData.articles" 
          :key="article.id || article.slug"
          class="news-card"
        >
          <img 
            :src="article.featured_image" 
            :alt="article.title"
            class="news-img" 
          />
          <div class="news-content">
            <div class="news-date">{{ formatDate(article.publish_date) }}</div>
            <h3 class="news-title">{{ article.title }}</h3>
            <p class="news-excerpt">{{ article.excerpt }}</p>
            <a 
              :href="article.instagram_link" 
              target="_blank" 
              class="read-more"
            >
              Read More
            </a>
          </div>
        </article>
      </div>

      <!-- Pagination -->
      <div v-if="newsData.pagination && newsData.pagination.total_pages > 1" class="pagination">
        <button 
          v-for="page in newsData.pagination.total_pages" 
          :key="page"
          :class="{ active: page === currentPage }"
          @click="loadPage(page)"
        >
          {{ page }}
        </button>
      </div>
    </div>

    <!-- Fallback to HTML content -->
    <div v-else class="news-page" v-html="newsData.bodyHtml"></div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getNewsContent } from '../services/content'

const newsData = ref({})
const loading = ref(true)
const currentPage = ref(1)

const formatDate = (dateString) => {
  if (!dateString) return ''
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const loadPage = async (page) => {
  loading.value = true
  currentPage.value = page
  try {
    newsData.value = await getNewsContent(page, 12)
  } catch (error) {
    console.error('Failed to load news page:', error)
  } finally {
    loading.value = false
  }
}

onMounted(() => loadPage(1))
</script>

<style scoped>
.news-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 2rem;
  margin: 2rem 0;
}

.news-card {
  background: white;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 5px 15px rgba(0,0,0,0.1);
  transition: transform 0.3s ease;
}

.news-card:hover {
  transform: translateY(-10px);
}

.news-img {
  width: 100%;
  height: 200px;
  object-fit: cover;
}

.news-content {
  padding: 20px;
}

.news-date {
  color: #e74c3c;
  font-size: 14px;
  margin-bottom: 10px;
}

.news-title {
  font-size: 20px;
  margin-bottom: 15px;
  color: #2c3e50;
}

.news-excerpt {
  color: #7f8c8d;
  margin-bottom: 20px;
  line-height: 1.6;
}

.read-more {
  color: #e74c3c;
  font-weight: 600;
  text-decoration: none;
}

.read-more:hover {
  text-decoration: underline;
}

.pagination {
  display: flex;
  justify-content: center;
  gap: 10px;
  margin-top: 2rem;
}

.pagination button {
  padding: 10px 15px;
  border: 1px solid #ddd;
  background: white;
  cursor: pointer;
  border-radius: 5px;
}

.pagination button.active {
  background: #e74c3c;
  color: white;
  border-color: #e74c3c;
}
</style>
```

#### Team Page Component (`src/pages/Team.vue`)

```vue
<template>
  <DefaultLayout>
    <div v-if="loading" class="loading">Loading team...</div>
    
    <div v-else-if="teamData.departments" class="team-page">
      <!-- Header -->
      <header class="team-header">
        <h1>{{ teamData.title || 'Our Team' }}</h1>
      </header>

      <!-- Leadership Section -->
      <section v-if="teamData.departments.leadership" class="team-section">
        <h2>Leadership</h2>
        <div class="team-grid">
          <div 
            v-for="member in teamData.departments.leadership" 
            :key="member.id"
            class="team-member"
          >
            <img :src="member.photo_url" :alt="member.name" class="member-photo" />
            <div class="member-info">
              <h3>{{ member.name }}</h3>
              <p>{{ member.position }}</p>
              <div v-if="member.social_links" class="social-links">
                <a 
                  v-for="(url, platform) in member.social_links" 
                  :key="platform"
                  :href="url" 
                  target="_blank"
                  class="social-link"
                >
                  <i :class="getSocialIcon(platform)"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Management Section -->
      <section v-if="teamData.departments.management" class="team-section">
        <h2>Management</h2>
        <div class="team-grid">
          <div 
            v-for="member in teamData.departments.management" 
            :key="member.id"
            class="team-member"
          >
            <img :src="member.photo_url" :alt="member.name" class="member-photo" />
            <div class="member-info">
              <h3>{{ member.name }}</h3>
              <p>{{ member.position }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Staff Section -->
      <section v-if="teamData.departments.staff" class="team-section">
        <h2>Staff</h2>
        <div class="team-grid">
          <div 
            v-for="member in teamData.departments.staff" 
            :key="member.id"
            class="team-member"
          >
            <img :src="member.photo_url" :alt="member.name" class="member-photo" />
            <div class="member-info">
              <h3>{{ member.name }}</h3>
              <p>{{ member.position }}</p>
            </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Fallback to HTML content -->
    <div v-else class="team-page" v-html="teamData.bodyHtml"></div>
  </DefaultLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import DefaultLayout from '../components/DefaultLayout.vue'
import { getTeamContent } from '../services/content'

const teamData = ref({})
const loading = ref(true)

const getSocialIcon = (platform) => {
  const icons = {
    facebook: 'fa-brands fa-facebook',
    instagram: 'fa-brands fa-instagram',
    youtube: 'fa-brands fa-youtube',
    linkedin: 'fa-brands fa-linkedin'
  }
  return icons[platform] || 'fa-solid fa-link'
}

onMounted(async () => {
  try {
    teamData.value = await getTeamContent()
  } catch (error) {
    console.error('Failed to load team content:', error)
  } finally {
    loading.value = false
  }
})
</script>
```

### 3. Form Submissions

#### Contact Form Example

```vue
<template>
  <form @submit.prevent="submitForm" class="contact-form">
    <div class="form-group">
      <input v-model="form.name" type="text" placeholder="Your Name" required />
    </div>
    <div class="form-group">
      <input v-model="form.email" type="email" placeholder="Your Email" required />
    </div>
    <div class="form-group">
      <input v-model="form.phone" type="tel" placeholder="Your Phone" />
    </div>
    <div class="form-group">
      <input v-model="form.subject" type="text" placeholder="Subject" required />
    </div>
    <div class="form-group">
      <textarea v-model="form.message" placeholder="Your Message" rows="5" required></textarea>
    </div>
    <button type="submit" :disabled="submitting">
      {{ submitting ? 'Submitting...' : 'Send Message' }}
    </button>
    
    <div v-if="result.message" :class="result.success ? 'success' : 'error'">
      {{ result.message }}
    </div>
  </form>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { submitContact } from '../services/content'

const form = reactive({
  name: '',
  email: '',
  phone: '',
  subject: '',
  message: ''
})

const submitting = ref(false)
const result = reactive({
  success: false,
  message: ''
})

const submitForm = async () => {
  submitting.value = true
  result.message = ''

  try {
    const response = await submitContact(form)
    
    if (response.success) {
      result.success = true
      result.message = 'Thank you! Your message has been sent successfully.'
      // Reset form
      Object.keys(form).forEach(key => form[key] = '')
    } else {
      result.success = false
      result.message = response.error || 'Failed to send message. Please try again.'
    }
  } catch (error) {
    result.success = false
    result.message = 'An error occurred. Please try again later.'
  } finally {
    submitting.value = false
  }
}
</script>
```

### 4. Newsletter Subscription Example

```vue
<template>
  <form @submit.prevent="subscribe" class="newsletter-form">
    <input 
      v-model="email" 
      type="email" 
      placeholder="Enter Your Email" 
      required 
    />
    <button type="submit" :disabled="submitting">
      <i class="fa-regular fa-paper-plane"></i>
    </button>
    
    <div v-if="message" :class="success ? 'success' : 'error'">
      {{ message }}
    </div>
  </form>
</template>

<script setup>
import { ref } from 'vue'
import { subscribeToNewsletter } from '../services/content'

const email = ref('')
const submitting = ref(false)
const message = ref('')
const success = ref(false)

const subscribe = async () => {
  submitting.value = true
  message.value = ''

  try {
    const response = await subscribeToNewsletter(email.value)
    
    if (response.success) {
      success.value = true
      message.value = 'Successfully subscribed to newsletter!'
      email.value = ''
    } else {
      success.value = false
      message.value = response.error || 'Subscription failed. Please try again.'
    }
  } catch (error) {
    success.value = false
    message.value = 'An error occurred. Please try again later.'
  } finally {
    submitting.value = false
  }
}
</script>
```

### 5. Environment Variables Setup

Create a `.env.local` file in your project root:

```bash
# Copy from .env.example and update these values
VITE_API_BASE=https://api.sautiyetufoundation.or.tz/api
VITE_FAKE_API=false
VITE_CDN_BASE=https://cdn.sautiyetufoundation.or.tz
```

### 6. Caching and Performance

The content service layer includes automatic caching:

- **Cache Duration**: 15 minutes by default
- **Cache Key Format**: `{page-type}-{parameters}`
- **Cache Clearing**: Call `clearCache()` when needed

```javascript
import { clearCache } from '../services/content'

// Clear cache when user logs in/out or when content updates
clearCache()
```

### 7. Error Handling Best Practices

```javascript
// Always handle loading and error states
const content = ref({})
const loading = ref(true)
const error = ref(null)

onMounted(async () => {
  try {
    loading.value = true
    content.value = await getNewsContent()
  } catch (err) {
    error.value = err.message
    console.error('Failed to load content:', err)
  } finally {
    loading.value = false
  }
})
```

This approach provides:
- ✅ Automatic fallback to static data
- ✅ Built-in caching for performance
- ✅ Structured data when available
- ✅ HTML content when API is unavailable
- ✅ Consistent error handling
- ✅ Easy testing with VITE_FAKE_API flag
