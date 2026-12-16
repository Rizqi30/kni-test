<template>
    <span :class="badgeClass" class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium">
        {{ label }}
    </span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
});

const STATUS_MAP = {
    draft: { label: 'Draft', cls: 'bg-slate-100 text-slate-700' },
    confirmed: { label: 'Confirmed', cls: 'bg-blue-100 text-blue-800' },
    partially_shipped: { label: 'Partially Shipped', cls: 'bg-amber-100 text-amber-800' },
    completed: { label: 'Completed', cls: 'bg-emerald-100 text-emerald-800' },
    cancelled: { label: 'Cancelled', cls: 'bg-rose-100 text-rose-800' },
};

const label = computed(() => STATUS_MAP[props.status]?.label ?? props.status);
const badgeClass = computed(() => STATUS_MAP[props.status]?.cls ?? 'bg-slate-100 text-slate-700');
</script>
