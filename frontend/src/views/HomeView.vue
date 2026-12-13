<script setup>
import { onMounted, ref } from 'vue'
import apiClient from '@/api/axios'
import { useCartStore } from '@/stores/cart'

const cart = useCartStore()
const categories = ref([])
const products = ref([])
const selectedCategory = ref('')
const searchQuery = ref('')
const loading = ref(false)

const fetchCategories = async () => {
  const res = await apiClient.get('/categories')
  categories.value = res.data.data
}

const fetchProducts = async () => {
  loading.value = true
  try {
    const params = {}
    if (selectedCategory.value) params.category_id = selectedCategory.value
    if (searchQuery.value.trim()) params.search = searchQuery.value.trim()
    const res = await apiClient.get('/products', { params })
    const pageData = res.data.data
    products.value = Array.isArray(pageData) ? pageData : (pageData.data || [])
  } finally {
    loading.value = false
  }
}

const handleAddToCart = (product) => {
  cart.addItem(product)
  alert(`已將「${product.name}」加入購物車`)
}

onMounted(() => {
  fetchCategories()
  fetchProducts()
})
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
    <div class="mb-8 overflow-hidden rounded-2xl bg-[#001137] px-6 py-8 text-white sm:px-10">
      <p class="mb-2 text-sm font-bold tracking-[0.25em] text-[#79b8eb]">DIGITAL STORE</p>
      <h1 class="text-3xl font-bold sm:text-4xl">探索數位收藏</h1>
      <p class="mt-3 max-w-xl text-sm text-slate-300 sm:text-base">
        一次購買，立即取得下載檔案或專屬啟動序號。
      </p>
    </div>

    <div class="mb-6 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm md:flex-row">
      <select
        v-model="selectedCategory"
        @change="fetchProducts"
        class="h-11 rounded-lg border border-slate-200 bg-white px-3 text-sm outline-none focus:border-[#5f9dd6] focus:ring-2 focus:ring-[#5f9dd6]/20 md:w-44"
      >
        <option value="">全部分類</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
      </select>
      <div class="flex flex-1 gap-2">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="搜尋商品名稱"
          @keyup.enter="fetchProducts"
          class="h-11 min-w-0 flex-1 rounded-lg border border-slate-200 px-4 text-sm outline-none focus:border-[#5f9dd6] focus:ring-2 focus:ring-[#5f9dd6]/20"
        />
        <button
          @click="fetchProducts"
          class="h-11 rounded-lg bg-[#001137] px-5 text-sm font-bold text-white transition hover:bg-[#14275a]"
        >
          搜尋
        </button>
      </div>
    </div>

    <div v-if="loading" class="grid min-h-52 place-items-center text-slate-500">載入商品中...</div>
    <div v-else-if="products.length === 0" class="grid min-h-52 place-items-center rounded-xl border border-dashed border-slate-300 text-slate-500">
      查無商品
    </div>
    <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      <article
        v-for="item in products"
        :key="item.id"
        class="group flex min-h-72 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl"
      >
        <div class="flex h-32 items-end bg-gradient-to-br from-[#001137] to-[#5f9dd6] p-5">
          <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-white backdrop-blur">
            {{ item.type === 'file' ? '檔案下載' : `剩餘 ${item.available_stock} 組序號` }}
          </span>
        </div>
        <div class="flex flex-1 flex-col p-5">
          <p class="mb-2 text-xs font-bold text-[#5f9dd6]">{{ item.category?.name }}</p>
          <h2 class="text-lg font-bold leading-snug text-[#172033]">{{ item.name }}</h2>
          <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500">{{ item.description }}</p>
          <div class="mt-auto flex items-end justify-between pt-5">
            <div>
              <p class="text-xs text-slate-400">售價</p>
              <p class="text-xl font-bold text-[#001137]">NT$ {{ item.price }}</p>
            </div>
            <button
              :disabled="item.type === 'serial_key' && item.available_stock <= 0"
              @click="handleAddToCart(item)"
              class="rounded-lg bg-[#5f9dd6] px-4 py-2.5 text-sm font-bold text-[#001137] transition hover:bg-[#79b8eb] disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400"
            >
              {{ item.type === 'serial_key' && item.available_stock <= 0 ? '已售完' : '加入購物車' }}
            </button>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>
