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

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const submitting = ref(false)
const errorMessage = ref('')

const handleSubmit = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const data = await auth.register({
      name: name.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    toast.success(data.message || '註冊成功')
    router.push('/')
  } catch (err) {
    errorMessage.value = getErrorMessage(err, '註冊失敗，請檢查輸入資料')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="mx-auto w-full max-w-[420px] py-4 sm:py-8">
    <div class="mb-8 text-center">
      <p class="eyebrow mb-3">Account / Register</p>
      <h1 class="page-title text-[32px] sm:text-[36px]">註冊</h1>
      <p class="page-desc">建立買家帳號，註冊完成後將自動登入。</p>
    </div>

    <div class="card p-6 sm:p-7">
      <div v-if="errorMessage" class="alert-error mb-5" role="alert">
        <span>{{ errorMessage }}</span>
      </div>

      <form @submit.prevent="handleSubmit" class="grid gap-5">
        <label class="field-label">
          <span>姓名</span>
          <input
            v-model="name"
            type="text"
            required
            autocomplete="name"
            placeholder="輸入你的姓名"
            class="input"
          />
        </label>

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
            minlength="8"
            autocomplete="new-password"
            placeholder="至少 8 個字元"
            class="input"
          />
        </label>

        <label class="field-label">
          <span>確認密碼</span>
          <input
            v-model="passwordConfirmation"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            placeholder="再次輸入密碼"
            class="input"
          />
        </label>

        <button type="submit" :disabled="submitting" class="btn-primary h-11 w-full text-[15px]">
          {{ submitting ? '註冊中…' : '建立帳號' }}
        </button>
      </form>

      <p class="mt-6 border-t border-neutral-200 pt-5 text-center text-sm text-neutral-600 dark:border-neutral-800 dark:text-neutral-400">
        已經有帳號了？
        <RouterLink
          :to="{ path: '/login', query: route.query.redirect ? { redirect: route.query.redirect } : {} }"
          class="font-medium text-neutral-950 underline underline-offset-4 hover:opacity-75 dark:text-white"
        >
          前往登入
        </RouterLink>
      </p>
    </div>
  </section>
</template>
