<script setup>
import { computed } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { useTheme } from '@/composables/useTheme'

const cart = useCartStore()
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const toast = useToast()
const { toasts } = toast
const { isDark, toggleTheme } = useTheme()

const icons = {
  home: '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 10.5 12 3.75l8.25 6.75v9a.75.75 0 0 1-.75.75h-5.25v-6h-4.5v6H4.5a.75.75 0 0 1-.75-.75v-9Z" />',
  cart: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h2l2.1 10.05a1.5 1.5 0 0 0 1.47 1.2h8.9a1.5 1.5 0 0 0 1.46-1.16L20.25 9H6" /><circle cx="9.25" cy="19.25" r="1" /><circle cx="17.25" cy="19.25" r="1" />',
  library: '<path stroke-linecap="round" stroke-linejoin="round" d="M5.25 3.75h9l4.5 4.5v12h-13.5v-16.5Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M14.25 3.75v4.5h4.5M8.25 13.5h7.5M8.25 17.25h7.5" />',
  grid: '<rect x="4" y="4" width="6.5" height="6.5" rx="1" /><rect x="13.5" y="4" width="6.5" height="6.5" rx="1" /><rect x="4" y="13.5" width="6.5" height="6.5" rx="1" /><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1" />',
}

const navGroups = computed(() => {
  const groups = [
    {
      label: '商店',
      items: [
        { to: '/', name: 'home', label: '商品', icon: icons.home },
        { to: '/cart', name: 'cart', label: '購物車', icon: icons.cart, badge: true },
        { to: '/purchases', name: 'purchases', label: '已購資產', icon: icons.library },
      ],
    },
  ]

  if (auth.isAdmin) {
    groups.push({
      label: '管理',
      items: [
        { to: '/admin/products', name: 'admin-products', label: '管理後台', icon: icons.grid },
      ],
    })
  }

  return groups
})

const pageTitle = computed(() => ({
  home: '商品總覽',
  cart: '購物車',
  purchases: '已購資產',
  'admin-products': '商品管理',
  login: '登入',
  register: '註冊',
}[route.name] || '數位商品平台'))

const handleLogout = async () => {
  await auth.logout()
  toast.success('已登出')
  router.push('/')
}
</script>

