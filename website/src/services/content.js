/**
 * Content Service Layer
 *
 * This service layer provides high-level functions for Vue components
 * to fetch content with proper fallback handling and caching.
 */

import {
  fetchHomePage,
  fetchNews,
  fetchNewsArticle,
  fetchRecentNews,
  fetchTeam,
  fetchPrograms,
  fetchGallery,
  fetchContact,
  fetchDonationInfo,
  fetchStats,
  fetchPage // Legacy fallback
} from './api.js'

// Import fallback data
import homeData from '../assets/fallback/index.json'
import newsData from '../assets/fallback/news.json'
import teamData from '../assets/fallback/team.json'
import programsData from '../assets/fallback/programs.json'
import galleryData from '../assets/fallback/gallery.json'
import contactData from '../assets/fallback/contact.json'
import donateData from '../assets/fallback/donate.json'
import aboutUsData from '../assets/fallback/about-us.json'

/**
 * Simple in-memory cache with TTL
 */
class SimpleCache {
  constructor(ttlMinutes = 15) {
    this.cache = new Map()
    this.ttl = ttlMinutes * 60 * 1000
  }

  set(key, value) {
    this.cache.set(key, {
      value,
      timestamp: Date.now()
    })
  }

  get(key) {
    const item = this.cache.get(key)
    if (!item) return null

    if (Date.now() - item.timestamp > this.ttl) {
      this.cache.delete(key)
      return null
    }

    return item.value
  }

  clear() {
    this.cache.clear()
  }
}

const cache = new SimpleCache(15) // 15 minutes cache

/**
 * Load content with API-first approach and fallback
 * @param {string} cacheKey - Cache key
 * @param {Function} apiFunction - API function to call
 * @param {Object} fallbackData - Fallback data
 * @param {string} logContext - Context for logging
 * @returns {Promise<Object>} Content data
 */
async function loadContentWithFallback(cacheKey, apiFunction, fallbackData, logContext) {
  // Check if we should use fake API (fallback mode)
  const useFakeApi = import.meta.env.VITE_FAKE_API === 'true'

  if (useFakeApi) {
    if (import.meta.env.DEV) {
      console.log(`[${logContext}] Using fallback data (VITE_FAKE_API=true)`)
    }
    return fallbackData
  }

  // Check cache first
  const cached = cache.get(cacheKey)
  if (cached) {
    if (import.meta.env.DEV) {
      console.log(`[${logContext}] Using cached data`)
    }
    return cached
  }

  try {
    // Try API first
    const apiData = await apiFunction()
    if (apiData && Object.keys(apiData).length > 0) {
      cache.set(cacheKey, apiData)
      if (import.meta.env.DEV) {
        console.log(`[${logContext}] Using API data`)
      }
      return apiData
    }
  } catch (error) {
    if (import.meta.env.DEV) {
      console.warn(`[${logContext}] API error, falling back:`, error.message)
    }
  }

  // Fallback to static data
  if (import.meta.env.DEV) {
    console.log(`[${logContext}] Using fallback data`)
  }
  cache.set(cacheKey, fallbackData)
  return fallbackData
}

/**
 * Home page content service
 */
export async function getHomeContent() {
  return await loadContentWithFallback(
    'home-content',
    fetchHomePage,
    homeData,
    'HOME'
  )
}

/**
 * News content service
 * @param {number} page - Page number
 * @param {number} limit - Items per page
 */
export async function getNewsContent(page = 1, limit = 12) {
  const cacheKey = `news-${page}-${limit}`

  return await loadContentWithFallback(
    cacheKey,
    () => fetchNews(page, limit),
    {
      ...newsData,
      articles: extractNewsFromFallback(newsData),
      pagination: {
        current_page: page,
        total_pages: 1,
        total_items: 3,
        per_page: limit
      }
    },
    'NEWS'
  )
}

/**
 * Single news article service
 * @param {string} slug - Article slug
 */
export async function getNewsArticle(slug) {
  return await loadContentWithFallback(
    `news-article-${slug}`,
    () => fetchNewsArticle(slug),
    null, // No fallback for individual articles
    'NEWS_ARTICLE'
  )
}

/**
 * Recent news for homepage
 * @param {number} limit - Number of articles
 */
export async function getRecentNews(limit = 3) {
  return await loadContentWithFallback(
    `recent-news-${limit}`,
    () => fetchRecentNews(limit),
    extractNewsFromFallback(newsData).slice(0, limit),
    'RECENT_NEWS'
  )
}

/**
 * Team content service
 */
export async function getTeamContent() {
  return await loadContentWithFallback(
    'team-content',
    fetchTeam,
    {
      ...teamData,
      departments: extractTeamDepartments(teamData),
      allMembers: extractTeamMembers(teamData)
    },
    'TEAM'
  )
}

/**
 * Programs content service
 */
export async function getProgramsContent() {
  return await loadContentWithFallback(
    'programs-content',
    fetchPrograms,
    {
      ...programsData,
      services: extractServicesFromFallback(programsData)
    },
    'PROGRAMS'
  )
}

