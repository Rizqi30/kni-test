<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold text-slate-900">Daftar Order B2B</h1>
        </div>

        <div v-if="error" class="rounded border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {{ error }}
        </div>

        <AppTable :columns="columns" :rows="orders">
            <template #cell-invoice_no="{ row }">
                <router-link
                    :to="{ name: 'order-detail', params: { id: row.id } }"
                    class="font-medium text-blue-600 hover:underline"
                >
                    {{ row.invoice_no }}
                </router-link>
            </template>

            <template #cell-customer="{ row }">
                {{ row.customer?.name }}
            </template>

            <template #cell-status="{ row }">
                <StatusBadge :status="row.status" />
            </template>

            <template #cell-grand_total="{ row }">
                {{ formatRupiah(row.grand_total) }}
            </template>
        </AppTable>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import AppTable from '../components/AppTable.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { useApi } from '../composables/useApi';

const { error, request } = useApi();
const orders = ref([]);

const columns = [
    { key: 'invoice_no', label: 'No. Invoice' },
    { key: 'customer', label: 'Customer' },
    { key: 'status', label: 'Status' },
    { key: 'grand_total', label: 'Grand Total' },
];

function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value || 0);
}

onMounted(async () => {
    const res = await request('/orders');
    orders.value = res.data || [];
});
</script>
