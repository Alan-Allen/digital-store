<script setup>
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import apiClient from '@/api/axios'
import { formatPrice, getErrorMessage } from '@/utils/format'

const cart = useCartStore()
const auth = useAuthStore()
const router = useRouter()
const toast = useToast()
const submitting = ref(false)

const handleCheckout = async () => {
  if (cart.items.length === 0) return
  if (!auth.isAuthenticated) {
    toast.error('請先登入後再結帳')
    router.push({ path: '/login', query: { redirect: '/cart' } })
    return
  }
  submitting.value = true
  try {
    const payload = {
      items: cart.items.map((item) => ({
        product_id: item.product_id,
        quantity: item.quantity,
      })),
    }
    const res = await apiClient.post('/orders', payload)
    toast.success(res.data.message)
    cart.clearCart()
    router.push('/purchases')
  } catch (err) {
    toast.error(getErrorMessage(err, '結帳失敗，請稍後再試'))
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section>
    <div class="mb-10 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <p class="eyebrow mb-3">Your Store / Cart</p>
        <h1 class="page-title">購物車</h1>
        <p class="page-desc">確認商品與數量，完成結帳後即可取得數位內容。</p>
      </div>
      <span class="badge tabular-nums">{{ cart.totalCount }} 件商品</span>
    </div>

    <div v-if="cart.items.length === 0" class="empty-state">
      <h2 class="text-lg font-semibold text-neutral-950 dark:text-white">購物車目前是空的</h2>
      <p class="mt-2 text-[15px] text-neutral-500 dark:text-neutral-400">回到商品目錄，探索你感興趣的數位商品。</p>
      <RouterLink to="/" class="btn-primary mt-6">瀏覽商品</RouterLink>
    </div>

    <div v-else class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
      <div class="card divide-y divide-neutral-200 dark:divide-neutral-800">
        <article v-for="item in cart.items" :key="item.product_id" class="flex flex-wrap items-center gap-4 p-5 sm:flex-nowrap">
          <div class="grid size-12 shrink-0 place-items-center rounded-md bg-neutral-950 text-xs font-semibold tracking-[.04em] text-white dark:bg-white dark:text-neutral-950">
            {{ item.type === 'file' ? 'FILE' : 'KEY' }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="text-[13px] font-medium text-neutral-500 dark:text-neutral-400">{{ item.type === 'file' ? '數位檔案' : '序號商品' }}</p>
            <h2 class="mt-0.5 truncate text-base font-semibold text-neutral-950 dark:text-white">{{ item.name }}</h2>
            <p class="mt-1 text-sm text-neutral-600 tabular-nums dark:text-neutral-400">{{ formatPrice(item.price) }}</p>
          </div>
          <div class="flex w-full items-center justify-end gap-3 sm:w-auto">
            <label v-if="item.type === 'serial_key'" class="flex items-center gap-2 text-sm text-neutral-600 dark:text-neutral-400">
              數量
              <input
                type="number"
                min="1"
                :max="item.max_stock"
                :value="item.quantity"
                @change="cart.updateQuantity(item.product_id, Number($event.target.value))"
                class="input h-10 w-20 text-center tabular-nums"
              />
            </label>
            <span v-else class="text-sm whitespace-nowrap text-neutral-600 dark:text-neutral-400">數量 1</span>
            <button @click="cart.removeItem(item.product_id)" class="btn-ghost btn-sm">移除</button>
          </div>
        </article>
      </div>

      <aside class="card order-first p-6 lg:sticky lg:top-24 lg:order-none">
        <div class="flex items-center justify-between border-b border-neutral-200 pb-4 dark:border-neutral-800">
          <h2 class="section-title">訂單摘要</h2>
          <span class="text-sm text-neutral-500 tabular-nums dark:text-neutral-400">{{ cart.items.length }} 項</span>
        </div>
        <div class="flex items-center justify-between py-4 text-[15px] text-neutral-600 dark:text-neutral-400">
          <span>商品數量</span>
          <strong class="font-semibold text-neutral-950 tabular-nums dark:text-white">{{ cart.totalCount }}</strong>
        </div>
        <div class="flex flex-col gap-1 border-t border-neutral-200 py-4 dark:border-neutral-800">
          <span class="text-sm text-neutral-500 dark:text-neutral-400">應付總金額</span>
          <strong class="text-[28px] font-semibold tracking-[-.03em] tabular-nums dark:text-white">{{ formatPrice(cart.totalAmount) }}</strong>
        </div>
        <button :disabled="submitting" @click="handleCheckout" class="btn-primary h-12 w-full justify-between text-[15px]">
          {{ submitting ? '正在處理訂單…' : '確認付款並領取' }}
          <span aria-hidden="true">→</span>
        </button>
        <p class="mt-3 text-center text-[13px] text-neutral-500 dark:text-neutral-400">數位商品將於訂單完成後提供。</p>
      </aside>
    </div>
  </section>
</template>
