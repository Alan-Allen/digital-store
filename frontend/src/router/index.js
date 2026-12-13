import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '@/views/HomeView.vue'
import CartView from '@/views/CartView.vue'
import MyPurchasesView from '@/views/MyPurchasesView.vue'
import ProductManage from '@/views/admin/ProductManage.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'home', component: HomeView },
    { path: '/cart', name: 'cart', component: CartView },
    { path: '/purchases', name: 'purchases', component: MyPurchasesView },
    { path: '/admin/products', name: 'admin-products', component: ProductManage },
  ],
})

export default router
