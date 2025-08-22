import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE || 'https://api.sautiyetufoundation.or.tz/api',
  timeout: 10000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
})

// Add request interceptor for authentication if needed
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('api_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => Promise.reject(error)
)

// Add response interceptor for error handling
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (import.meta.env.DEV) {
      console.error(`[API Error] ${error.config?.url}:`, error.message)
    }
    return Promise.reject(error)
  }
)

// ==================== CORE PAGE API FUNCTIONS ====================

/**
 * Fetch basic page content (legacy support)
 * @param {string} slug - Page slug
 * @returns {Promise<Object|null>} Page data or null
 */
export async function fetchPage(slug) {
  if (import.meta.env.VITE_FAKE_API === 'true') {
    if (import.meta.env.DEV) {
      console.warn(`[API] Simulating failure for ${slug} (VITE_FAKE_API=true)`)
    }
    return null
  }

  try {
    const res = await api.get(`/pages/${slug}`)
    if (!res.data || Object.keys(res.data).length === 0) {
      if (import.meta.env.DEV) {
        console.warn(`[API] Empty response for ${slug}`)
      }
      return null
    }
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn(`[API] Failed to fetch ${slug}:`, err.message)
    }
    return null
  }
}

// ==================== HOME PAGE API ====================

/**
 * Fetch home page content including carousel, stats, and recent news
 * @returns {Promise<Object|null>} Home page data
 */
export async function fetchHomePage() {
  try {
    const [pageData, carouselData, statsData, recentNews] = await Promise.all([
      api.get('/pages/home'),
      api.get('/content/carousel'),
      api.get('/stats/counters'),
      api.get('/news/recent?limit=3')
    ])

    return {
      title: pageData.data.title,
      bodyHtml: pageData.data.bodyHtml,
      carousel: carouselData.data,
      stats: statsData.data,
      recentNews: recentNews.data,
      images: pageData.data.images,
      meta: pageData.data.meta
    }
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch home page:', err.message)
    }
    return null
  }
}

// ==================== NEWS & BLOG API ====================

/**
 * Fetch all news articles with pagination
 * @param {number} page - Page number
 * @param {number} limit - Items per page
 * @returns {Promise<Object|null>} News data with pagination
 */
export async function fetchNews(page = 1, limit = 12) {
  try {
    const res = await api.get('/news', {
      params: { page, limit, status: 'published' }
    })
    return {
      articles: res.data.data,
      pagination: res.data.pagination,
      meta: res.data.meta
    }
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch news:', err.message)
    }
    return null
  }
}

/**
 * Fetch single news article by slug
 * @param {string} slug - Article slug
 * @returns {Promise<Object|null>} Article data
 */
export async function fetchNewsArticle(slug) {
  try {
    const res = await api.get(`/news/${slug}`)
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn(`[API] Failed to fetch article ${slug}:`, err.message)
    }
    return null
  }
}

/**
 * Fetch recent news for homepage
 * @param {number} limit - Number of articles
 * @returns {Promise<Array>} Recent articles
 */
export async function fetchRecentNews(limit = 3) {
  try {
    const res = await api.get('/news/recent', {
      params: { limit, status: 'published' }
    })
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch recent news:', err.message)
    }
    return []
  }
}

// ==================== TEAM API ====================

/**
 * Fetch team members organized by departments
 * @returns {Promise<Object|null>} Team data organized by departments
 */
export async function fetchTeam() {
  try {
    const res = await api.get('/team/members')
    return {
      title: 'Our Team - Sauti Yetu Foundation',
      departments: res.data.departments, // Leadership, Management, Staff
      allMembers: res.data.members,
      meta: res.data.meta
    }
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch team:', err.message)
    }
    return null
  }
}

/**
 * Fetch single team member by ID
 * @param {string|number} id - Member ID
 * @returns {Promise<Object|null>} Member data
 */
export async function fetchTeamMember(id) {
  try {
    const res = await api.get(`/team/members/${id}`)
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn(`[API] Failed to fetch team member ${id}:`, err.message)
    }
    return null
  }
}

// ==================== PROGRAMS/SERVICES API ====================

/**
 * Fetch all programs/services
 * @returns {Promise<Object|null>} Programs data
 */
export async function fetchPrograms() {
  try {
    const res = await api.get('/programs')
    return {
      title: 'Programs - Sauti Yetu Foundation',
      services: res.data.services,
      categories: res.data.categories,
      meta: res.data.meta
    }
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch programs:', err.message)
    }
    return null
  }
}

/**
 * Fetch single program by slug
 * @param {string} slug - Program slug
 * @returns {Promise<Object|null>} Program data
 */
export async function fetchProgram(slug) {
  try {
    const res = await api.get(`/programs/${slug}`)
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn(`[API] Failed to fetch program ${slug}:`, err.message)
    }
    return null
  }
}

