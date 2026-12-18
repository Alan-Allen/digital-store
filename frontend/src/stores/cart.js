import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'

export const useCartStore = defineStore('cart', () => {
  const items = ref(JSON.parse(localStorage.getItem('digital_cart') || '[]'))

  watch(items, (newVal) => {
    localStorage.setItem('digital_cart', JSON.stringify(newVal))
  }, { deep: true })

  const totalCount = computed(() =>
    items.value.reduce((sum, item) => sum + item.quantity, 0)
  )

  const totalAmount = computed(() =>
    items.value.reduce((sum, item) => sum + item.price * item.quantity, 0)
  )

  /**
   * 加入購物車。
   * @returns {{ ok: boolean, message: string }} 讓畫面決定如何提示使用者
   */
  function addItem(product) {
    const existing = items.value.find((item) => item.product_id === product.id)

    if (existing) {
      if (product.type === 'file') {
        return { ok: false, message: '檔案下載型商品每人限購 1 份，已在購物車中。' }
      }
      if (existing.quantity >= product.available_stock) {
        return { ok: false, message: '已達該商品目前最大序號庫存數量。' }
      }
      existing.quantity++
      existing.max_stock = product.available_stock
      return { ok: true, message: `已將「${product.name}」數量增加為 ${existing.quantity}` }
    }

    if (product.type === 'serial_key' && product.available_stock <= 0) {
      return { ok: false, message: '此序號商品已售完。' }
    }

    items.value.push({
      product_id: product.id,
      name: product.name,
      price: Number(product.price),
      type: product.type,
      max_stock: product.type === 'serial_key' ? product.available_stock : 1,
      quantity: 1,
    })
    return { ok: true, message: `已將「${product.name}」加入購物車` }
  }

  function updateQuantity(productId, quantity) {
    const item = items.value.find((entry) => entry.product_id === productId)
    if (!item) return

    if (quantity <= 0) {
      removeItem(productId)
    } else if (item.type === 'file') {
      item.quantity = 1
    } else {
      item.quantity = Math.min(quantity, item.max_stock)
    }
  }

  function removeItem(productId) {
    items.value = items.value.filter((item) => item.product_id !== productId)
  }

  function clearCart() {
    items.value = []
  }

  return { items, totalCount, totalAmount, addItem, updateQuantity, removeItem, clearCart }
})
