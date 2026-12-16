<template>
    <div class="mx-auto mt-16 max-w-sm rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-1 text-lg font-semibold text-slate-900">Login KNI B2B</h1>
        <p class="mb-5 text-sm text-slate-500">Masuk untuk mengelola order &amp; refund.</p>

        <div v-if="error" class="mb-4 rounded border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {{ error }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                <input
                    v-model="email"
                    type="email"
                    required
                    class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                    placeholder="admin@kni.test"
                />
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                <input
                    v-model="password"
                    type="password"
                    required
                    class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                    placeholder="password"
                />
            </div>

            <button
                type="submit"
                :disabled="loading"
                class="w-full rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50"
            >
                {{ loading ? 'Memproses...' : 'Masuk' }}
            </button>
        </form>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuth } from '../composables/useAuth';

const router = useRouter();
const { login, loading, error } = useAuth();

const email = ref('admin@kni.test');
const password = ref('password');

async function submit() {
    await login(email.value, password.value);
    router.push({ name: 'orders' });
}
</script>
