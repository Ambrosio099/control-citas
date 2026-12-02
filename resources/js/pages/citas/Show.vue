<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    cita: {
        id: number;
        fecha: string;
        estado: string;
        servicio: string;
        duracion: number;
        precio: number | string;
        notas: string | null;
        reportes: Array<{
            id: number;
            nombre_original: string;
            tipo_mime: string;
            tamano: number;
            fecha: string;
        }>;
    };
}>();

const archivoInput = ref<HTMLInputElement | null>(null);

const eliminando = ref<number | null>(null);
const errorEliminacion = ref('');

const form = useForm({
    archivo: null as File | null,
});

function seleccionarArchivo(event: Event) {
    const input = event.target as HTMLInputElement;

    form.archivo = input.files?.[0] ?? null;
}

function subirDocumento() {
    form.post(`/citas/${props.cita.id}/reportes`, {
        forceFormData: true,

        onSuccess: () => {
            form.reset();

            if (archivoInput.value) {
                archivoInput.value.value = '';
            }
        },
    });
}

function eliminarDocumento(id: number) {
    if (eliminando.value !== null) {
        return;
    }

    if (
        !confirm(
            '¿Seguro que deseas eliminar este documento? Esta acción no se puede deshacer.',
        )
    ) {
        return;
    }

    eliminando.value = id;
    errorEliminacion.value = '';

    router.delete(`/reportes/${id}`, {
        preserveScroll: true,

        onError: (errors) => {
            errorEliminacion.value =
                errors.reporte || 'No se pudo eliminar el documento.';
        },

        onFinish: () => {
            eliminando.value = null;
        },
    });
}

function formatearTamano(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} bytes`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(2)} KiB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(2)} MiB`;
}
</script>

<template>
    <div class="mx-auto max-w-xl p-6 text-white">
        <h1 class="mb-6 text-2xl font-bold">Detalles de mi cita</h1>

        <div
            class="space-y-4 rounded-lg border border-neutral-700 bg-neutral-900 p-6"
        >
            <div>
                <p class="text-sm text-neutral-400">Número de cita</p>
                <p>#{{ cita.id }}</p>
            </div>

            <div>
                <p class="text-sm text-neutral-400">Servicio médico</p>
                <p>{{ cita.servicio }}</p>
            </div>

            <div>
                <p class="text-sm text-neutral-400">Fecha y hora</p>
                <p>{{ cita.fecha }}</p>
            </div>

            <div>
                <p class="text-sm text-neutral-400">Duración</p>
                <p>{{ cita.duracion }} minutos</p>
            </div>

            <div>
                <p class="text-sm text-neutral-400">Precio</p>
                <p>${{ cita.precio }} MXN</p>
            </div>

            <div>
                <p class="text-sm text-neutral-400">Estado</p>
                <p class="font-semibold text-yellow-400">
                    {{ cita.estado }}
                </p>
            </div>

            <div>
                <p class="text-sm text-neutral-400">Motivo de consulta</p>
                <p>{{ cita.notas || 'Sin motivo registrado' }}</p>
            </div>
        </div>

        <div
            class="mt-6 space-y-4 rounded-lg border border-neutral-700 bg-neutral-900 p-6"
        >
            <h2 class="text-xl font-bold">Documentos médicos</h2>

            <p
                v-if="errorEliminacion"
                class="rounded border border-red-700 bg-red-950 p-3 text-sm text-red-400"
            >
                {{ errorEliminacion }}
            </p>

            <p
                v-if="cita.reportes.length === 0"
                class="text-sm text-neutral-400"
            >
                Todavía no tienes documentos adjuntos.
            </p>

            <ul v-else class="space-y-3">
                <li
                    v-for="reporte in cita.reportes"
                    :key="reporte.id"
                    class="space-y-2 rounded-lg border border-neutral-700 p-4"
                >
                    <p class="font-semibold break-all">
                        {{ reporte.nombre_original }}
                    </p>

                    <p class="text-sm text-neutral-400">
                        Tipo: {{ reporte.tipo_mime }}
                    </p>

                    <p class="text-sm text-neutral-400">
                        Tamaño: {{ formatearTamano(reporte.tamano) }}
                    </p>

                    <p class="text-sm text-neutral-400">
                        Fecha de subida: {{ reporte.fecha }}
                    </p>

                    <p class="text-sm text-green-400">
                        Documento adjuntado correctamente
                    </p>

                    <div class="mt-3 flex flex-wrap gap-3">
                        <a
                            :href="`/reportes/${reporte.id}/download`"
                            class="inline-block rounded bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700"
                        >
                            Descargar documento
                        </a>

                        <button
                            type="button"
                            :disabled="eliminando !== null"
                            class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700 disabled:opacity-50"
                            @click="eliminarDocumento(reporte.id)"
                        >
                            {{
                                eliminando === reporte.id
                                    ? 'Eliminando...'
                                    : 'Eliminar documento'
                            }}
                        </button>
                    </div>
                </li>
            </ul>

            <hr class="border-neutral-700" />

            <form class="space-y-4" @submit.prevent="subirDocumento">
                <div>
                    <label for="archivo" class="mb-2 block">
                        Adjuntar documento
                    </label>

                    <input
                        id="archivo"
                        ref="archivoInput"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="w-full rounded border border-neutral-700 p-2"
                        required
                        @change="seleccionarArchivo"
                    />

                    <p class="mt-2 text-sm text-neutral-400">
                        Formatos permitidos: PDF, JPG, JPEG y PNG. Tamaño
                        máximo: 5 MiB.
                    </p>

                    <p
                        v-if="form.errors.archivo"
                        class="mt-2 text-sm text-red-500"
                    >
                        {{ form.errors.archivo }}
                    </p>
                </div>

                <div v-if="form.progress">
                    <progress
                        :value="form.progress.percentage"
                        max="100"
                        class="w-full"
                    ></progress>

                    <p class="text-sm">{{ form.progress.percentage }}%</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing || !form.archivo"
                    class="rounded bg-green-600 px-4 py-2 text-white disabled:opacity-50"
                >
                    {{
                        form.processing
                            ? 'Subiendo documento...'
                            : 'Subir documento'
                    }}
                </button>
            </form>
        </div>

        <Link
            href="/citas"
            class="mt-6 inline-block rounded bg-blue-600 px-4 py-2 text-white"
        >
            Volver a mis citas
        </Link>
    </div>
</template>
