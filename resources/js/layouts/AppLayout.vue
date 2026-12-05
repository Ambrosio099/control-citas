<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle, XCircle } from '@lucide/vue';
import { computed } from 'vue';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

interface FlashMessages {
    success?: string | null;
    warning?: string | null;
    error?: string | null;
}

const page = usePage();

const flash = computed(
    () => (page.props.flash as FlashMessages | undefined) ?? {},
);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            v-if="flash.success || flash.warning || flash.error"
            class="space-y-3 px-4 pt-4"
        >
            <div
                v-if="flash.success"
                role="status"
                class="flex items-center gap-3 rounded-lg border border-green-300 bg-green-50 p-4 text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200"
            >
                <CheckCircle class="size-5 shrink-0" />

                <span>{{ flash.success }}</span>
            </div>

            <div
                v-if="flash.warning"
                role="alert"
                class="flex items-center gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
            >
                <AlertTriangle class="size-5 shrink-0" />

                <span>{{ flash.warning }}</span>
            </div>

            <div
                v-if="flash.error"
                role="alert"
                class="flex items-center gap-3 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200"
            >
                <XCircle class="size-5 shrink-0" />

                <span>{{ flash.error }}</span>
            </div>
        </div>

        <slot />
    </AppLayout>
</template>
