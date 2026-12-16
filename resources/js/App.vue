<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <header v-if="user" class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
                <div class="flex items-center gap-6">
                    <router-link to="/orders" class="text-base font-semibold text-slate-900">
                        KNI B2B Orders
                    </router-link>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    <span class="text-slate-600">{{ user.name }} ({{ user.role }})</span>
                    <button
                        type="button"
                        class="rounded border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-100"
                        @click="handleLogout"
                    >
                        Logout
                    </button>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6">
            <router-view />
        </main>
    </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { useAuth } from './composables/useAuth';

const router = useRouter();
const { user, logout } = useAuth();

async function handleLogout() {
    await logout();
    router.push({ name: 'login' });
}
</script>
