import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import axios from 'axios';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null);
  const loading = ref(false);

  const isAuthenticated = computed(() => !!user.value);
  const permissions = computed(() => user.value?.permissions || []);

  const hasPermission = (permission) => {
    if (!user.value) return false;
    if (user.value.is_super_admin) return true;
    return permissions.value.some(p => p.name === permission);
  };

  const hasAnyPermission = (perms) => {
    if (!user.value) return false;
    if (user.value.is_super_admin) return true;
    return perms.some(perm => hasPermission(perm));
  };

  const login = async (credentials) => {
    loading.value = true;
    try {
      console.log('Attempting login with credentials:', { email: credentials.email, password: '***' });

      const response = await axios.post('/api/admin/login', credentials);

      console.log('Login response:', response.data);

      if (response.data.status === 'success') {
        user.value = response.data.data.user;
        const token = response.data.data.token;

        // Store token and set as default authorization header
        localStorage.setItem('admin_token', token);
        axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;

        return { success: true };
      } else {
        return {
          success: false,
          message: response.data.message || 'Login failed'
        };
      }
    } catch (error) {
      console.error('Login error:', error);

      if (error.response) {
        console.error('Error response data:', error.response.data);
        console.error('Error response status:', error.response.status);
      }

      let message = 'Login failed. Please try again.';

      if (error.response?.data?.errors?.email) {
        message = error.response.data.errors.email[0];
      } else if (error.response?.data?.message) {
        message = error.response.data.message;
      }

      return { success: false, message };
    } finally {
      loading.value = false;
    }
  };

  const logout = async () => {
    loading.value = true;
    try {
      await axios.post('/api/admin/logout');

      // Clear token and auth header
      localStorage.removeItem('admin_token');
      delete axios.defaults.headers.common['Authorization'];

      user.value = null;
      return { success: true };
    } catch (error) {
      console.error('Logout error:', error);

      // Clear local state anyway
      localStorage.removeItem('admin_token');
      delete axios.defaults.headers.common['Authorization'];
      user.value = null;

      return { success: true };
    } finally {
      loading.value = false;
    }
  };

  const checkAuth = async () => {
    loading.value = true;
    try {
      // Check if token exists
      const token = localStorage.getItem('admin_token');
      if (!token) {
        user.value = null;
        return;
      }

      // Set token in header
      axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;

      const response = await axios.get('/api/admin/me');
      if (response.data.status === 'success') {
        user.value = response.data.data.user;
      } else {
        // Token invalid, clear it
        localStorage.removeItem('admin_token');
        delete axios.defaults.headers.common['Authorization'];
        user.value = null;
      }
    } catch (error) {
      // Token invalid, clear it
      localStorage.removeItem('admin_token');
      delete axios.defaults.headers.common['Authorization'];
      user.value = null;
    } finally {
      loading.value = false;
    }
  };

  return {
    user,
    loading,
    isAuthenticated,
    permissions,
    hasPermission,
    hasAnyPermission,
    login,
    logout,
    checkAuth,
  };
});
