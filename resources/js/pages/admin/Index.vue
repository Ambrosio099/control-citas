<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import PacientesRegistrados from '@/components/PacientesRegistrados.vue';
import EspecialidadesMedico from '@/components/EspecialidadesMedico.vue';

type Servicio = {
    id: number;
    nombre: string;
    duracion: number;
    precio: number | string;
    medico: string | null;
    medico_id: number | null;
    tiene_citas: boolean;
};

defineProps<{
    pacientes: Array<{
        id: number;
        nombre: string;
        email: string;
        fecha_registro: string | null;
        total_citas: number;
    }>;
    estadisticas: {
        pacientes: number;
        medicos: number;
        servicios: number;
        citas: number;
        pendientes: number;
        confirmadas: number;
        atendidas: number;
    };

    medicos: Array<{
        id: number;
        nombre: string;
        email: string;
        servicio: string | null;
        especialidades: Array<{
            id: number;
            nombre: string;
            principal: boolean;
        }>;
    }>;

    especialidadesDisponibles: Array<{
        id: number;
        nombre: string;
    }>;

    servicios: Servicio[];

    serviciosDisponibles: Array<{
        id: number;
        nombre: string;
    }>;

    medicosDisponibles: Array<{
        id: number;
        name: string;
    }>;
}>();

const mostrarFormulario = ref(false);
const mostrarFormularioServicio = ref(false);
const servicioEditando = ref<number | null>(null);
const bloquearDuracion = ref(false);
const mensajeExito = ref('');

// Variables para asignar médicos.
const servicioAsignando = ref<Servicio | null>(null);

// Formulario de médicos.
const form = useForm({
    nombre: '',
    email: '',
    password: '',
    password_confirmation: '',
    servicio_id: null as number | null,
});

// Formulario de servicios.
const formServicio = useForm({
    nombre: '',
    duracion_minutos: 30,
    precio: 0,
});

// Formulario de asignaciones.
const formAsignacion = useForm({
    medico_id: null as number | null,
});

// Registrar médico.
function registrarMedico() {
    mensajeExito.value = '';

    form.post('/admin/medicos', {
        preserveScroll: true,

        onSuccess: () => {
            form.reset();
            form.clearErrors();
            mostrarFormulario.value = false;
            mensajeExito.value = 'Médico registrado correctamente.';
        },

        onError: () => {
            form.reset('password', 'password_confirmation');
        },
    });
}

function cancelarRegistro() {
    form.reset();
    form.clearErrors();
    mostrarFormulario.value = false;
}

// Abrir formulario para crear servicio.
function nuevoServicio() {
    formServicio.reset();
    formServicio.clearErrors();

    servicioEditando.value = null;
    bloquearDuracion.value = false;
    mostrarFormularioServicio.value = true;
    mensajeExito.value = '';
}

// Abrir formulario para editar servicio.
function editarServicio(servicio: Servicio) {
    formServicio.clearErrors();

    servicioEditando.value = servicio.id;
    formServicio.nombre = servicio.nombre;
    formServicio.duracion_minutos = servicio.duracion;
    formServicio.precio = Number(servicio.precio);

    bloquearDuracion.value = servicio.tiene_citas;
    mostrarFormularioServicio.value = true;
    mensajeExito.value = '';
}

// Cerrar formulario de servicios.
function cancelarServicio() {
    formServicio.reset();
    formServicio.clearErrors();

    servicioEditando.value = null;
    bloquearDuracion.value = false;
    mostrarFormularioServicio.value = false;
}

// Crear o actualizar servicio.
function guardarServicio() {
    mensajeExito.value = '';

    const editando = servicioEditando.value !== null;

    const opciones = {
        preserveScroll: true,

        onSuccess: () => {
            cancelarServicio();

            mensajeExito.value = editando
                ? 'Servicio actualizado correctamente.'
                : 'Servicio registrado correctamente.';
        },
    };

    if (editando) {
        formServicio.put(
            `/admin/servicios/${servicioEditando.value}`,
            opciones,
        );
    } else {
        formServicio.post('/admin/servicios', opciones);
    }
}

// Abrir formulario de asignación.
function abrirAsignacion(servicio: Servicio) {
    formAsignacion.clearErrors();

    servicioAsignando.value = servicio;
    formAsignacion.medico_id = servicio.medico_id;

    mensajeExito.value = '';
}

