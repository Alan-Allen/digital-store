import { reactive } from 'vue'

const state = reactive({ items: [] })
let seed = 0

/** 全域輕量提示訊息，取代瀏覽器原生 alert() */
export function useToast() {
  const show = (message, type = 'info', duration = 3000) => {
    const id = ++seed
    state.items.push({ id, message, type })
    setTimeout(() => {
      state.items = state.items.filter((item) => item.id !== id)
    }, duration)
  }

  return {
    toasts: state,
    success: (message) => show(message, 'success'),
    error: (message) => show(message, 'error', 4500),
    info: (message) => show(message, 'info'),
  }
}
