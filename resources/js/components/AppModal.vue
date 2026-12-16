<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
            @click.self="$emit('close')"
        >
            <div class="w-full max-w-lg rounded-lg border border-slate-200 bg-white p-5 shadow-lg">
                <div class="mb-4 flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
                    <button
                        type="button"
                        class="text-slate-400 hover:text-slate-600"
                        @click="$emit('close')"
                    >
                        ✕
                    </button>
                </div>

                <div>
                    <slot />
                </div>

                <div v-if="$slots.footer" class="mt-5 flex justify-end gap-2 border-t border-slate-200 pt-3">
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
defineProps({
    open: { type: Boolean, required: true },
    title: { type: String, required: true },
});

defineEmits(['close']);
</script>
