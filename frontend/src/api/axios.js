import axios from 'axios'

const apiClient = axios.create({
  // 搭配 Vite Proxy，直接寫相對路徑 /api 即可
  baseURL: '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

// 請求攔截器：自動帶入 Laravel Sanctum Bearer Token
apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// 回應攔截器：遇到 401 時清除登入狀態並導向登入頁
apiClient.interceptors.response.use(
  (response) => response,
  async (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')

      const [{ useAuthStore }, { default: router }] = await Promise.all([
        import('@/stores/auth'),
        import('@/router'),
      ])
      useAuthStore().clearAuth()

      const url = error.config?.url || ''
      const isAuthEndpoint = url.includes('/login') || url.includes('/register')
      if (!isAuthEndpoint && router.currentRoute.value.path !== '/login') {
        router.push({
          path: '/login',
          query: { redirect: router.currentRoute.value.fullPath },
        })
      }
    }

    return Promise.reject(error)
  },
)

export default apiClient
