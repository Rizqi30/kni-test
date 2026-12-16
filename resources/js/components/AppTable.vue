<template>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                <tr>
                    <th v-for="col in columns" :key="col.key" class="px-4 py-3">
                        {{ col.label }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <tr v-if="rows.length === 0">
                    <td :colspan="columns.length" class="px-4 py-6 text-center text-slate-500">
                        Tidak ada data.
                    </td>
                </tr>
                <tr v-for="(row, idx) in rows" :key="row.id ?? idx" class="hover:bg-slate-50">
                    <td v-for="col in columns" :key="col.key" class="px-4 py-3">
                        <slot :name="`cell-${col.key}`" :row="row">
                            {{ row[col.key] }}
                        </slot>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<script setup>
defineProps({
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
});
</script>