// Cerrar formulario de asignación.
function cancelarAsignacion() {
    formAsignacion.reset();
    formAsignacion.clearErrors();
    servicioAsignando.value = null;
}

// Guardar la asignación del médico.
function guardarAsignacion() {
    const servicio = servicioAsignando.value;

    if (!servicio) {
        return;
    }

    if (formAsignacion.medico_id === servicio.medico_id) {
        return;
    }

    if (servicio.medico_id !== null && servicio.tiene_citas) {
        return;
    }

    const mensaje =
        formAsignacion.medico_id === null
            ? '¿Estás seguro de retirar al médico de este servicio?'
            : servicio.tiene_citas
              ? 'El médico podrá consultar las citas existentes de este servicio. ¿Deseas continuar?'
              : '¿Deseas guardar esta asignación?';

    if (!window.confirm(mensaje)) {
        return;
    }

    mensajeExito.value = '';

    formAsignacion.patch(`/admin/servicios/${servicio.id}/medico`, {
        preserveScroll: true,

        onSuccess: () => {
            cancelarAsignacion();
            mensajeExito.value = 'Asignación actualizada correctamente.';
        },
    });
}

// Formato de moneda mexicana.
function formatoPrecio(precio: number | string): string {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
    }).format(Number(precio));
}
</script>

