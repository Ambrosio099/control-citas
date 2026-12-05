<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Especialidad = {
    id: number;
    nombre: string;
};

type EspecialidadAsignada = Especialidad & {
    principal: boolean;
};

type Medico = {
    id: number;
    nombre: string;
    especialidades: EspecialidadAsignada[];
};

const props = defineProps<{
    medicos: Medico[];
    especialidadesDisponibles: Especialidad[];
}>();

const medicoId = ref<number | null>(null);
const mensajeExito = ref('');

const medicoSeleccionado = computed(() =>
    props.medicos.find((medico) => medico.id === medicoId.value),
);

const form = useForm({
    especialidades: [] as number[],
    principal_id: null as number | null,
});

const especialidadesSeleccionadas = computed(() =>
    props.especialidadesDisponibles.filter((especialidad) =>
        form.especialidades.includes(especialidad.id),
    ),
);

function cargarEspecialidades() {
    form.reset();
    form.clearErrors();
    mensajeExito.value = '';

    const medico = medicoSeleccionado.value;

    if (!medico) {
        return;
    }

    form.especialidades = medico.especialidades.map(
        (especialidad) => especialidad.id,
    );

    form.principal_id =
        medico.especialidades.find((especialidad) => especialidad.principal)
            ?.id ?? null;
}

function verificarPrincipal() {
    if (
        form.principal_id !== null &&
        !form.especialidades.includes(form.principal_id)
    ) {
        form.principal_id = null;
    }
}

function guardarEspecialidades() {
    if (medicoId.value === null || form.processing) {
        return;
    }

    verificarPrincipal();

    if (!window.confirm('¿Deseas guardar estas especialidades?')) {
        return;
    }

    mensajeExito.value = '';

    form.patch(`/admin/medicos/${medicoId.value}/especialidades`, {
        preserveScroll: true,

        onSuccess: () => {
            cargarEspecialidades();
            mensajeExito.value = 'Especialidades actualizadas correctamente.';
        },
    });
}
</script>

<template>
    <section id="especialidades" class="space-y-4 rounded-xl border p-4">
        <div>
            <h2 class="text-xl font-bold">Especialidades médicas</h2>

            <p class="mt-1 text-sm text-gray-500">
                Administra las especialidades de cada médico.
            </p>
        </div>

        <p
            v-if="mensajeExito"
            role="status"
            class="rounded-lg bg-green-100 p-3 text-green-800"
        >
            {{ mensajeExito }}
        </p>

        <p v-if="medicos.length === 0" class="text-gray-500">
            No hay médicos registrados.
        </p>

        <template v-else>
            <div>
                <label
                    for="especialidades_medico"
                    class="mb-1 block font-medium"
                >
                    Seleccionar médico
                </label>

                <select
                    id="especialidades_medico"
                    v-model="medicoId"
                    :disabled="form.processing"
                    class="w-full rounded-lg border bg-background p-3"
                    @change="cargarEspecialidades"
                >
                    <option :value="null">Selecciona un médico</option>

                    <option
                        v-for="medico in medicos"
                        :key="medico.id"
                        :value="medico.id"
                    >
                        {{ medico.nombre }}
                    </option>
                </select>
            </div>

            <form
                v-if="medicoSeleccionado"
                class="space-y-4 rounded-xl border p-4"
                @submit.prevent="guardarEspecialidades"
            >
                <h3 class="text-lg font-semibold">
                    {{ medicoSeleccionado.nombre }}
                </h3>

                <fieldset :disabled="form.processing">
                    <legend class="mb-3 font-medium">
                        Especialidades disponibles
                    </legend>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <label
                            v-for="especialidad in especialidadesDisponibles"
                            :key="especialidad.id"
                            class="flex cursor-pointer items-center gap-3 rounded-lg border p-3"
                        >
                            <input
                                v-model="form.especialidades"
                                type="checkbox"
                                :value="especialidad.id"
                                class="h-4 w-4"
                                @change="verificarPrincipal"
                            />

                            <span>{{ especialidad.nombre }}</span>
                        </label>
                    </div>
                </fieldset>

                <p class="text-sm text-gray-500">
                    Especialidades seleccionadas:
                    {{ form.especialidades.length }}
                </p>

                <div>
                    <label
                        for="especialidad_principal"
                        class="mb-1 block font-medium"
                    >
                        Especialidad principal
                    </label>

                    <select
                        id="especialidad_principal"
                        v-model="form.principal_id"
                        :disabled="form.processing"
                        class="w-full rounded-lg border bg-background p-3"
                    >
                        <option :value="null">
                            Sin especialidad principal
                        </option>

                        <option
                            v-for="especialidad in especialidadesSeleccionadas"
                            :key="especialidad.id"
                            :value="especialidad.id"
                        >
                            {{ especialidad.nombre }}
                        </option>
                    </select>
                </div>

                <div
                    v-if="form.hasErrors"
                    role="alert"
                    class="space-y-1 rounded-lg bg-red-100 p-3 text-sm text-red-800"
                >
                    <p v-for="(error, campo) in form.errors" :key="campo">
                        {{ error }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-green-600 px-4 py-2 font-medium text-white hover:bg-green-700 disabled:opacity-50"
                >
                    {{
                        form.processing
                            ? 'Guardando...'
                            : 'Guardar especialidades'
                    }}
                </button>

                <p class="text-sm text-gray-500">
                    Las especialidades no modifican las agendas ni los permisos
                    de acceso a documentos médicos.
                </p>
            </form>
        </template>
    </section>
</template>
