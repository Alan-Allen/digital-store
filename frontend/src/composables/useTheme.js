import { ref } from 'vue'

const STORAGE_KEY = 'digital_store_theme'
const isDark = ref(false)

function applyTheme(dark) {
  isDark.value = dark
  document.documentElement.classList.toggle('dark', dark)
  const meta = document.querySelector('meta[name="theme-color"]')
  if (meta) {
    meta.setAttribute('content', dark ? '#0a0a0a' : '#ffffff')
  }
}

export function initTheme() {
  const saved = localStorage.getItem(STORAGE_KEY)
  if (saved === 'dark' || saved === 'light') {
    applyTheme(saved === 'dark')
  } else {
    applyTheme(window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false)
  }
}

export function useTheme() {
  const toggleTheme = () => {
    const next = !isDark.value
    localStorage.setItem(STORAGE_KEY, next ? 'dark' : 'light')
    applyTheme(next)
  }

  return { isDark, toggleTheme }
}