// ==================== GALLERY API ====================

/**
 * Fetch gallery images with optional filtering
 * @param {Object} params - Query parameters
 * @returns {Promise<Object|null>} Gallery data
 */
export async function fetchGallery(params = {}) {
  try {
    const res = await api.get('/gallery', { params })
    return {
      title: 'Gallery - Sauti Yetu Foundation',
      images: res.data.images,
      albums: res.data.albums,
      pagination: res.data.pagination,
      meta: res.data.meta
    }
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch gallery:', err.message)
    }
    return null
  }
}

/**
 * Fetch images by album
 * @param {string} albumSlug - Album slug
 * @param {number} page - Page number
 * @returns {Promise<Object|null>} Album data
 */
export async function fetchGalleryAlbum(albumSlug, page = 1) {
  try {
    const res = await api.get(`/gallery/albums/${albumSlug}`, {
      params: { page }
    })
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn(`[API] Failed to fetch album ${albumSlug}:`, err.message)
    }
    return null
  }
}

// ==================== CONTACT & ABOUT API ====================

/**
 * Fetch contact information
 * @returns {Promise<Object|null>} Contact data
 */
export async function fetchContact() {
  try {
    const res = await api.get('/contact/info')
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch contact info:', err.message)
    }
    return null
  }
}

/**
 * Submit contact form
 * @param {Object} formData - Contact form data
 * @returns {Promise<Object|null>} Submission response
 */
export async function submitContactForm(formData) {
  try {
    const res = await api.post('/contact/submit', formData)
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to submit contact form:', err.message)
    }
    throw err
  }
}

/**
 * Fetch about page content
 * @returns {Promise<Object|null>} About page data
 */
export async function fetchAbout() {
  try {
    const res = await api.get('/pages/about')
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch about page:', err.message)
    }
    return null
  }
}

// ==================== DONATION API ====================

/**
 * Fetch donation information and payment methods
 * @returns {Promise<Object|null>} Donation data
 */
export async function fetchDonationInfo() {
  try {
    const res = await api.get('/donations/info')
    return {
      title: 'Donate - Sauti Yetu Foundation',
      paymentMethods: res.data.paymentMethods,
      bankDetails: res.data.bankDetails,
      mobileMoneySteps: res.data.mobileMoneySteps,
      meta: res.data.meta
    }
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch donation info:', err.message)
    }
    return null
  }
}

/**
 * Submit donation record
 * @param {Object} donationData - Donation information
 * @returns {Promise<Object>} Donation response
 */
export async function submitDonation(donationData) {
  try {
    const res = await api.post('/donations/submit', donationData)
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to submit donation:', err.message)
    }
    throw err
  }
}

// ==================== STATISTICS & METRICS API ====================

/**
 * Fetch organization statistics for counters
 * @returns {Promise<Object|null>} Statistics data
 */
export async function fetchStats() {
  try {
    const res = await api.get('/stats/counters')
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch stats:', err.message)
    }
    return null
  }
}

/**
 * Fetch detailed analytics data (admin only)
 * @returns {Promise<Object|null>} Analytics data
 */
export async function fetchAnalytics() {
  try {
    const res = await api.get('/admin/analytics')
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Failed to fetch analytics:', err.message)
    }
    return null
  }
}

// ==================== SEARCH API ====================

/**
 * Search across all content types
 * @param {string} query - Search query
 * @param {Object} filters - Search filters
 * @returns {Promise<Object|null>} Search results
 */
export async function searchContent(query, filters = {}) {
  try {
    const res = await api.get('/search', {
      params: { q: query, ...filters }
    })
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Search failed:', err.message)
    }
    return null
  }
}

// ==================== NEWSLETTER API ====================

/**
 * Subscribe to newsletter
 * @param {string} email - Email address
 * @returns {Promise<Object>} Subscription response
 */
export async function subscribeNewsletter(email) {
  try {
    const res = await api.post('/newsletter/subscribe', { email })
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Newsletter subscription failed:', err.message)
    }
    throw err
  }
}

// ==================== ADMIN API (if needed) ====================

/**
 * Admin authentication
 * @param {Object} credentials - Login credentials
 * @returns {Promise<Object>} Auth response
 */
export async function adminLogin(credentials) {
  try {
    const res = await api.post('/admin/login', credentials)
    if (res.data.token) {
      localStorage.setItem('api_token', res.data.token)
    }
    return res.data
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Admin login failed:', err.message)
    }
    throw err
  }
}

/**
 * Admin logout
 * @returns {Promise<void>}
 */
export async function adminLogout() {
  try {
    await api.post('/admin/logout')
    localStorage.removeItem('api_token')
  } catch (err) {
    if (import.meta.env.DEV) {
      console.warn('[API] Admin logout failed:', err.message)
    }
    localStorage.removeItem('api_token')
  }
}

export default api
