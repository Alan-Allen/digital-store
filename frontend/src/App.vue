<script setup>
import { RouterLink, RouterView } from 'vue-router'
import { useCartStore } from '@/stores/cart'

const cart = useCartStore()
</script>

<template>
  <header class="sticky top-0 z-50 border-b border-white/10 bg-[#001137]/95 text-white backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
      <RouterLink to="/" class="flex items-center gap-3 text-lg font-bold tracking-wide">
        <span class="grid size-9 place-items-center rounded-full bg-[#5f9dd6] text-[#001137]">數</span>
        <span>數位物品商店</span>
      </RouterLink>
      <nav class="flex items-center gap-1 sm:gap-2">
        <RouterLink
          to="/"
          class="rounded-lg px-3 py-2 text-sm text-slate-200 transition hover:bg-white/10 hover:text-white"
          active-class="bg-white/10 text-[#79b8eb]"
        >
          商品
        </RouterLink>
        <RouterLink
          to="/cart"
          class="rounded-lg px-3 py-2 text-sm text-slate-200 transition hover:bg-white/10 hover:text-white"
          active-class="bg-white/10 text-[#79b8eb]"
        >
          購物車 <span class="ml-1 rounded-full bg-[#5f9dd6] px-2 py-0.5 text-xs text-[#001137]">{{ cart.totalCount }}</span>
        </RouterLink>
        <RouterLink
          to="/purchases"
          class="hidden rounded-lg px-3 py-2 text-sm text-slate-200 transition hover:bg-white/10 hover:text-white sm:inline-block"
          active-class="bg-white/10 text-[#79b8eb]"
        >
          已購資產
        </RouterLink>
        <RouterLink
          to="/admin/products"
          class="hidden rounded-lg px-3 py-2 text-sm text-slate-200 transition hover:bg-white/10 hover:text-white md:inline-block"
          active-class="bg-white/10 text-[#79b8eb]"
        >
          管理後台
        </RouterLink>
      </nav>
    </div>
  </header>
  <main class="min-h-[calc(100vh-69px)] bg-[#f5f7fa]">
    <RouterView />
  </main>
</template>
