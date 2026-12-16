import { createRouter, createWebHistory } from 'vue-router';
import LoginPage from './pages/LoginPage.vue';
import OrdersPage from './pages/OrdersPage.vue';
import OrderDetailPage from './pages/OrderDetailPage.vue';

const routes = [
    { path: '/login', name: 'login', component: LoginPage },
    { path: '/', redirect: '/orders' },
    { path: '/orders', name: 'orders', component: OrdersPage, meta: { requiresAuth: true } },
    { path: '/orders/:id', name: 'order-detail', component: OrderDetailPage, meta: { requiresAuth: true } },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to) => {
    const token = localStorage.getItem('auth_token');
    if (to.meta.requiresAuth && !token) {
        return { name: 'login' };
    }
    if (to.name === 'login' && token) {
        return { name: 'orders' };
    }
    return true;
});

export default router;
