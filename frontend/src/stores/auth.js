import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import apiClient from '@/api/axios'

const TOKEN_KEY = 'auth_token'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem(TOKEN_KEY))
  const user = ref(null)
  const roles = ref([])

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => roles.value.includes('admin'))

  function setAuth(data) {
    token.value = data.token
    user.value = data.user
    roles.value = data.roles || []
    localStorage.setItem(TOKEN_KEY, data.token)
  }

  function clearAuth() {
    token.value = null
    user.value = null
    roles.value = []
    localStorage.removeItem(TOKEN_KEY)
  }

  async function login(credentials) {
    const res = await apiClient.post('/login', credentials)
    setAuth(res.data)
    return res.data
  }

  async function register(payload) {
    const res = await apiClient.post('/register', payload)
    setAuth(res.data)
    return res.data
  }

  async function logout() {
    try {
      await apiClient.post('/logout')
    } finally {
      clearAuth()
    }
  }

  async function fetchUser() {
    if (!token.value) return
    try {
      const res = await apiClient.get('/me')
      user.value = res.data.user
      roles.value = res.data.roles || []
    } catch {
      clearAuth()
    }
  }

  return {
    token,
    user,
    roles,
    isAuthenticated,
    isAdmin,
    login,
    register,
    logout,
    fetchUser,
    clearAuth,
  }
})
