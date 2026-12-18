<script setup>
import { onMounted, ref } from 'vue'
import apiClient from '@/api/axios'
import { useToast } from '@/composables/useToast'
import { formatPrice, getErrorMessage } from '@/utils/format'

const toast = useToast()
const products = ref([])
const categories = ref([])
const loading = ref(false)
const errorMessage = ref('')
const creating = ref(false)
const busyId = ref(null)

const form = ref({
  category_id: '',
  name: '',
  description: '',
  price: 0,
  type: 'file',
})
const selectedFile = ref(null)
const fileInputRef = ref(null)
const keyInputs = ref({})

const loadData = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const [prodRes, catRes] = await Promise.all([
      apiClient.get('/admin/products'),
      apiClient.get('/categories'),
    ])
    products.value = prodRes.data.data
    categories.value = catRes.data.data
    if (categories.value.length && !form.value.category_id) {
      form.value.category_id = categories.value[0].id
    }
  } catch (err) {
    errorMessage.value = getErrorMessage(err, '後台資料載入失敗，請確認後端服務是否啟動。')
  } finally {
    loading.value = false
  }
}

const handleCreate = async () => {
  creating.value = true
  const formData = new FormData()
  formData.append('category_id', form.value.category_id)
  formData.append('name', form.value.name)
  formData.append('description', form.value.description)
  formData.append('price', form.value.price)
  formData.append('type', form.value.type)
  if (form.value.type === 'file' && selectedFile.value) {
    formData.append('file', selectedFile.value)
  }

  try {
    await apiClient.post('/admin/products', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    toast.success('商品新增成功')
    form.value.name = ''
    form.value.description = ''
    form.value.price = 0
    selectedFile.value = null
    if (fileInputRef.value) {
      fileInputRef.value.value = ''
    }
    await loadData()
  } catch (err) {
    toast.error(getErrorMessage(err, '新增失敗，請檢查欄位'))
  } finally {
    creating.value = false
  }
}

const toggleActive = async (id) => {
  busyId.value = id
  try {
    const res = await apiClient.patch(`/admin/products/${id}/toggle`)
    toast.success(res.data.message)
    await loadData()
  } catch (err) {
    toast.error(getErrorMessage(err, '切換上下架狀態失敗'))
  } finally {
    busyId.value = null
  }
}

const importKeys = async (id) => {
  const text = keyInputs.value[id]
  if (!text || !text.trim()) {
    toast.error('請先輸入至少一組序號')
    return
  }
  busyId.value = id
  try {
    const res = await apiClient.post(`/admin/products/${id}/keys`, { keys_text: text })
    toast.success(res.data.message)
    keyInputs.value[id] = ''
    await loadData()
  } catch (err) {
    toast.error(getErrorMessage(err, '序號匯入失敗'))
  } finally {
    busyId.value = null
  }
}

const deleteProduct = async (product) => {
  if (!window.confirm(`確定要刪除商品「${product.name}」嗎？（軟刪除，之後可還原）`)) return
  busyId.value = product.id
  try {
    const res = await apiClient.delete(`/admin/products/${product.id}`)
    toast.success(res.data.message)
    await loadData()
  } catch (err) {
    toast.error(getErrorMessage(err, '刪除商品失敗'))
  } finally {
    busyId.value = null
  }
}

const restoreProduct = async (product) => {
  busyId.value = product.id
  try {
    const res = await apiClient.patch(`/admin/products/${product.id}/restore`)
    toast.success(res.data.message)
    await loadData()
  } catch (err) {
    toast.error(getErrorMessage(err, '還原商品失敗'))
  } finally {
    busyId.value = null
  }
}

onMounted(loadData)
</script>

<template>
  <section>
    <div class="mb-10 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <p class="eyebrow mb-3 text-[13px]">Store Console / Inventory</p>
        <h1 class="text-[36px] leading-tight font-semibold tracking-[-.03em] text-neutral-950 sm:text-[42px] dark:text-white">商品管理</h1>
        <p class="mt-3 text-base leading-relaxed text-neutral-600 dark:text-neutral-400">建立商品、管理上架狀態，並為序號商品補充庫存。</p>
      </div>
      <span class="badge px-3 py-1 text-sm tabular-nums">{{ products.length }} 項商品</span>
    </div>

    <!-- 新增商品表單 -->
    <div class="card p-6 sm:p-7">
      <div class="mb-6 flex items-center justify-between border-b border-neutral-200 pb-5 dark:border-neutral-800">
        <div>
          <p class="eyebrow mb-1.5 text-[13px]">New Listing</p>
          <h2 class="text-xl font-semibold tracking-[-.01em] text-neutral-950 dark:text-white">新增商品</h2>
        </div>
        <span class="font-mono text-2xl font-semibold tracking-[-.04em] text-neutral-300 dark:text-neutral-700">01</span>
      </div>

      <form @submit.prevent="handleCreate" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <label class="grid content-start gap-2 text-[15px] font-medium text-neutral-800 dark:text-neutral-200">
          <span>商品名稱</span>
          <input
            v-model="form.name"
            required
            placeholder="例如：設計素材套組"
            class="input h-12 text-base"
          />
        </label>

        <label class="grid content-start gap-2 text-[15px] font-medium text-neutral-800 dark:text-neutral-200">
          <span>商品分類</span>
          <select v-model="form.category_id" required class="input h-12 text-base">
            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
          </select>
        </label>

        <label class="grid content-start gap-2 text-[15px] font-medium text-neutral-800 dark:text-neutral-200">
          <span>商品類型</span>
          <select v-model="form.type" class="input h-12 text-base">
            <option value="file">檔案下載</option>
            <option value="serial_key">序號商品</option>
          </select>
        </label>

        <label class="grid content-start gap-2 text-[15px] font-medium text-neutral-800 dark:text-neutral-200">
          <span>價格（NT$）</span>
          <input
            v-model.number="form.price"
            type="number"
            min="0"
            step="1"
            required
            placeholder="0"
            class="input h-12 text-base tabular-nums"
          />
        </label>

        <label class="col-span-1 grid content-start gap-2 text-[15px] font-medium text-neutral-800 sm:col-span-2 dark:text-neutral-200">
          <span>商品介紹</span>
          <textarea
            v-model="form.description"
            rows="3"
            placeholder="簡單介紹商品內容與特色"
            class="input min-h-[96px] resize-y py-3 text-base"
          ></textarea>
        </label>

        <label v-if="form.type === 'file'" class="col-span-1 grid content-start gap-2 text-[15px] font-medium text-neutral-800 sm:col-span-2 dark:text-neutral-200">
          <span>數位檔案（必填，上限 20MB）</span>
          <input
            ref="fileInputRef"
            type="file"
            @change="selectedFile = $event.target.files[0] || null"
            class="w-full rounded-md border border-dashed border-neutral-300 bg-neutral-50 p-3 text-[15px] text-neutral-700 file:mr-3 file:rounded-md file:border-0 file:bg-neutral-950 file:px-3.5 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 dark:file:bg-white dark:file:text-neutral-950 dark:hover:file:bg-neutral-200"
          />
          <small class="text-sm font-normal text-neutral-500 dark:text-neutral-400">上傳後會以私有檔案保存，僅限已購買者下載。</small>
        </label>

        <div class="col-span-1 flex justify-end pt-1 sm:col-span-2">
          <button type="submit" :disabled="creating" class="btn-primary h-11 px-5 text-[15px]">
            {{ creating ? '建立中…' : '建立商品' }} <span aria-hidden="true">→</span>
          </button>
        </div>
      </form>
    </div>

    <!-- 商品清單 -->
    <div class="mt-12 mb-4 flex items-end justify-between">
      <div>
        <p class="eyebrow mb-1.5 text-[13px]">Current Listings</p>
        <h2 class="text-xl font-semibold tracking-[-.01em] text-neutral-950 dark:text-white">商品清單</h2>
      </div>
      <span class="text-[15px] text-neutral-500 tabular-nums dark:text-neutral-400">{{ products.length }} 個項目</span>
    </div>

    <div v-if="loading && products.length === 0" class="empty-state text-neutral-500 dark:text-neutral-400">
      <span class="size-6 animate-spin rounded-full border-2 border-neutral-200 border-t-neutral-950 dark:border-neutral-700 dark:border-t-white"></span>
      <p class="mt-4 text-base">正在載入商品清單…</p>
    </div>

    <div v-else-if="errorMessage" class="empty-state">
      <h2 class="text-lg font-semibold text-neutral-950 dark:text-white">無法載入商品清單</h2>
      <p class="mt-2 text-base text-neutral-500 dark:text-neutral-400">{{ errorMessage }}</p>
      <button class="btn-secondary mt-6 text-[15px]" @click="loadData">重新載入</button>
    </div>

    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[860px] border-collapse text-left text-[15px]">
          <thead>
            <tr class="border-b border-neutral-200 bg-neutral-50 text-sm font-semibold text-neutral-600 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400">
              <th class="px-5 py-4">商品</th>
              <th class="px-5 py-4">類型／庫存</th>
              <th class="px-5 py-4">價格</th>
              <th class="px-5 py-4">狀態</th>
              <th class="px-5 py-4">管理</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
            <tr
              v-for="product in products"
              :key="product.id"
              :class="product.deleted_at ? 'opacity-60' : ''"
              class="align-middle transition-colors hover:bg-neutral-50/70 dark:hover:bg-neutral-900/50"
            >
              <td class="px-5 py-4">
                <div class="flex items-center gap-3.5">
                  <span class="grid size-11 shrink-0 place-items-center rounded-md bg-neutral-950 text-xs font-semibold tracking-[.04em] text-white dark:bg-white dark:text-neutral-950">
                    {{ product.type === 'file' ? 'FILE' : 'KEY' }}
                  </span>
                  <div class="min-w-0">
                    <strong class="block max-w-[240px] truncate text-base font-semibold text-neutral-950 dark:text-white">{{ product.name }}</strong>
                    <small class="mt-0.5 block text-[13px] text-neutral-500 dark:text-neutral-400">
                      #{{ product.id }} · {{ product.category?.name || '未分類' }}
                    </small>
                  </div>
                </div>
              </td>
              <td class="px-5 py-4 text-[15px] text-neutral-700 tabular-nums dark:text-neutral-300">
                <span v-if="product.type === 'file'">檔案下載</span>
                <span v-else>可用 {{ product.available_stock }} / {{ product.total_keys }}</span>
              </td>
              <td class="px-5 py-4 text-base font-semibold text-neutral-950 tabular-nums dark:text-white">
                {{ formatPrice(product.price) }}
              </td>
              <td class="px-5 py-4">
                <span v-if="product.deleted_at" class="badge border-dashed px-2.5 py-1 text-[13px] text-neutral-500 dark:text-neutral-400">
                  <span class="size-2 rounded-full bg-neutral-400 dark:bg-neutral-600"></span>
                  已刪除
                </span>
                <span
                  v-else
                  class="badge px-2.5 py-1 text-[13px]"
                >
                  <span
                    :class="product.is_active ? 'bg-neutral-950 dark:bg-white' : 'bg-neutral-400 dark:bg-neutral-600'"
                    class="size-2 rounded-full"
                  ></span>
                  {{ product.is_active ? '上架中' : '已下架' }}
                </span>
              </td>
              <td class="px-5 py-4">
                <div v-if="product.deleted_at" class="flex items-center gap-2">
                  <button
                    @click="restoreProduct(product)"
                    :disabled="busyId === product.id"
                    class="btn-secondary min-h-10 px-3.5 text-sm"
                  >
                    還原商品
                  </button>
                </div>
                <div v-else class="flex flex-wrap items-start gap-2.5">
                  <button
                    @click="toggleActive(product.id)"
                    :disabled="busyId === product.id"
                    class="btn-secondary min-h-10 px-3.5 text-sm"
                  >
                    {{ product.is_active ? '下架' : '重新上架' }}
                  </button>
                  <button
                    @click="deleteProduct(product)"
                    :disabled="busyId === product.id"
                    class="btn-ghost min-h-10 px-3 text-sm"
                  >
                    刪除
                  </button>
                  <div v-if="product.type === 'serial_key'" class="flex items-start gap-2">
                    <textarea
                      v-model="keyInputs[product.id]"
                      rows="2"
                      placeholder="每行輸入一組序號"
                      :aria-label="`${product.name} 序號匯入`"
                      class="input min-h-[56px] w-52 resize-y px-3 py-2 font-mono text-sm"
                    ></textarea>
                    <button
                      @click="importKeys(product.id)"
                      :disabled="busyId === product.id"
                      class="btn-primary min-h-10 px-3.5 text-sm"
                    >
                      匯入序號
                    </button>
                  </div>
                </div>
              </td>
            </tr>
            <tr v-if="products.length === 0">
              <td colspan="5" class="px-6 py-10 text-center text-base text-neutral-500 dark:text-neutral-400">目前還沒有商品。</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
