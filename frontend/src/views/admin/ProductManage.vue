<script setup>
import { onMounted, ref } from 'vue'
import apiClient from '@/api/axios'

const products = ref([])
const categories = ref([])
const form = ref({
  category_id: '',
  name: '',
  description: '',
  price: 0,
  type: 'file',
})
const selectedFile = ref(null)
const keyInputs = ref({})

const loadData = async () => {
  const [prodRes, catRes] = await Promise.all([
    apiClient.get('/admin/products'),
    apiClient.get('/categories'),
  ])
  products.value = prodRes.data.data
  categories.value = catRes.data.data
  if (categories.value.length && !form.value.category_id) {
    form.value.category_id = categories.value[0].id
  }
}

const handleCreate = async () => {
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
    alert('商品新增成功')
    form.value.name = ''
    form.value.description = ''
    form.value.price = 0
    selectedFile.value = null
    loadData()
  } catch (err) {
    alert(err.response?.data?.message || '新增失敗，請檢查欄位')
  }
}

const toggleActive = async (id) => {
  await apiClient.patch(`/admin/products/${id}/toggle`)
  loadData()
}

const importKeys = async (id) => {
  const text = keyInputs.value[id]
  if (!text || !text.trim()) return
  const res = await apiClient.post(`/admin/products/${id}/keys`, { keys_text: text })
  alert(res.data.message)
  keyInputs.value[id] = ''
  loadData()
}

onMounted(loadData)
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
    <h1 class="mb-6 text-3xl font-bold text-[#001137]">商品與序號管理</h1>
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <h2 class="mb-4 text-lg font-bold text-[#172033]">上架新商品</h2>
      <div class="grid gap-3 md:grid-cols-2">
        <select v-model="form.category_id" class="h-11 rounded-lg border border-slate-200 px-3 outline-none focus:border-[#5f9dd6]">
          <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
        </select>
        <select v-model="form.type" class="h-11 rounded-lg border border-slate-200 px-3 outline-none focus:border-[#5f9dd6]">
          <option value="file">檔案下載型 (File)</option>
          <option value="serial_key">限量序號型 (Serial Key)</option>
        </select>
        <input v-model="form.name" placeholder="商品名稱" class="h-11 rounded-lg border border-slate-200 px-3 outline-none focus:border-[#5f9dd6]" />
        <input v-model.number="form.price" type="number" placeholder="價格" class="h-11 rounded-lg border border-slate-200 px-3 outline-none focus:border-[#5f9dd6]" />
        <textarea v-model="form.description" placeholder="商品介紹" class="min-h-24 rounded-lg border border-slate-200 px-3 py-3 outline-none focus:border-[#5f9dd6] md:col-span-2"></textarea>
        <div v-if="form.type === 'file'" class="md:col-span-2">
          <label class="mb-2 block text-sm font-bold text-slate-600">上傳私有數位檔案</label>
          <input type="file" @change="selectedFile = $event.target.files[0]" class="block w-full rounded-lg border border-slate-200 p-2 text-sm" />
        </div>
        <button @click="handleCreate" class="h-11 rounded-lg bg-[#001137] px-5 font-bold text-white transition hover:bg-[#14275a] md:col-span-2">
          確認新增商品
        </button>
      </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
      <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-slate-50 text-slate-500">
        <tr>
          <th class="px-4 py-3">ID</th>
          <th class="px-4 py-3">名稱</th>
          <th class="px-4 py-3">形態</th>
          <th class="px-4 py-3">價格</th>
          <th class="px-4 py-3">狀態</th>
          <th class="px-4 py-3">操作</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <tr v-for="product in products" :key="product.id" class="align-top">
          <td class="px-4 py-4 text-slate-400">{{ product.id }}</td>
          <td class="px-4 py-4 font-bold text-[#172033]">{{ product.name }}</td>
          <td class="px-4 py-4">{{ product.type === 'file' ? '檔案下載' : `可用 ${product.available_stock}/${product.total_keys}` }}</td>
          <td class="px-4 py-4 font-bold text-[#001137]">NT$ {{ product.price }}</td>
          <td class="px-4 py-4">
            <span :class="product.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'" class="rounded-full px-2.5 py-1 text-xs font-bold">
              {{ product.is_active ? '上架中' : '已下架' }}
            </span>
          </td>
          <td class="px-4 py-4">
            <button @click="toggleActive(product.id)" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:border-[#5f9dd6]">
              {{ product.is_active ? '下架' : '重新上架' }}
            </button>
            <div v-if="product.type === 'serial_key'" class="mt-3 flex gap-2">
              <textarea
                v-model="keyInputs[product.id]"
                rows="2"
                placeholder="一行輸入一組序號"
                class="w-48 rounded-lg border border-slate-200 px-2 py-1.5 text-xs outline-none focus:border-[#5f9dd6]"
              ></textarea>
              <button @click="importKeys(product.id)" class="h-fit rounded-lg bg-[#5f9dd6] px-3 py-2 text-xs font-bold text-[#001137]">
                匯入序號
              </button>
            </div>
          </td>
        </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
