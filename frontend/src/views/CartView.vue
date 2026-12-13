<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useCartStore } from '@/stores/cart'
import apiClient from '@/api/axios'

const cart = useCartStore()
const router = useRouter()
const submitting = ref(false)

const handleCheckout = async () => {
  if (cart.items.length === 0) return
  submitting.value = true
  try {
    const payload = {
      items: cart.items.map((item) => ({
        product_id: item.product_id,
        quantity: item.quantity,
      })),
    }
    const res = await apiClient.post('/orders', payload)
    alert(res.data.message)
    cart.clearCart()
    router.push('/purchases')
  } catch (err) {
    alert(err.response?.data?.message || '結帳失敗，請稍後再試')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
    <h1 class="mb-6 text-3xl font-bold text-[#001137]">我的購物車</h1>
    <div v-if="cart.items.length === 0" class="grid min-h-72 place-items-center rounded-2xl border border-dashed border-slate-300 bg-white text-slate-500">
      購物車目前是空的
    </div>
    <div v-else class="grid gap-6 lg:grid-cols-[1fr_280px]">
      <div class="space-y-3">
        <article
          v-for="item in cart.items"
          :key="item.product_id"
          class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center"
        >
          <div class="grid size-16 shrink-0 place-items-center rounded-xl bg-[#001137] text-lg font-bold text-[#79b8eb]">
            {{ item.type === 'file' ? '檔案' : '序號' }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="text-xs font-bold text-[#5f9dd6]">{{ item.type === 'file' ? '檔案下載型商品' : '限量序號型商品' }}</p>
            <h2 class="mt-1 truncate font-bold text-[#172033]">{{ item.name }}</h2>
            <p class="mt-1 text-sm text-slate-500">NT$ {{ item.price }}</p>
          </div>
          <div class="flex items-center gap-3">
            <input
              v-if="item.type === 'serial_key'"
              type="number"
              min="1"
              :max="item.max_stock"
              :value="item.quantity"
              @change="cart.updateQuantity(item.product_id, Number($event.target.value))"
              class="h-10 w-20 rounded-lg border border-slate-200 px-3 text-center outline-none focus:border-[#5f9dd6]"
            />
            <span v-else class="text-sm text-slate-500">數量 1</span>
            <button
              @click="cart.removeItem(item.product_id)"
              class="h-10 rounded-lg px-3 text-sm text-slate-500 transition hover:bg-red-50 hover:text-red-600"
            >
              移除
            </button>
          </div>
        </article>
      </div>

      <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">應付總金額</p>
        <p class="mt-1 text-3xl font-bold text-[#001137]">NT$ {{ cart.totalAmount }}</p>
        <button
          :disabled="submitting"
          @click="handleCheckout"
          class="mt-5 h-12 w-full rounded-lg bg-[#5f9dd6] px-4 font-bold text-[#001137] transition hover:bg-[#79b8eb] disabled:cursor-wait disabled:opacity-60"
        >
          {{ submitting ? '處理訂單中...' : '確認付款並領取商品' }}
        </button>
      </aside>
    </div>
  </section>
</template>
