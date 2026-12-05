<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { MailCheck } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

defineOptions({
    layout: {
        title: 'Verifica tu correo electrónico',
        description: 'Confirma tu correo para acceder a Control Citas.',
    },
});

defineProps<{
    status?: string;
}>();

const form = useForm<{ email?: string }>({});
const logoutForm = useForm({});

function reenviarCorreo() {
    form.post('/email/verification-notification', {
        preserveScroll: true,
    });
}

function cerrarSesion() {
    logoutForm.post('/logout');
}
</script>

<template>
    <Head title="Verificar correo electrónico" />

    <div class="flex flex-col gap-6">
        <div class="flex justify-center">
            <div
                class="flex size-20 items-center justify-center rounded-full bg-green-100 dark:bg-green-950"
            >
                <MailCheck class="size-10 text-green-600 dark:text-green-400" />
            </div>
        </div>

        <p class="text-center text-sm text-muted-foreground">
            Te hemos enviado un enlace de verificación a tu correo electrónico.
            Abre el mensaje y confirma tu dirección para comenzar a utilizar
            nuestro sistema de citas médicas.
        </p>

        <div
            v-if="status === 'verification-link-sent'"
            role="status"
            class="rounded-lg border border-green-200 bg-green-50 p-4 text-center text-sm font-medium text-green-700 dark:border-green-800 dark:bg-green-950 dark:text-green-300"
        >
            Hemos enviado un nuevo enlace de verificación a tu correo
            electrónico.
        </div>

        <div
            class="rounded-lg border bg-muted/50 p-4 text-sm text-muted-foreground"
        >
            <p class="mb-2 font-semibold text-foreground">
                ¿No encuentras el correo?
            </p>

            <ul class="list-disc space-y-1 pl-5">
                <li>Revisa tu bandeja de entrada.</li>
                <li>Consulta la carpeta de correo no deseado.</li>
                <li>Solicita un nuevo enlace de verificación.</li>
            </ul>
        </div>

        <form class="flex flex-col gap-3" @submit.prevent="reenviarCorreo">
            <Button type="submit" class="w-full" :disabled="form.processing">
                <Spinner v-if="form.processing" />

                {{
                    form.processing
                        ? 'Enviando correo...'
                        : 'Reenviar correo de verificación'
                }}
            </Button>

            <InputError :message="form.errors.email" />
        </form>

        <form @submit.prevent="cerrarSesion">
            <Button
                type="submit"
                variant="ghost"
                class="w-full text-muted-foreground"
                :disabled="logoutForm.processing"
            >
                <Spinner v-if="logoutForm.processing" />
                Cerrar sesión
            </Button>
        </form>
    </div>
</template>
