<script setup>
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { getErrorMessage } from '@/utils/format'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const toast = useToast()

const email = ref('')
const password = ref('')
const submitting = ref(false)
const errorMessage = ref('')

const handleSubmit = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const data = await auth.login({
      email: email.value,
      password: password.value,
    })
    toast.success(data.message || '登入成功')
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    router.push(redirect)
  } catch (err) {
    errorMessage.value = getErrorMessage(err, '登入失敗，請檢查電子郵件與密碼')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="mx-auto w-full max-w-[420px] py-4 sm:py-8">
    <div class="mb-8 text-center">
      <p class="eyebrow mb-3">Account / Sign In</p>
      <h1 class="page-title text-[32px] sm:text-[36px]">登入</h1>
      <p class="page-desc">使用你的帳號登入以結帳、下載檔案或檢視訂單。</p>
    </div>

    <div class="card p-6 sm:p-7">
      <div v-if="errorMessage" class="alert-error mb-5" role="alert">
        <span>{{ errorMessage }}</span>
      </div>

      <form @submit.prevent="handleSubmit" class="grid gap-5">
        <label class="field-label">
          <span>電子郵件</span>
          <input
            v-model="email"
            type="email"
            required
            autocomplete="email"
            placeholder="name@example.com"
            class="input"
          />
        </label>

        <label class="field-label">
          <span>密碼</span>
          <input
            v-model="password"
            type="password"
            required
            autocomplete="current-password"
            placeholder="輸入密碼"
            class="input"
          />
        </label>

        <button type="submit" :disabled="submitting" class="btn-primary h-11 w-full text-[15px]">
          {{ submitting ? '登入中…' : '登入' }}
        </button>
      </form>

      <p class="mt-6 border-t border-neutral-200 pt-5 text-center text-sm text-neutral-600 dark:border-neutral-800 dark:text-neutral-400">
        還沒有帳號？
        <RouterLink
          :to="{ path: '/register', query: route.query.redirect ? { redirect: route.query.redirect } : {} }"
          class="font-medium text-neutral-950 underline underline-offset-4 hover:opacity-75 dark:text-white"
        >
          前往註冊
        </RouterLink>
      </p>
    </div>
  </section>
</template>