<template>
    <Head title="Panel administrativo" />

    <AppLayout>
        <div class="mx-auto w-full max-w-7xl space-y-6 p-6">
            <!-- Encabezado -->
            <div>
                <h1 class="text-3xl font-bold">Panel administrativo</h1>

                <p class="mt-2 text-gray-500">
                    Administración general de Control Citas
                </p>
            </div>

            <!-- Mensaje de éxito -->
            <p
                v-if="mensajeExito"
                role="status"
                class="rounded-lg border border-green-300 bg-green-100 p-4 text-green-800"
            >
                {{ mensajeExito }}
            </p>

            <!-- Estadísticas generales -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-xl border p-4">
                    <p>Pacientes registrados</p>

                    <p class="mt-2 text-3xl font-bold text-blue-500">
                        {{ estadisticas.pacientes }}
                    </p>
                </div>

                <div class="rounded-xl border p-4">
                    <p>Médicos registrados</p>

                    <p class="mt-2 text-3xl font-bold text-green-500">
                        {{ estadisticas.medicos }}
                    </p>
                </div>

                <div class="rounded-xl border p-4">
                    <p>Servicios registrados</p>

                    <p class="mt-2 text-3xl font-bold text-purple-500">
                        {{ estadisticas.servicios }}
                    </p>
                </div>

                <div class="rounded-xl border p-4">
                    <p>Total de citas</p>

                    <p class="mt-2 text-3xl font-bold text-cyan-500">
                        {{ estadisticas.citas }}
                    </p>
                </div>
            </div>

            <!-- Estados de las citas -->
            <section class="rounded-xl border p-4">
                <h2 class="mb-4 text-xl font-bold">Estado de las citas</h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg bg-yellow-100 p-4 text-yellow-800">
                        <p>Pendientes</p>

                        <p class="mt-2 text-2xl font-bold">
                            {{ estadisticas.pendientes }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-blue-100 p-4 text-blue-800">
                        <p>Confirmadas</p>

                        <p class="mt-2 text-2xl font-bold">
                            {{ estadisticas.confirmadas }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-green-100 p-4 text-green-800">
                        <p>Atendidas</p>

                        <p class="mt-2 text-2xl font-bold">
                            {{ estadisticas.atendidas }}
                        </p>
                    </div>
                </div>
            </section>
            <!-- Administración de pacientes -->
            <PacientesRegistrados id="pacientes" :pacientes="pacientes" />
            <EspecialidadesMedico
                :medicos="medicos"
                :especialidades-disponibles="especialidadesDisponibles"
            />
            <!-- Administración de médicos -->
            <section id="medicos" class="space-y-4 rounded-xl border p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-bold">Médicos registrados</h2>

                    <button
                        v-if="!mostrarFormulario"
                        type="button"
                        class="rounded-lg bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700"
                        @click="
                            mostrarFormulario = true;
                            mensajeExito = '';
                        "
                    >
                        + Registrar médico
                    </button>
                </div>

                <!-- Formulario de médicos -->
                <form
                    v-if="mostrarFormulario"
                    class="space-y-4 rounded-xl border p-4"
                    @submit.prevent="registrarMedico"
                >
                    <h3 class="text-lg font-semibold">
                        Registrar nuevo médico
                    </h3>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="nombre" class="mb-1 block font-medium">
                                Nombre completo
                            </label>

                            <input
                                id="nombre"
                                v-model="form.nombre"
                                type="text"
                                required
                                maxlength="255"
                                placeholder="Nombre del médico"
                                class="w-full rounded-lg border bg-transparent p-3"
                            />

                            <p
                                v-if="form.errors.nombre"
                                class="mt-1 text-sm text-red-500"
                            >
                                {{ form.errors.nombre }}
                            </p>
                        </div>

                        <div>
                            <label for="email" class="mb-1 block font-medium">
                                Correo electrónico
                            </label>

                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                maxlength="255"
                                placeholder="medico@ejemplo.com"
                                class="w-full rounded-lg border bg-transparent p-3"
                            />

                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-sm text-red-500"
                            >
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="password"
                                class="mb-1 block font-medium"
                            >
                                Contraseña
                            </label>

                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                required
                                minlength="12"
                                autocomplete="new-password"
                                placeholder="Mínimo 12 caracteres"
                                class="w-full rounded-lg border bg-transparent p-3"
                            />

                            <p
                                v-if="form.errors.password"
                                class="mt-1 text-sm text-red-500"
                            >
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="password_confirmation"
                                class="mb-1 block font-medium"
                            >
                                Confirmar contraseña
                            </label>

                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                required
                                minlength="12"
                                autocomplete="new-password"
                                placeholder="Repite la contraseña"
                                class="w-full rounded-lg border bg-transparent p-3"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="servicio_id" class="mb-1 block font-medium">
                            Servicio asignado
                        </label>

                        <select
                            id="servicio_id"
                            v-model="form.servicio_id"
                            class="w-full rounded-lg border bg-background p-3"
                        >
                            <option :value="null">Sin servicio asignado</option>

                            <option
                                v-for="servicio in serviciosDisponibles"
                                :key="servicio.id"
                                :value="servicio.id"
                            >
                                {{ servicio.nombre }}
                            </option>
                        </select>

                        <p class="mt-1 text-sm text-gray-500">
                            Solo aparecen los servicios que no tienen médico.
                        </p>

                        <p
                            v-if="form.errors.servicio_id"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.servicio_id }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-green-600 px-4 py-2 font-medium text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            {{
                                form.processing
                                    ? 'Registrando...'
                                    : 'Guardar médico'
                            }}
                        </button>

                        <button
                            type="button"
                            :disabled="form.processing"
                            class="rounded-lg border px-4 py-2 font-medium disabled:opacity-50"
                            @click="cancelarRegistro"
                        >
                            Cancelar
                        </button>
                    </div>
                </form>

                <!-- Tabla de médicos -->
                <p v-if="medicos.length === 0" class="text-gray-500">
                    No hay médicos registrados.
                </p>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b">
                            <tr>
                                <th class="p-3">Nombre</th>
                                <th class="p-3">Correo electrónico</th>
                                <th class="p-3">Servicio asignado</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="medico in medicos"
                                :key="medico.id"
                                class="border-b"
                            >
                                <td class="p-3 font-medium">
                                    {{ medico.nombre }}
                                </td>

                                <td class="p-3">
                                    {{ medico.email }}
                                </td>

                                <td class="p-3">
                                    <span
                                        v-if="medico.servicio"
                                        class="rounded-full bg-green-100 px-3 py-1 text-green-800"
                                    >
                                        {{ medico.servicio }}
                                    </span>

                                    <span
                                        v-else
                                        class="rounded-full bg-yellow-100 px-3 py-1 text-yellow-800"
                                    >
                                        Sin asignar
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Administración de servicios -->
            <section class="space-y-4 rounded-xl border p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-bold">Servicios registrados</h2>

                    <button
                        v-if="!mostrarFormularioServicio"
                        type="button"
                        class="rounded-lg bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700"
                        @click="nuevoServicio"
                    >
                        + Nuevo servicio
                    </button>
                </div>

                <!-- Formulario de servicios -->
                <form
                    v-if="mostrarFormularioServicio"
                    class="space-y-4 rounded-xl border p-4"
                    @submit.prevent="guardarServicio"
                >
                    <h3 class="text-lg font-semibold">
                        {{
                            servicioEditando !== null
                                ? 'Editar servicio'
                                : 'Registrar nuevo servicio'
                        }}
                    </h3>

                    <div>
                        <label
                            for="nombre_servicio"
                            class="mb-1 block font-medium"
                        >
                            Nombre del servicio
                        </label>

                        <input
                            id="nombre_servicio"
                            v-model="formServicio.nombre"
                            type="text"
                            required
                            maxlength="255"
                            placeholder="Ej. Consulta dermatológica"
                            class="w-full rounded-lg border bg-transparent p-3"
                        />

                        <p
                            v-if="formServicio.errors.nombre"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ formServicio.errors.nombre }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label
                                for="duracion"
                                class="mb-1 block font-medium"
                            >
                                Duración en minutos
                            </label>

                            <input
                                id="duracion"
                                v-model.number="formServicio.duracion_minutos"
                                type="number"
                                min="15"
                                max="540"
                                step="15"
                                required
                                :disabled="bloquearDuracion"
                                class="w-full rounded-lg border bg-transparent p-3 disabled:opacity-50"
                            />

                            <p
                                v-if="bloquearDuracion"
                                class="mt-1 text-sm text-yellow-600"
                            >
                                La duración está protegida porque este servicio
                                tiene citas registradas.
                            </p>

                            <p v-else class="mt-1 text-sm text-gray-500">
                                Utiliza intervalos de 15 minutos.
                            </p>

                            <p
                                v-if="formServicio.errors.duracion_minutos"
                                class="mt-1 text-sm text-red-500"
                            >
                                {{ formServicio.errors.duracion_minutos }}
                            </p>
                        </div>

                        <div>
                            <label for="precio" class="mb-1 block font-medium">
                                Precio en pesos mexicanos
                            </label>

                            <input
                                id="precio"
                                v-model.number="formServicio.precio"
                                type="number"
                                min="0"
                                max="999999.99"
                                step="0.01"
                                required
                                class="w-full rounded-lg border bg-transparent p-3"
                            />

                            <p
                                v-if="formServicio.errors.precio"
                                class="mt-1 text-sm text-red-500"
                            >
                                {{ formServicio.errors.precio }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button
                            type="submit"
                            :disabled="formServicio.processing"
                            class="rounded-lg bg-green-600 px-4 py-2 font-medium text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            {{
                                formServicio.processing
                                    ? 'Guardando...'
                                    : servicioEditando !== null
                                      ? 'Guardar cambios'
                                      : 'Guardar servicio'
                            }}
                        </button>

                        <button
                            type="button"
                            :disabled="formServicio.processing"
                            class="rounded-lg border px-4 py-2 font-medium disabled:opacity-50"
                            @click="cancelarServicio"
                        >
                            Cancelar
                        </button>
                    </div>
                </form>

                <!-- Formulario de asignación de médicos -->
                <form
                    v-if="servicioAsignando"
                    class="space-y-4 rounded-xl border border-blue-400 p-4"
                    @submit.prevent="guardarAsignacion"
                >
                    <h3 class="text-lg font-semibold">
                        Administrar asignación
                    </h3>

                    <div class="rounded-lg border p-3">
                        <p class="text-sm text-gray-500">
                            Servicio seleccionado
                        </p>

                        <p class="font-semibold">
                            {{ servicioAsignando.nombre }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="medico_asignado"
                            class="mb-1 block font-medium"
                        >
                            Médico responsable
                        </label>

                        <select
                            id="medico_asignado"
                            v-model="formAsignacion.medico_id"
                            :disabled="
                                formAsignacion.processing ||
                                (servicioAsignando.medico_id !== null &&
                                    servicioAsignando.tiene_citas)
                            "
                            class="w-full rounded-lg border bg-background p-3 disabled:opacity-50"
                        >
                            <option :value="null">Sin médico asignado</option>

                            <option
                                v-if="servicioAsignando.medico_id !== null"
                                :value="servicioAsignando.medico_id"
                            >
                                {{ servicioAsignando.medico }} (actual)
                            </option>

                            <option
                                v-for="medico in medicosDisponibles"
                                :key="medico.id"
                                :value="medico.id"
                            >
                                {{ medico.name }}
                            </option>
                        </select>

                        <p class="mt-2 text-sm text-gray-500">
                            Solo aparecen médicos disponibles y el médico
                            actualmente asignado.
                        </p>

                        <p
                            v-if="medicosDisponibles.length === 0"
                            class="mt-2 text-sm text-yellow-600"
                        >
                            No hay otros médicos disponibles. Puedes registrar
                            uno nuevo sin asignarle un servicio.
                        </p>

                        <p
                            v-if="formAsignacion.errors.medico_id"
                            class="mt-2 text-sm text-red-500"
                        >
                            {{ formAsignacion.errors.medico_id }}
                        </p>
                    </div>

                    <!-- Protección de citas existentes -->
                    <div
                        v-if="
                            servicioAsignando.tiene_citas &&
                            servicioAsignando.medico_id !== null
                        "
                        class="rounded-lg bg-yellow-100 p-3 text-sm text-yellow-800"
                    >
                        Este servicio tiene citas registradas. Por seguridad, no
                        puedes cambiar ni retirar al médico responsable.
                    </div>

                    <div
                        v-else-if="servicioAsignando.tiene_citas"
                        class="rounded-lg bg-yellow-100 p-3 text-sm text-yellow-800"
                    >
                        Este servicio tiene citas registradas. El médico
                        asignado podrá consultar su agenda existente.
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button
                            type="submit"
                            :disabled="
                                formAsignacion.processing ||
                                formAsignacion.medico_id ===
                                    servicioAsignando.medico_id ||
                                (servicioAsignando.medico_id !== null &&
                                    servicioAsignando.tiene_citas)
                            "
                            class="rounded-lg bg-green-600 px-4 py-2 font-medium text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            {{
                                formAsignacion.processing
                                    ? 'Guardando...'
                                    : 'Guardar asignación'
                            }}
                        </button>

                        <button
                            type="button"
                            :disabled="formAsignacion.processing"
                            class="rounded-lg border px-4 py-2 font-medium disabled:opacity-50"
                            @click="cancelarAsignacion"
                        >
                            Cancelar
                        </button>
                    </div>
                </form>

                <!-- Tabla de servicios -->
                <p v-if="servicios.length === 0" class="text-gray-500">
                    No hay servicios registrados.
                </p>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b">
                            <tr>
                                <th class="p-3">Servicio</th>
                                <th class="p-3">Duración</th>
                                <th class="p-3">Precio</th>
                                <th class="p-3">Médico responsable</th>
                                <th class="p-3">Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="servicio in servicios"
                                :key="servicio.id"
                                class="border-b"
                            >
                                <td class="p-3 font-medium">
                                    {{ servicio.nombre }}
                                </td>

                                <td class="p-3">{{ servicio.duracion }} min</td>

                                <td class="p-3">
                                    {{ formatoPrecio(servicio.precio) }}
                                </td>

                                <td class="p-3">
                                    <span
                                        v-if="servicio.medico"
                                        class="text-green-500"
                                    >
                                        {{ servicio.medico }}
                                    </span>

                                    <span v-else class="text-yellow-500">
                                        Sin médico asignado
                                    </span>
                                </td>

                                <td class="p-3">
                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            :disabled="formServicio.processing"
                                            class="rounded-lg bg-yellow-600 px-3 py-2 font-medium text-white hover:bg-yellow-700 disabled:opacity-50"
                                            @click="editarServicio(servicio)"
                                        >
                                            Editar
                                        </button>

                                        <button
                                            type="button"
                                            :disabled="
                                                formAsignacion.processing
                                            "
                                            class="rounded-lg bg-blue-600 px-3 py-2 font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                                            @click="abrirAsignacion(servicio)"
                                        >
                                            {{
                                                servicio.medico_id !== null
                                                    ? 'Administrar médico'
                                                    : 'Asignar médico'
                                            }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
