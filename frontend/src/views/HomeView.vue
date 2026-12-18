<script setup>
import { onMounted, ref } from 'vue'
import apiClient from '@/api/axios'
import { useCartStore } from '@/stores/cart'
import { useToast } from '@/composables/useToast'
import { formatPrice, getErrorMessage } from '@/utils/format'

const cart = useCartStore()
const toast = useToast()

const categories = ref([])
const products = ref([])
const selectedCategory = ref('')
const searchQuery = ref('')
const loading = ref(false)
const errorMessage = ref('')
const pagination = ref({ current_page: 1, last_page: 1, total: 0 })

const fetchCategories = async () => {
  try {
    const res = await apiClient.get('/categories')
    categories.value = res.data.data
  } catch {
    categories.value = []
  }
}

const fetchProducts = async (page = 1) => {
  loading.value = true
  errorMessage.value = ''
  try {
    const params = { page }
    if (selectedCategory.value) params.category_id = selectedCategory.value
    if (searchQuery.value.trim()) params.search = searchQuery.value.trim()
    const res = await apiClient.get('/products', { params })
    const pageData = res.data.data
    products.value = Array.isArray(pageData) ? pageData : (pageData.data || [])
    pagination.value = {
      current_page: pageData.current_page ?? 1,
      last_page: pageData.last_page ?? 1,
      total: pageData.total ?? products.value.length,
    }
  } catch (err) {
    products.value = []
    errorMessage.value = getErrorMessage(err, '商品載入失敗，請確認後端服務是否啟動。')
  } finally {
    loading.value = false
  }
}

const isSoldOut = (item) => item.type === 'serial_key' && item.available_stock <= 0

const handleAddToCart = (product) => {
  const result = cart.addItem(product)
  result.ok ? toast.success(result.message) : toast.error(result.message)
}

onMounted(() => {
  fetchCategories()
  fetchProducts()
})
</script>

<template>
  <section>
    <div class="mb-10 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <p class="eyebrow mb-3">Digital Store / Catalog</p>
        <h1 class="page-title">探索數位商品</h1>
        <p class="page-desc">精選數位內容，付款後立即取得下載檔案或專屬序號。</p>
      </div>
      <span class="badge"><span class="size-1.5 rounded-full bg-neutral-950 dark:bg-white"></span>即時交付</span>
    </div>

    <div class="mb-6 flex flex-col justify-between gap-4 border-y border-neutral-200 py-5 lg:flex-row lg:items-center dark:border-neutral-800">
      <div>
        <h2 class="section-title">商品目錄</h2>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">共 {{ pagination.total }} 項商品</p>
      </div>
      <div class="flex flex-col gap-2 sm:flex-row">
        <label class="sr-only" for="category-filter">商品分類</label>
        <select id="category-filter" v-model="selectedCategory" @change="fetchProducts(1)" class="input sm:w-44">
          <option value="">所有分類</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
        </select>
        <form @submit.prevent="fetchProducts(1)" class="flex gap-2">
          <div class="relative flex-1 sm:w-72">
            <svg class="pointer-events-none absolute top-1/2 left-3 size-[18px] -translate-y-1/2 fill-none stroke-neutral-400 stroke-[1.6]" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" /><path stroke-linecap="round" d="m16 16 4.25 4.25" /></svg>
            <input v-model="searchQuery" type="search" placeholder="搜尋商品名稱" aria-label="搜尋商品名稱" class="input pl-10" />
          </div>
          <button type="submit" class="btn-primary h-11">搜尋</button>
        </form>
      </div>
    </div>

    <div v-if="loading" class="empty-state text-neutral-500 dark:text-neutral-400">
      <span class="size-6 animate-spin rounded-full border-2 border-neutral-200 border-t-neutral-950 dark:border-neutral-700 dark:border-t-white"></span>
      <p class="mt-4 text-[15px]">正在載入商品…</p>
    </div>

    <div v-else-if="errorMessage" class="empty-state">
      <h2 class="text-lg font-semibold text-neutral-950 dark:text-white">無法載入商品</h2>
      <p class="mt-2 text-[15px] text-neutral-500 dark:text-neutral-400">{{ errorMessage }}</p>
      <button class="btn-secondary mt-6" @click="fetchProducts(pagination.current_page)">重新載入</button>
    </div>

    <div v-else-if="products.length === 0" class="empty-state">
      <h2 class="text-lg font-semibold text-neutral-950 dark:text-white">目前沒有符合條件的商品</h2>
      <p class="mt-2 text-[15px] text-neutral-500 dark:text-neutral-400">試試其他關鍵字或分類。</p>
    </div>

    <template v-else>
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article
          v-for="item in products"
          :key="item.id"
          class="card group flex flex-col overflow-hidden transition-colors hover:border-neutral-950 dark:hover:border-white"
        >
          <div class="flex h-32 items-start justify-between border-b border-neutral-200 bg-neutral-50 p-5 dark:border-neutral-800 dark:bg-neutral-900">
            <span class="grid size-11 place-items-center rounded-md bg-neutral-950 text-xs font-semibold tracking-[.04em] text-white dark:bg-white dark:text-neutral-950">
              {{ item.type === 'file' ? 'FILE' : 'KEY' }}
            </span>
            <span class="badge bg-white dark:bg-neutral-950">
              {{ item.type === 'file' ? '數位檔案' : `庫存 ${item.available_stock ?? 0}` }}
            </span>
          </div>
          <div class="flex flex-1 flex-col p-5">
            <p class="mb-2 text-[13px] font-medium text-neutral-500 dark:text-neutral-400">{{ item.category?.name || '未分類' }}</p>
            <h2 class="text-lg leading-snug font-semibold tracking-[-.01em] text-neutral-950 dark:text-white">{{ item.name }}</h2>
            <p class="mt-2 mb-6 line-clamp-2 text-[15px] leading-relaxed text-neutral-600 dark:text-neutral-400">{{ item.description || '立即取得你的數位商品。' }}</p>
            <div class="mt-auto flex items-end justify-between gap-3 border-t border-neutral-100 pt-4 dark:border-neutral-800">
              <div>
                <span class="text-[13px] text-neutral-500 dark:text-neutral-400">價格</span>
                <p class="mt-0.5 text-xl font-semibold tracking-[-.02em] tabular-nums dark:text-white">{{ formatPrice(item.price) }}</p>
              </div>
              <button :disabled="isSoldOut(item)" @click="handleAddToCart(item)" class="btn-primary">
                {{ isSoldOut(item) ? '已售完' : '加入購物車' }}
              </button>
            </div>
          </div>
        </article>
      </div>

      <nav v-if="pagination.last_page > 1" class="mt-8 flex items-center justify-between border-t border-neutral-200 pt-6 dark:border-neutral-800" aria-label="分頁">
        <button class="btn-secondary" :disabled="pagination.current_page <= 1" @click="fetchProducts(pagination.current_page - 1)">← 上一頁</button>
        <span class="text-sm text-neutral-600 tabular-nums dark:text-neutral-400">第 {{ pagination.current_page }} / {{ pagination.last_page }} 頁</span>
        <button class="btn-secondary" :disabled="pagination.current_page >= pagination.last_page" @click="fetchProducts(pagination.current_page + 1)">下一頁 →</button>
      </nav>
    </template>
  </section>
</template>
