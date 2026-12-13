<script setup>
import { onMounted, ref } from 'vue'
import apiClient from '@/api/axios'

const orders = ref([])
const loading = ref(false)

const fetchOrders = async () => {
  loading.value = true
  try {
    const res = await apiClient.get('/orders')
    orders.value = res.data.data
  } finally {
    loading.value = false
  }
}

const copyKey = async (code) => {
  await navigator.clipboard.writeText(code)
  alert(`已複製序號：${code}`)
}

const downloadFile = async (orderItem) => {
  try {
    const res = await apiClient.get(`/order-items/${orderItem.id}/download`, {
      responseType: 'blob',
    })
    const url = window.URL.createObjectURL(new Blob([res.data]))
    const link = document.createElement('a')
    link.href = url
    const disposition = res.headers['content-disposition']
    let filename = `${orderItem.product?.name || 'download'}.file`
    if (disposition && disposition.includes('filename=')) {
      filename = decodeURIComponent(disposition.split('filename=')[1].replace(/['"]/g, '').split(';')[0])
    }
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)
  } catch (err) {
    alert('檔案下載失敗或無權限存取')
  }
}

onMounted(fetchOrders)
</script>

<template>
  <section class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
    <h1 class="mb-6 text-3xl font-bold text-[#001137]">已購數位資產</h1>
    <div v-if="loading" class="grid min-h-52 place-items-center text-slate-500">讀取訂單中...</div>
    <div v-else-if="orders.length === 0" class="grid min-h-72 place-items-center rounded-2xl border border-dashed border-slate-300 bg-white text-slate-500">
      尚無購買紀錄
    </div>
    <div v-else class="space-y-5">
      <article v-for="order in orders" :key="order.id" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-col gap-2 border-b border-slate-100 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="text-xs text-slate-400">訂單編號</p>
            <strong class="text-[#001137]">{{ order.order_number }}</strong>
          </div>
          <span class="rounded-full bg-[#001137] px-3 py-1 text-sm font-bold text-white">NT$ {{ order.total_amount }}</span>
        </header>
        <div v-for="item in order.items" :key="item.id" class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 last:border-0 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="font-bold text-[#172033]">{{ item.product?.name }}</p>
            <p class="mt-1 text-sm text-slate-500">數量：{{ item.quantity }}</p>
          </div>
          <div v-if="item.product?.type === 'file'">
            <button
              @click="downloadFile(item)"
              class="rounded-lg bg-[#5f9dd6] px-4 py-2.5 text-sm font-bold text-[#001137] transition hover:bg-[#79b8eb]"
            >
              下載數位檔案
            </button>
          </div>
          <div v-else-if="item.product?.type === 'serial_key'" class="space-y-2">
            <div v-for="key in item.serial_keys" :key="key.id" class="flex items-center gap-2">
              <code class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm font-bold text-[#001137]">
                {{ key.serial_code }}
              </code>
              <button
                @click="copyKey(key.serial_code)"
                class="rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-600 transition hover:border-[#5f9dd6] hover:text-[#001137]"
              >
                複製
              </button>
            </div>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>