/**
 * Gallery content service
 * @param {Object} params - Query parameters
 */
export async function getGalleryContent(params = {}) {
  const cacheKey = `gallery-${JSON.stringify(params)}`

  return await loadContentWithFallback(
    cacheKey,
    () => fetchGallery(params),
    {
      ...galleryData,
      images: extractGalleryImages(galleryData),
      albums: []
    },
    'GALLERY'
  )
}

/**
 * Contact information service
 */
export async function getContactContent() {
  return await loadContentWithFallback(
    'contact-content',
    fetchContact,
    contactData,
    'CONTACT'
  )
}

/**
 * Donation information service
 */
export async function getDonationContent() {
  return await loadContentWithFallback(
    'donation-content',
    fetchDonationInfo,
    {
      ...donateData,
      bankDetails: extractBankDetails(donateData),
      mobileMoneyMethods: extractMobileMoneySteps(donateData)
    },
    'DONATION'
  )
}

/**
 * Organization statistics service
 */
export async function getStatsContent() {
  return await loadContentWithFallback(
    'stats-content',
    fetchStats,
    extractStatsFromFallback(homeData),
    'STATS'
  )
}

/**
 * Legacy page content service (backward compatibility)
 * @param {string} slug - Page slug
 */
export async function getPageContent(slug) {
  const fallbackMap = {
    'home': homeData,
    'index': homeData,
    'news': newsData,
    'team': teamData,
    'programs': programsData,
    'gallery': galleryData,
    'contact': contactData,
    'donate': donateData,
    'about-us': aboutUsData
  }

  return await loadContentWithFallback(
    `page-${slug}`,
    () => fetchPage(slug),
    fallbackMap[slug] || {},
    `PAGE_${slug.toUpperCase()}`
  )
}

// ==================== HELPER FUNCTIONS ====================

/**
 * Extract news articles from fallback HTML
 */
function extractNewsFromFallback(_newsData) {
  // Parse the HTML to extract news items
  // This is a simplified version - in a real scenario, you might want to
  // store structured data instead of parsing HTML
  return [
    {
      id: 1,
      slug: 'visit-nishike-mkono-institute',
      title: 'A visit To Nishike Mkono Institute in Tanzania',
      excerpt: 'Earlier on this day leaders in Sauti Yetu Foundation\'s Kasulu sub-office...',
      featured_image: '/Sauti-Yetu-main/blog1.jpg',
      publish_date: '2025-04-22',
      instagram_link: 'https://www.instagram.com/sautiyetufoundation'
    },
    {
      id: 2,
      slug: 'women-with-disabilities-forums',
      title: 'Women With Disabilities Engaging In Women\'s Forums',
      excerpt: 'Tanzanian women\'s communities have been urged to engage and trust women with disabilities...',
      featured_image: '/Sauti-Yetu-main/iwaria.jpg',
      publish_date: '2025-03-08',
      instagram_link: 'https://www.instagram.com/sautiyetufoundation'
    },
    {
      id: 3,
      slug: 'abeid-karume-commemoration',
      title: 'Joining Nation In Abeid Karume Death Commemoration',
      excerpt: 'Sauti Yetu Foundation Participated in the commemoration of the anniversary...',
      featured_image: '/Sauti-Yetu-main/blog3.jpg',
      publish_date: '2025-04-07',
      instagram_link: 'https://www.instagram.com/sautiyetufoundation'
    }
  ]
}

/**
 * Extract team departments from fallback data
 */
function extractTeamDepartments(teamData) {
  // This would parse the HTML to extract team member information
  // For now, returning structured data based on the fallback content
  return {
    leadership: [
      {
        id: 1,
        name: 'Hon. Hajjat Riziki',
        position: 'Org. Chairperson',
        photo_url: '/Sauti-Yetu-main/mheshimiwa.jpg',
        social_links: {
          facebook: '#',
          instagram: 'https://www.instagram.com/sautiyetufoundation',
          youtube: 'https://youtube.com/@sautiyetutv8889'
        }
      },
      {
        id: 2,
        name: 'Mathew Kiondo',
        position: 'Board Chairperson',
        photo_url: '/Sauti-Yetu-main/Mathew Kiondo.jpg',
        social_links: {
          facebook: '#',
          instagram: 'https://www.instagram.com/sautiyetufoundation',
          youtube: 'https://youtube.com/@sautiyetutv8889'
        }
      }
    ],
    management: [
      {
        id: 3,
        name: 'Issa Kambi',
        position: 'Director',
        photo_url: '/Sauti-Yetu-main/director1.jpg'
      }
    ],
    staff: [
      {
        id: 4,
        name: 'Tatu Hussein',
        position: 'Field Officer',
        photo_url: '/Sauti-Yetu-main/Tatu Hussein Mwangu.jpg'
      }
    ]
  }
}

/**
 * Extract all team members as flat array
 */
function extractTeamMembers(teamData) {
  const departments = extractTeamDepartments(teamData)
  return [
    ...departments.leadership,
    ...departments.management,
    ...departments.staff
  ]
}

