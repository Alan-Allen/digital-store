import axios from 'axios';

const apiClient = axios.create({
  // 搭配 Vite Proxy，直接寫相對路徑 /api 即可
  baseURL: '/api',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
});

// 預留未來接入 Laravel Sanctum 的請求攔截器
apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default apiClient;
