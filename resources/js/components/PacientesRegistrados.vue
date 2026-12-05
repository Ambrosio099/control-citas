<script setup lang="ts">
import { computed, ref } from 'vue';

// Estructura de los datos de cada paciente.
type Paciente = {
    id: number;
    nombre: string;
    email: string;
    fecha_registro: string | null;
    total_citas: number;
};

// Recibir los pacientes desde el panel administrativo.
const props = defineProps<{
    pacientes: Paciente[];
}>();

// Texto introducido en el buscador.
const busqueda = ref('');

// Filtrar pacientes por nombre o correo electrónico.
const pacientesFiltrados = computed(() => {
    const texto = busqueda.value.trim().toLowerCase();

    return props.pacientes.filter(
        (paciente) =>
            paciente.nombre.toLowerCase().includes(texto) ||
            paciente.email.toLowerCase().includes(texto),
    );
});
</script>

<template>
    <section class="space-y-4 rounded-xl border p-4">
        <!-- Encabezado -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-bold">Pacientes registrados</h2>

            <span
                class="rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800"
            >
                {{ pacientes.length }} pacientes
            </span>
        </div>

        <p class="text-sm text-gray-500">
            Consulta la información general de los pacientes registrados en
            Control Citas.
        </p>

        <!-- Buscador -->
        <div>
            <label for="buscar_paciente" class="mb-2 block font-medium">
                Buscar paciente
            </label>

            <div class="flex flex-wrap gap-2">
                <input
                    id="buscar_paciente"
                    v-model="busqueda"
                    type="search"
                    placeholder="Buscar por nombre o correo electrónico..."
                    class="min-w-0 flex-1 rounded-lg border bg-transparent p-3"
                />

                <button
                    v-if="busqueda"
                    type="button"
                    class="rounded-lg border px-4 py-2 font-medium"
                    @click="busqueda = ''"
                >
                    Limpiar
                </button>
            </div>
        </div>

        <!-- Cantidad de resultados -->
        <p class="text-sm text-gray-500">
            Mostrando {{ pacientesFiltrados.length }} de
            {{ pacientes.length }} pacientes.
        </p>

        <!-- Mensajes cuando no hay resultados -->
        <p
            v-if="pacientes.length === 0"
            class="rounded-lg border p-4 text-center text-gray-500"
        >
            Todavía no hay pacientes registrados.
        </p>

        <p
            v-else-if="pacientesFiltrados.length === 0"
            class="rounded-lg border p-4 text-center text-gray-500"
        >
            No se encontraron pacientes con esa búsqueda.
        </p>

        <!-- Tabla de pacientes -->
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b">
                    <tr>
                        <th class="p-3">ID</th>
                        <th class="p-3">Nombre</th>
                        <th class="p-3">Correo electrónico</th>
                        <th class="p-3">Fecha de registro</th>
                        <th class="p-3 text-center">Total de citas</th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="paciente in pacientesFiltrados"
                        :key="paciente.id"
                        class="border-b"
                    >
                        <td class="p-3">
                            {{ paciente.id }}
                        </td>

                        <td class="p-3 font-medium">
                            {{ paciente.nombre }}
                        </td>

                        <td class="p-3">
                            {{ paciente.email }}
                        </td>

                        <td class="p-3">
                            {{ paciente.fecha_registro ?? 'Sin fecha' }}
                        </td>

                        <td class="p-3 text-center">
                            <span
                                class="rounded-full bg-blue-100 px-3 py-1 font-medium text-blue-800"
                            >
                                {{ paciente.total_citas }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Aviso de privacidad -->
        <div class="rounded-lg border p-3 text-sm text-gray-500">
            Este apartado es únicamente de consulta. Los documentos médicos y
            los datos privados de las citas permanecen protegidos.
        </div>
    </section>
</template>