<template>
  <div class="min-h-screen bg-white text-neutral-950 transition-colors dark:bg-[#0a0a0a] dark:text-neutral-50">
    <aside class="sticky top-0 z-20 flex w-full flex-col border-b border-neutral-200 bg-white px-4 py-3 transition-colors md:fixed md:inset-y-0 md:left-0 md:w-64 md:border-r md:border-b-0 md:px-4 md:py-6 dark:border-neutral-800 dark:bg-[#0a0a0a]">
      <div class="flex items-center justify-between gap-2 pb-3 md:pb-0">
        <RouterLink to="/" class="flex items-center gap-3 px-2">
          <span class="grid size-9 shrink-0 place-items-center rounded-md bg-neutral-950 text-[13px] font-bold tracking-[-.04em] text-white dark:bg-white dark:text-neutral-950">DS</span>
          <span class="text-base font-semibold tracking-[-.02em]">數位商品<span class="ml-1 font-normal text-neutral-500 dark:text-neutral-400">平台</span></span>
        </RouterLink>

        <!-- 行動版右上角登入狀態與日夜模式切換 -->
        <div class="flex items-center gap-1.5 md:hidden">
          <template v-if="auth.isAuthenticated">
            <span class="max-w-[96px] truncate text-xs text-neutral-600 dark:text-neutral-300">{{ auth.user?.name }}</span>
            <button type="button" @click="handleLogout" class="btn-ghost btn-sm min-h-9 px-2 text-xs">登出</button>
          </template>
          <template v-else>
            <RouterLink to="/login" class="btn-ghost btn-sm min-h-9 px-2 text-xs">登入</RouterLink>
            <RouterLink to="/register" class="btn-primary btn-sm min-h-9 px-2.5 text-xs">註冊</RouterLink>
          </template>
          <button
            type="button"
            @click="toggleTheme"
            :aria-label="isDark ? '切換為日間模式' : '切換為夜間模式'"
            :title="isDark ? '切換為日間模式' : '切換為夜間模式'"
            class="inline-flex size-9 items-center justify-center rounded-md border border-neutral-300 bg-white text-neutral-800 transition-colors hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100 dark:hover:bg-neutral-800"
          >
            <svg v-if="isDark" class="size-[18px] fill-none stroke-current stroke-[1.6]" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="12" r="4" />
              <path stroke-linecap="round" d="M12 2.5v2M12 19.5v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2.5 12h2M19.5 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
            </svg>
            <svg v-else class="size-[18px] fill-none stroke-current stroke-[1.6]" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.25A8.25 8.25 0 0 1 9.75 3.75a8.25 8.25 0 1 0 10.5 10.5Z" />
            </svg>
          </button>
        </div>
      </div>

      <nav class="flex gap-1 overflow-x-auto md:mt-8 md:block md:space-y-7 md:overflow-visible" aria-label="主要導覽">
        <div v-for="group in navGroups" :key="group.label" class="flex gap-1 md:block">
          <div class="mb-2 hidden px-3 text-xs font-semibold tracking-[.12em] text-neutral-500 uppercase md:block dark:text-neutral-400">{{ group.label }}</div>
          <div class="flex gap-1 md:grid">
            <RouterLink
              v-for="item in group.items"
              :key="item.to"
              :to="item.to"
              :class="route.name === item.name
                ? 'bg-neutral-100 font-medium text-neutral-950 dark:bg-neutral-900 dark:text-white'
                : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-950 dark:text-neutral-400 dark:hover:bg-neutral-900/60 dark:hover:text-white'"
              class="flex min-h-10 shrink-0 items-center gap-3 rounded-md px-3 text-sm transition-colors"
            >
              <svg class="size-[18px] shrink-0 fill-none stroke-current stroke-[1.5]" viewBox="0 0 24 24" aria-hidden="true" v-html="item.icon"></svg>
              <span class="flex-1">{{ item.label }}</span>
              <span v-if="item.badge && cart.totalCount" class="min-w-6 rounded-full bg-neutral-950 px-2 py-0.5 text-center text-xs font-semibold text-white tabular-nums dark:bg-white dark:text-neutral-950">{{ cart.totalCount }}</span>
            </RouterLink>
          </div>
        </div>
      </nav>

      <div class="mt-auto hidden items-center gap-2 border-t border-neutral-200 px-3 pt-4 text-[13px] text-neutral-500 md:flex dark:border-neutral-800 dark:text-neutral-400">
        <span class="size-2 rounded-full bg-neutral-950 dark:bg-white"></span>
        商店服務運作中
      </div>
    </aside>

    <div class="flex min-h-screen flex-col md:ml-64">
      <header class="z-10 hidden h-16 items-center justify-between border-b border-neutral-200 bg-white/90 px-6 backdrop-blur transition-colors md:sticky md:top-0 md:flex lg:px-10 dark:border-neutral-800 dark:bg-[#0a0a0a]/90">
        <div class="text-[15px] font-semibold text-neutral-950 dark:text-white">{{ pageTitle }}</div>
        <div class="flex items-center gap-3">
          <template v-if="auth.isAuthenticated">
            <span class="text-sm text-neutral-600 dark:text-neutral-300">{{ auth.user?.name }}</span>
            <button type="button" @click="handleLogout" class="btn-ghost btn-sm">登出</button>
          </template>
          <template v-else>
            <RouterLink to="/login" class="btn-ghost btn-sm">登入</RouterLink>
            <RouterLink to="/register" class="btn-primary btn-sm">註冊</RouterLink>
          </template>
          <!-- 桌面版右上角日夜模式切換 -->
          <button
            type="button"
            @click="toggleTheme"
            :aria-label="isDark ? '切換為日間模式' : '切換為夜間模式'"
            :title="isDark ? '切換為日間模式' : '切換為夜間模式'"
            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-neutral-300 bg-white px-2.5 text-[13px] font-medium text-neutral-800 transition-colors hover:border-neutral-500 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100 dark:hover:border-neutral-500 dark:hover:bg-neutral-800"
          >
            <svg v-if="isDark" class="size-4 fill-none stroke-current stroke-[1.6]" viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="12" r="4" />
              <path stroke-linecap="round" d="M12 2.5v2M12 19.5v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2.5 12h2M19.5 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
            </svg>
            <svg v-else class="size-4 fill-none stroke-current stroke-[1.6]" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.25A8.25 8.25 0 0 1 9.75 3.75a8.25 8.25 0 1 0 10.5 10.5Z" />
            </svg>
            <span>{{ isDark ? '日間' : '夜間' }}</span>
          </button>
        </div>
      </header>
      <main class="mx-auto w-full max-w-[1200px] flex-1 px-4 py-8 sm:px-6 md:py-12 lg:px-10">
        <RouterView />
      </main>
      <footer class="flex justify-between gap-5 border-t border-neutral-200 px-4 py-5 text-[13px] text-neutral-500 sm:px-6 lg:px-10 dark:border-neutral-800 dark:text-neutral-400">
        <span>© 數位商品平台</span>
        <span>簡單、安全、即時交付</span>
      </footer>
    </div>

    <div class="pointer-events-none fixed right-4 bottom-4 z-50 grid w-[calc(100%-2rem)] max-w-sm gap-2" aria-live="polite">
      <TransitionGroup
        enter-from-class="translate-y-2 opacity-0"
        leave-to-class="opacity-0"
        enter-active-class="transition duration-200"
        leave-active-class="transition duration-200"
      >
        <div
          v-for="toast in toasts.items"
          :key="toast.id"
          :class="toast.type === 'error'
            ? 'border-neutral-950 bg-white text-neutral-950 dark:border-white dark:bg-neutral-900 dark:text-white'
            : 'border-neutral-950 bg-neutral-950 text-white dark:border-white dark:bg-white dark:text-neutral-950'"
          class="pointer-events-auto flex items-start gap-3 rounded-md border px-4 py-3 text-sm shadow-lg shadow-black/15"
          role="status"
        >
          <span class="mt-0.5 font-semibold">{{ toast.type === 'error' ? '!' : '✓' }}</span>
          <span class="flex-1">{{ toast.message }}</span>
        </div>
      </TransitionGroup>
    </div>
  </div>
</template>
