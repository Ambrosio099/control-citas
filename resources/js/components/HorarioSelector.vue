<script setup lang="ts">
import { ref, watch } from 'vue';

type Horario = {
    hora: string;
    disponible: boolean;
};

const props = defineProps<{
    servicioId: number | null;
    citaId?: number;
}>();

const modelo = defineModel<string>({ required: true });

const fecha = ref(modelo.value.split('T')[0] ?? '');
const horarios = ref<Horario[]>([]);
const cargando = ref(false);
const mensaje = ref('');

watch(
    [() => props.servicioId, fecha],
    async ([servicioId, dia], anterior, onCleanup) => {
        const controlador = new AbortController();

        onCleanup(() => controlador.abort());

        horarios.value = [];
        mensaje.value = '';
        cargando.value = false;

        if (anterior?.length) {
            modelo.value = '';
        }

        if (!servicioId || !dia) {
            return;
        }

        cargando.value = true;

        try {
            const parametros = new URLSearchParams({
                servicio_id: String(servicioId),
                fecha: dia,
            });

            if (props.citaId) {
                parametros.set('cita_id', String(props.citaId));
            }

            const respuesta = await fetch(
                `/citas/disponibilidad?${parametros.toString()}`,
                {
                    headers: {
                        Accept: 'application/json',
                    },
                    signal: controlador.signal,
                },
            );

            if (!respuesta.ok) {
                throw new Error('No se pudieron consultar los horarios.');
            }

            const datos = await respuesta.json();

            if (controlador.signal.aborted) {
                return;
            }

            horarios.value = datos.horarios;

            if (
                modelo.value &&
                !horarios.value.some(
                    (h) => h.disponible && modelo.value === `${dia}T${h.hora}`,
                )
            ) {
                modelo.value = '';
            }
        } catch {
            if (!controlador.signal.aborted) {
                mensaje.value = 'No se pudieron cargar los horarios.';
                modelo.value = '';
            }
        } finally {
            if (!controlador.signal.aborted) {
                cargando.value = false;
            }
        }
    },
    { immediate: true },
);

function seleccionar(horario: Horario) {
    mensaje.value = '';

    if (!horario.disponible) {
        mensaje.value =
            'Este horario no está disponible. Por favor, selecciona otro horario disponible.';

        return;
    }

    modelo.value = `${fecha.value}T${horario.hora}`;
}
</script>

<template>
    <div class="space-y-4">
        <div>
            <label for="fecha-consulta" class="block">
                Fecha de consulta
            </label>

            <input
                id="fecha-consulta"
                v-model="fecha"
                type="date"
                :disabled="!servicioId"
                class="w-full rounded border bg-neutral-900 p-2 text-white [color-scheme:dark]"
            />
        </div>

        <p v-if="!servicioId" class="text-sm text-gray-400">
            Primero selecciona un servicio médico.
        </p>

        <p v-else-if="!fecha" class="text-sm text-gray-400">
            Selecciona una fecha para consultar los horarios.
        </p>

        <p v-else-if="cargando" class="text-sm text-gray-400">
            Consultando horarios disponibles...
        </p>

        <div v-else-if="horarios.length > 0" class="space-y-3">
            <h2 class="font-semibold">Selecciona un horario</h2>

            <div class="flex flex-wrap gap-3 text-xs">
                <span class="text-green-400">● Disponible</span>
                <span class="text-red-400">● No disponible</span>
                <span class="text-blue-400">● Seleccionado</span>
            </div>

            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                <button
                    v-for="horario in horarios"
                    :key="horario.hora"
                    type="button"
                    :aria-pressed="modelo === `${fecha}T${horario.hora}`"
                    :aria-label="`${horario.hora}, ${
                        horario.disponible ? 'disponible' : 'no disponible'
                    }`"
                    class="rounded p-2 text-sm font-semibold text-white transition-colors"
                    :class="
                        !horario.disponible
                            ? 'bg-red-700 hover:bg-red-800'
                            : modelo === `${fecha}T${horario.hora}`
                              ? 'bg-blue-600'
                              : 'bg-green-700 hover:bg-green-800'
                    "
                    @click="seleccionar(horario)"
                >
                    {{ horario.hora }}
                </button>
            </div>
        </div>

        <p v-else-if="!mensaje" class="text-sm text-gray-400">
            No hay horarios para esta fecha.
        </p>

        <p v-if="mensaje" role="alert" class="text-sm text-red-400">
            {{ mensaje }}
        </p>

        <p v-if="modelo && !cargando" class="text-sm text-green-400">
            Horario seleccionado: {{ modelo.split('T')[1] }}
        </p>
    </div>
</template>
