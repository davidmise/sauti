import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

// Import pages
import LoginPage from '../pages/LoginPage.vue';
import DashboardPage from '../pages/DashboardPage.vue';
import UsersPage from '../pages/UsersPage.vue';
import RolesPage from '../pages/RolesPage.vue';
import NewsPage from '../pages/NewsPage.vue';
import SettingsPage from '../pages/SettingsPage.vue';

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: LoginPage,
    meta: { public: true }
  },
  {
    path: '/',
    name: 'Dashboard',
    component: DashboardPage,
    meta: { permission: 'dashboard.view' }
  },
  {
    path: '/users',
    name: 'Users',
    component: UsersPage,
    meta: { permission: 'users.view' }
  },
  {
    path: '/roles',
    name: 'Roles',
    component: RolesPage,
    meta: { permission: 'roles.view' }
  },
  {
    path: '/news',
    name: 'News',
    component: NewsPage,
    meta: { permission: 'news.view' }
  },
  {
    path: '/settings',
    name: 'Settings',
    component: SettingsPage,
    meta: { permission: 'settings.view' }
  }
];

const router = createRouter({
  history: createWebHistory('/admin'),
  routes
});

// Route guard
router.beforeEach(async (to) => {
  const authStore = useAuthStore();

  // Check if route requires authentication
  if (!to.meta.public) {
    if (!authStore.isAuthenticated) {
      return { name: 'Login' };
    }

    // Check permissions
    if (to.meta.permission && !authStore.hasPermission(to.meta.permission)) {
      // Redirect to dashboard or show permission denied
      return { name: 'Dashboard' };
    }
  } else if (to.name === 'Login' && authStore.isAuthenticated) {
    // Redirect authenticated users away from login
    return { name: 'Dashboard' };
  }
});

export default router;
