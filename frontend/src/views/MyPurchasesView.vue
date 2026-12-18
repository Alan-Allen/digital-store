<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import apiClient from '@/api/axios'
import { useToast } from '@/composables/useToast'
import { formatPrice, getErrorMessage } from '@/utils/format'

const toast = useToast()
const orders = ref([])
const loading = ref(false)
const errorMessage = ref('')
const downloadingId = ref(null)

const fetchOrders = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await apiClient.get('/orders')
    orders.value = res.data.data
  } catch (err) {
    errorMessage.value = getErrorMessage(err, '訂單讀取失敗，請稍後再試。')
  } finally {
    loading.value = false
  }
}

const formatDate = (value) => (value ? new Date(value).toLocaleString('zh-TW', { hour12: false }) : '')

const copyKey = async (code) => {
  try {
    await navigator.clipboard.writeText(code)
    toast.success(`已複製序號：${code}`)
  } catch {
    toast.error('無法存取剪貼簿，請手動複製序號。')
  }
}

/** 優先使用 RFC 5987 的 filename*（支援中文檔名），否則退回 filename */
const parseFilename = (disposition, fallback) => {
  if (!disposition) return fallback
  const utf8Match = disposition.match(/filename\*=(?:UTF-8|utf-8)''([^;]+)/)
  if (utf8Match) return decodeURIComponent(utf8Match[1])
  const plainMatch = disposition.match(/filename="?([^";]+)"?/)
  return plainMatch ? plainMatch[1] : fallback
}

const downloadFile = async (orderItem) => {
  downloadingId.value = orderItem.id
  try {
    const res = await apiClient.get(`/order-items/${orderItem.id}/download`, {
      responseType: 'blob',
    })
    const url = window.URL.createObjectURL(new Blob([res.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', parseFilename(res.headers['content-disposition'], orderItem.product?.name || 'download'))
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  } catch {
    toast.error('檔案下載失敗或無權限存取')
  } finally {
    downloadingId.value = null
  }
}

onMounted(fetchOrders)
</script>

<template>
  <section>
    <div class="mb-10 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <p class="eyebrow mb-3">Your Store / Library</p>
        <h1 class="page-title">已購資產</h1>
        <p class="page-desc">查看訂單，下載檔案或複製已購買的序號。</p>
      </div>
      <span class="badge tabular-nums">{{ orders.length }} 筆訂單</span>
    </div>

    <div v-if="loading" class="empty-state text-neutral-500 dark:text-neutral-400">
      <span class="size-6 animate-spin rounded-full border-2 border-neutral-200 border-t-neutral-950 dark:border-neutral-700 dark:border-t-white"></span>
      <p class="mt-4 text-[15px]">正在讀取訂單…</p>
    </div>

    <div v-else-if="errorMessage" class="empty-state">
      <h2 class="text-lg font-semibold text-neutral-950 dark:text-white">無法讀取訂單</h2>
      <p class="mt-2 text-[15px] text-neutral-500 dark:text-neutral-400">{{ errorMessage }}</p>
      <button class="btn-secondary mt-6" @click="fetchOrders">重新載入</button>
    </div>

    <div v-else-if="orders.length === 0" class="empty-state">
      <h2 class="text-lg font-semibold text-neutral-950 dark:text-white">尚無購買紀錄</h2>
      <p class="mt-2 text-[15px] text-neutral-500 dark:text-neutral-400">完成購買後，你的數位商品會顯示在這裡。</p>
      <RouterLink to="/" class="btn-primary mt-6">探索商品</RouterLink>
    </div>

    <div v-else class="grid gap-5">
      <article v-for="order in orders" :key="order.id" class="card overflow-hidden">
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-neutral-200 bg-neutral-50 px-5 py-4 dark:border-neutral-800 dark:bg-neutral-900">
          <div>
            <p class="text-[13px] text-neutral-500 dark:text-neutral-400">訂單編號</p>
            <strong class="font-mono text-sm font-semibold text-neutral-950 dark:text-white">{{ order.order_number }}</strong>
          </div>
          <div class="text-sm text-neutral-500 dark:text-neutral-400">{{ formatDate(order.paid_at || order.created_at) }}</div>
          <div class="text-right">
            <p class="text-[13px] text-neutral-500 dark:text-neutral-400">訂單金額</p>
            <strong class="text-base font-semibold text-neutral-950 tabular-nums dark:text-white">{{ formatPrice(order.total_amount) }}</strong>
          </div>
        </header>
        <div
          v-for="item in order.items"
          :key="item.id"
          class="flex flex-col items-start justify-between gap-4 border-b border-neutral-100 px-5 py-5 last:border-b-0 sm:flex-row sm:items-center dark:border-neutral-800"
        >
          <div class="flex min-w-0 items-center gap-4">
            <span class="grid size-11 shrink-0 place-items-center rounded-md bg-neutral-950 text-xs font-semibold tracking-[.04em] text-white dark:bg-white dark:text-neutral-950">
              {{ item.product?.type === 'file' ? 'FILE' : 'KEY' }}
            </span>
            <div class="min-w-0">
              <h2 class="text-base font-semibold text-neutral-950 dark:text-white">{{ item.product?.name }}</h2>
              <p class="mt-0.5 text-sm text-neutral-500 tabular-nums dark:text-neutral-400">數量 {{ item.quantity }} · {{ formatPrice(item.unit_price) }}</p>
            </div>
          </div>
          <div v-if="item.product?.type === 'file'">
            <button @click="downloadFile(item)" :disabled="downloadingId === item.id" class="btn-secondary">
              {{ downloadingId === item.id ? '下載中…' : '下載檔案' }} <span aria-hidden="true">↓</span>
            </button>
          </div>
          <div v-else-if="item.product?.type === 'serial_key'" class="grid w-full gap-2 sm:w-auto">
            <div v-for="key in item.serial_keys" :key="key.id" class="flex items-center gap-2">
              <code class="min-w-0 flex-1 rounded-md border border-neutral-200 bg-neutral-50 px-3 py-2 font-mono text-sm [overflow-wrap:anywhere] text-neutral-950 sm:flex-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">{{ key.serial_code }}</code>
              <button @click="copyKey(key.serial_code)" class="btn-secondary btn-sm">複製</button>
            </div>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>