/**
 * Extract services from programs fallback data
 */
function extractServicesFromFallback(programsData) {
  return [
    {
      id: 1,
      slug: 'educational-support',
      name: 'Educational Support',
      description: 'We provide educational support to empower people with disabilities...',
      icon_class: 'fa-solid fa-user-graduate',
      category: 'education'
    },
    {
      id: 2,
      slug: 'health-wellness',
      name: 'Health And Wellness',
      description: 'We empower people with disabilities through dedicated health programs...',
      icon_class: 'fa-solid fa-user-doctor',
      category: 'health'
    },
    {
      id: 3,
      slug: 'community-engagement',
      name: 'Community Engagement',
      description: 'We support people with disabilities through community engagement...',
      icon_class: 'fa-solid fa-wheelchair',
      category: 'community'
    },
    {
      id: 4,
      slug: 'advocacy-legal-aid',
      name: 'Advocacy And Legal Aid',
      description: 'Our organization empowers people with disabilities by ensuring their rights...',
      icon_class: 'fa-solid fa-scale-balanced',
      category: 'advocacy'
    },
    {
      id: 5,
      slug: 'employment-assistance',
      name: 'Employment Assistance',
      description: 'Sauti Yetu Foundation empowers people with disabilities through tailored employment...',
      icon_class: 'fa-solid fa-user-tie',
      category: 'employment'
    },
    {
      id: 6,
      slug: 'collaboration',
      name: 'Collaboration',
      description: 'Sauti Yetu Foundation builds impactful partnerships to empower people...',
      icon_class: 'fa-regular fa-handshake',
      category: 'partnership'
    }
  ]
}

/**
 * Extract gallery images from fallback data
 */
function extractGalleryImages(galleryData) {
  return galleryData.images.filter(img => img !== '/Sauti-Yetu-main/sylogo1.png').map((img, index) => ({
    id: index + 1,
    title: `Sauti Yetu Foundation`,
    image_url: img,
    thumbnail_url: img,
    alt_text: 'Sauti Yetu Foundation',
    album: null
  }))
}

/**
 * Extract bank details from donation fallback data
 */
function extractBankDetails(donateData) {
  return {
    bank_name: 'NMB Bank',
    account_number: '51710082625',
    account_name: 'Sauti Yetu Foundation'
  }
}

/**
 * Extract mobile money steps from donation fallback data
 */
function extractMobileMoneySteps(donateData) {
  return [
    {
      name: 'M-Pesa',
      steps: [
        'Dial *150*00#',
        'Select 1 > Send Money',
        'Select 3 > To Bank',
        'Select 2 > NMB',
        'Select 1> Enter Reference',
        'Account No. 51710082625',
        'Enter Amount',
        'Enter PIN',
        'Press 1 To Accept'
      ]
    },
    {
      name: 'Airtel Money',
      steps: [
        'Dial *150*60#',
        'Select 1 > Send Money',
        'Select 4 > Send To Bank',
        'Select 1 > NMB',
        'Account No. 51710082625',
        'Enter Amount',
        'Enter PIN',
        'Press 1 To Accept'
      ]
    }
  ]
}

/**
 * Extract statistics from home page fallback data
 */
function extractStatsFromFallback(homeData) {
  return {
    counters: [
      { key: 'students', value: '5000+', label: 'Students' },
      { key: 'schools', value: '200+', label: 'Schools' },
      { key: 'individuals', value: '3000+', label: 'Individuals' },
      { key: 'families', value: '2000+', label: 'Families' }
    ]
  }
}

// ==================== FORM SUBMISSION SERVICES ====================

/**
 * Submit contact form
 * @param {Object} formData - Contact form data
 */
export async function submitContact(formData) {
  try {
    const { submitContactForm } = await import('./api.js')
    const response = await submitContactForm(formData)
    return { success: true, data: response }
  } catch (error) {
    console.error('[CONTACT] Submission failed:', error)
    return {
      success: false,
      error: error.message || 'Failed to submit contact form'
    }
  }
}

/**
 * Subscribe to newsletter
 * @param {string} email - Email address
 */
export async function subscribeToNewsletter(email) {
  try {
    const { subscribeNewsletter } = await import('./api.js')
    const response = await subscribeNewsletter(email)
    return { success: true, data: response }
  } catch (error) {
    console.error('[NEWSLETTER] Subscription failed:', error)
    return {
      success: false,
      error: error.message || 'Failed to subscribe to newsletter'
    }
  }
}

/**
 * Submit donation record
 * @param {Object} donationData - Donation information
 */
export async function submitDonationRecord(donationData) {
  try {
    const { submitDonation } = await import('./api.js')
    const response = await submitDonation(donationData)
    return { success: true, data: response }
  } catch (error) {
    console.error('[DONATION] Submission failed:', error)
    return {
      success: false,
      error: error.message || 'Failed to record donation'
    }
  }
}

/**
 * Clear all cached data
 */
export function clearCache() {
  cache.clear()
  if (import.meta.env.DEV) {
    console.log('[CACHE] All cached data cleared')
  }
}
