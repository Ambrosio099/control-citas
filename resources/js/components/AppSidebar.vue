<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    LayoutGrid,
    CalendarDays,
    CalendarPlus,
    Stethoscope,
    ShieldCheck,
    Users,
    ClipboardList,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

// Obtener la información del usuario autenticado.
const page = usePage();

// Identificar el rol del usuario.
const rol = computed(() => page.props.auth.user?.role);

// Generar el menú según el rol.
const mainNavItems = computed<NavItem[]>(() => {
    // Menú del paciente.
    if (rol.value === 'patient') {
        return [
            {
                title: 'Inicio',
                href: dashboard(),
                icon: LayoutGrid,
            },
            {
                title: 'Mis citas',
                href: '/citas',
                icon: CalendarDays,
            },
            {
                title: 'Agendar cita',
                href: '/citas/create',
                icon: CalendarPlus,
            },
        ];
    }

    // Menú del médico.
    if (rol.value === 'doctor') {
        return [
            {
                title: 'Panel médico',
                href: '/medico',
                icon: Stethoscope,
            },
        ];
    }

    // Menú del administrador.
    if (rol.value === 'admin') {
        return [
            {
                title: 'Panel administrativo',
                href: '/admin',
                icon: ShieldCheck,
            },
            {
                title: 'Pacientes',
                href: '/admin#pacientes',
                icon: Users,
            },
            {
                title: 'Médicos',
                href: '/admin#medicos',
                icon: Stethoscope,
            },
            {
                title: 'Servicios',
                href: '/admin#servicios',
                icon: ClipboardList,
            },
        ];
    }

    // No mostrar opciones si el rol no es reconocido.
    return [];
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>

    <slot />
</template>
