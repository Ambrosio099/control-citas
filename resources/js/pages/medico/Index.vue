<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';

defineProps<{
    medico: string;
    servicio: string | null;
    especialidades: Array<{
        id: number;
        nombre: string;
        principal: boolean;
    }>;
    total: number;
    hoy: number;
    pendientes: number;
    atendidas: number;
    citas: Array<{
        id: number;
        paciente: string;
        fecha: string;
        estado: string;
    }>;
}>();

const procesando = ref<number | null>(null);
const errorEstado = ref('');

function cambiarEstado(id: number, estado: 'confirmada' | 'atendida') {
    if (procesando.value !== null) {
        return;
    }

    const mensaje =
        estado === 'confirmada'
            ? '¿Confirmar esta cita?'
            : '¿Marcar esta cita como atendida?';

    if (!confirm(mensaje)) {
        return;
    }

    procesando.value = id;
    errorEstado.value = '';

    router.patch(
        `/medico/citas/${id}/estado`,
        { estado },
        {
            preserveScroll: true,

            onError: (errors) => {
                errorEstado.value =
                    errors.estado ?? 'No se pudo actualizar la cita.';
            },

            onFinish: () => {
                procesando.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Panel médico" />

    <AppLayout>
        <div class="mx-auto w-full max-w-6xl space-y-6 p-6">
            <!-- Encabezado del panel -->
            <div>
                <h1 class="text-3xl font-bold">Bienvenido, {{ medico }}</h1>

                <p class="mt-2 text-gray-500">Panel de control médico</p>

                <p class="mt-1 font-semibold text-blue-500">
                    {{ servicio ?? 'Sin servicio asignado' }}
                </p>
            </div>

            <!-- Especialidades del médico -->
            <section class="space-y-4 rounded-xl border p-4">
                <div>
                    <h2 class="text-xl font-bold">Mis especialidades</h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Consulta tus especialidades registradas.
                    </p>
                </div>

                <p
                    v-if="especialidades.length === 0"
                    class="rounded-lg border p-3 text-sm text-gray-500"
                >
                    Todavía no tienes especialidades asignadas.
                </p>

                <div v-else class="grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="especialidad in especialidades"
                        :key="especialidad.id"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3"
                    >
                        <span class="font-medium">
                            {{ especialidad.nombre }}
                        </span>

                        <span
                            v-if="especialidad.principal"
                            class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800"
                        >
                            Principal
                        </span>
                    </div>
                </div>

                <p class="text-sm text-gray-500">
                    Las especialidades son administradas exclusivamente por el
                    administrador.
                </p>
            </section>

            <!-- Estadísticas del médico -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-xl border p-4">
                    <p>Total de citas</p>

                    <p class="mt-2 text-3xl font-bold text-blue-500">
                        {{ total }}
                    </p>
                </div>

                <div class="rounded-xl border p-4">
                    <p>Citas de hoy</p>

                    <p class="mt-2 text-3xl font-bold text-cyan-500">
                        {{ hoy }}
                    </p>
                </div>

                <div class="rounded-xl border p-4">
                    <p>Pendientes</p>

                    <p class="mt-2 text-3xl font-bold text-yellow-500">
                        {{ pendientes }}
                    </p>
                </div>

                <div class="rounded-xl border p-4">
                    <p>Atendidas</p>

                    <p class="mt-2 text-3xl font-bold text-green-500">
                        {{ atendidas }}
                    </p>
                </div>
            </div>

            <!-- Agenda médica -->
            <section class="rounded-xl border p-4">
                <h2 class="mb-4 text-xl font-bold">Mi agenda</h2>

                <!-- Mensajes de error -->
                <p
                    v-if="errorEstado"
                    role="alert"
                    class="mb-4 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-700"
                >
                    {{ errorEstado }}
                </p>

                <!-- Médico sin servicio -->
                <p v-if="!servicio">Todavía no tienes un servicio asignado.</p>

                <!-- Agenda vacía -->
                <p v-else-if="citas.length === 0">
                    No tienes citas registradas.
                </p>

                <!-- Listado de citas -->
                <div v-else class="space-y-3">
                    <div
                        v-for="cita in citas"
                        :key="cita.id"
                        class="rounded-lg border p-4"
                    >
                        <!-- Información del paciente -->
                        <div
                            class="flex flex-wrap items-center justify-between gap-3"
                        >
                            <div>
                                <p class="font-semibold">
                                    {{ cita.paciente }}
                                </p>

                                <p class="text-sm text-gray-500">
                                    {{ cita.fecha }}
                                </p>
                            </div>

                            <!-- Estado de la cita -->
                            <span
                                class="rounded-full px-3 py-1 text-sm font-medium capitalize"
                                :class="{
                                    'bg-yellow-100 text-yellow-800':
                                        cita.estado === 'pendiente',

                                    'bg-blue-100 text-blue-800':
                                        cita.estado === 'confirmada',

                                    'bg-green-100 text-green-800':
                                        cita.estado === 'atendida',
                                }"
                            >
                                {{ cita.estado }}
                            </span>
                        </div>

                        <!-- Acciones del médico -->
                        <div class="mt-3 flex flex-wrap gap-2">
                            <!-- Confirmar cita -->
                            <button
                                v-if="cita.estado === 'pendiente'"
                                type="button"
                                :disabled="procesando !== null"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                                @click="cambiarEstado(cita.id, 'confirmada')"
                            >
                                {{
                                    procesando === cita.id
                                        ? 'Procesando...'
                                        : 'Confirmar cita'
                                }}
                            </button>

                            <!-- Marcar como atendida -->
                            <button
                                v-if="cita.estado === 'confirmada'"
                                type="button"
                                :disabled="procesando !== null"
                                class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-50"
                                @click="cambiarEstado(cita.id, 'atendida')"
                            >
                                {{
                                    procesando === cita.id
                                        ? 'Procesando...'
                                        : 'Marcar como atendida'
                                }}
                            </button>

                            <!-- Consulta finalizada -->
                            <p
                                v-if="cita.estado === 'atendida'"
                                class="text-sm font-medium text-green-500"
                            >
                                ✓ Consulta finalizada
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
