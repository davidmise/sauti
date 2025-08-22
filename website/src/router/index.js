import { createRouter, createWebHistory } from 'vue-router'

// Import page components
import Home from '../pages/Home.vue'
import About from '../pages/About.vue'
import Contact from '../pages/Contact.vue'
import Donate from '../pages/Donate.vue'
import Gallery from '../pages/Gallery.vue'
import News from '../pages/News.vue'
import Team from '../pages/Team.vue'
import Programs from '../pages/Programs.vue'
import Error404 from '../pages/Error404.vue'
import Error500 from '../pages/Error500.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: Home,
    },
    {
      path: '/about-us',
      name: 'about',
      component: About,
    },
    {
      path: '/contact',
      name: 'contact',
      component: Contact,
    },
    {
      path: '/donate',
      name: 'donate',
      component: Donate,
    },
    {
      path: '/gallery',
      name: 'gallery',
      component: Gallery,
    },
    {
      path: '/news',
      name: 'news',
      component: News,
    },
    {
      path: '/team',
      name: 'team',
      component: Team,
    },
    {
      path: '/programs',
      name: 'programs',
      component: Programs,
    },
    {
      path: '/500',
      name: 'error500',
      component: Error500,
    },
    // 404 catch-all route - must be last
    {
      path: '/:pathMatch(.*)*',
      name: 'NotFound',
      component: Error404,
    },
  ],
})

export default router
