# Control Citas

Sistema web para la gestión de citas médicas, desarrollado como proyecto final de la materia Programación para Internet.

## Información académica

- Alumno: Josue Uriel Quiñones Camacho
- Universidad: Universidad de Guadalajara
- Centro universitario: CUCEI
- Materia: Programación para Internet
- Proyecto: Control Citas
- Año: 2026

## Descripción

Control Citas permite administrar citas médicas mediante una plataforma web con tres tipos de usuarios: pacientes, médicos y administradores.

El sistema busca facilitar la gestión de consultas médicas, evitar conflictos de horarios y proteger la información y los documentos privados de los pacientes.

## Tecnologías utilizadas

- Laravel 13
- PHP 8.5
- Vue.js
- TypeScript
- Inertia.js
- Tailwind CSS
- SQLite
- Laravel Fortify
- Pest
- Laravel Pint
- PHPStan
- Composer
- Node.js
- Git y GitHub
- GitHub Actions

## Funcionalidades

### Pacientes

- Registro e inicio de sesión.
- Verificación opcional de correo electrónico.
- Acceso al sistema sin necesidad de verificar previamente el correo.
- Recuperación de contraseña.
- Consulta de servicios médicos.
- Selección de horarios disponibles.
- Registro, consulta, edición y cancelación de citas.
- Recepción de confirmaciones por correo electrónico.
- Subida, descarga y eliminación de documentos privados.
- Administración de su cuenta.

### Médicos

- Panel exclusivo para médicos.
- Consulta de citas correspondientes a su servicio.
- Consulta de especialidades asignadas.
- Confirmación de citas.
- Actualización del estado de atención.

### Administradores

- Panel administrativo con estadísticas.
- Consulta de pacientes registrados.
- Registro de médicos.
- Creación y edición de servicios.
- Asignación de médicos a servicios.
- Administración de especialidades.
- Control de relaciones entre médicos y servicios.

## Base de datos

El sistema utiliza SQLite y migraciones de Laravel.

### Entidades principales

- users
- citas
- servicios
- reportes
- especialidades
- especialidad_user
- archivos_pendientes_eliminacion

### Relaciones

- Un paciente puede tener muchas citas.
- Un servicio puede tener muchas citas.
- Una cita puede tener varios documentos.
- Un médico puede estar asociado a un servicio.
- Un médico puede tener varias especialidades.
- Una especialidad puede pertenecer a varios médicos.

La relación entre médicos y especialidades utiliza una tabla pivote que permite identificar la especialidad principal.

## Seguridad

El proyecto incorpora diferentes mecanismos de protección:

- Autenticación mediante Laravel Fortify.
- Verificación opcional de correo electrónico mediante enlaces firmados.
- Contraseñas protegidas mediante hashing.
- Protección CSRF.
- Middleware para controlar roles.
- Policies para autorizar operaciones.
- Validación de datos en el servidor.
- Verificación de propiedad de los recursos.
- Almacenamiento privado de documentos.
- Nombres de archivos aleatorios alfanuméricos.
- Validación de formatos y tamaños de archivos.
- Descargas mediante rutas protegidas.
- Transacciones para mantener la integridad de los datos.
- Prevención de citas duplicadas y horarios superpuestos.

Los documentos médicos no se almacenan en directorios públicos.

La autenticación es obligatoria para acceder a las funcionalidades privadas del sistema.

## Verificación de correo electrónico

El sistema permite verificar voluntariamente la dirección de correo electrónico mediante Laravel Fortify.

Al registrar una cuenta, se envía una notificación con un enlace de verificación.

Los usuarios pueden utilizar el sistema sin completar este proceso.

La verificación opcional facilita las demostraciones académicas y las pruebas del sistema.

Las restricciones de acceso por roles, propiedad de los recursos y autorización de documentos permanecen activas independientemente del estado de verificación del correo.

Una dirección no verificada no garantiza que el correo electrónico pertenezca al usuario registrado.

## Integridad de archivos

El sistema incorpora mecanismos para coordinar la eliminación de documentos físicos con sus registros en la base de datos.

También dispone de comandos para auditar los archivos privados y recuperar eliminaciones pendientes.

Auditar archivos:

    php artisan reportes:auditar

Procesar eliminaciones pendientes:

    php artisan reportes:procesar-pendientes

## Eliminación lógica

Las citas canceladas utilizan Soft Deletes.

Esto permite conservar su historial en la base de datos y liberar los horarios correspondientes sin eliminar inmediatamente el registro de la cita.

## Optimización de consultas

Se utiliza Eloquent ORM para gestionar las operaciones de base de datos.

Entre las técnicas utilizadas se encuentran:

- Eager Loading.
- Relaciones entre modelos.
- Conteo de relaciones mediante withCount.
- Selección de columnas necesarias.
- Limitación de resultados.
- Consultas por intervalos de fechas.

Se utiliza SQL directo de forma justificada en la migración que implementa un índice único parcial de SQLite para los horarios de citas activas.

## Instalación local

### Requisitos

- PHP 8.5
- Composer
- Node.js y npm
- Git
- Extensión PDO SQLite para PHP

### 1. Clonar el repositorio

    git clone https://github.com/Ambrosio099/control-citas.git

    cd control-citas

### 2. Instalar dependencias

    composer install

    npm install

En Windows PowerShell se puede utilizar npm.cmd si la ejecución de scripts está restringida.

### 3. Configurar variables de entorno

En PowerShell:

    Copy-Item .env.example .env

    php artisan key:generate

Configurar SQLite en el archivo .env:

    DB_CONNECTION=sqlite

Crear el archivo database/database.sqlite si todavía no existe.

### 4. Ejecutar migraciones y seeders

    php artisan migrate --seed

Los seeders permiten inicializar los catálogos y generar usuarios de demostración en entornos locales y de pruebas.

Las contraseñas de demostración deben establecerse de forma segura antes de utilizar dichas cuentas.

### 5. Iniciar el proyecto

En una terminal:

    php artisan serve

En otra terminal:

    npm run dev

Abrir en el navegador:

    http://localhost:8000

Los pacientes pueden registrar una cuenta y acceder al sistema sin necesidad de verificar previamente su correo electrónico.

## Configuración del correo electrónico

El sistema utiliza SMTP para enviar confirmaciones de citas y correos de verificación.

Las credenciales deben configurarse en el archivo .env.

Para realizar demostraciones locales sin enviar correos reales, se puede utilizar el controlador de correo log:

    MAIL_MAILER=log

Esta configuración registra los mensajes de correo en los logs de Laravel en lugar de enviarlos a sus destinatarios.

No se deben publicar contraseñas, claves de aplicación, registros privados ni credenciales SMTP en el repositorio.

## Compilación de producción

    npm run build

## Pruebas automatizadas

El proyecto utiliza Pest para comprobar el funcionamiento del sistema.

Las pruebas incluyen:

- Autenticación.
- Autorización por roles.
- Registro y gestión de citas.
- Disponibilidad de horarios.
- Validaciones.
- Protección de documentos privados.
- Administración de servicios.
- Relaciones entre modelos.
- Verificación opcional de correo electrónico.
- Validación de enlaces de verificación.
- Acceso al sistema mediante cuentas no verificadas.
- Protección de recursos ajenos independientemente del estado de verificación.
- Eliminación lógica.
- Integridad de archivos.
- Optimización de consultas.

Ejecutar las pruebas:

    php artisan test

Ejecutar las comprobaciones generales:

    composer ci:check

## Integración continua

GitHub Actions permite ejecutar comprobaciones automatizadas sobre el código del proyecto.

[Consultar GitHub Actions](https://github.com/Ambrosio099/control-citas/actions)

## Diseño de interfaz

La interfaz utiliza Vue.js, Inertia.js y Tailwind CSS.

Incluye:

- Diseño adaptable a dispositivos móviles.
- Modo claro y oscuro.
- Formularios con mensajes de validación.
- Paneles independientes según el rol.
- Indicadores visuales de disponibilidad.
- Confirmaciones para operaciones de eliminación.

## Privacidad y consideraciones de uso

Control Citas es un proyecto académico.

Las demostraciones deben realizarse con información ficticia.

La verificación opcional del correo electrónico facilita las pruebas académicas, pero no garantiza la titularidad de las direcciones registradas.

Su utilización en un entorno médico real requeriría una evaluación adicional de seguridad, infraestructura, privacidad y cumplimiento normativo.

También sería necesario evaluar la obligatoriedad de verificar las direcciones de correo antes de enviar información médica o personal.

## Documentación oficial

- [Laravel](https://laravel.com/docs)
- [Vue.js](https://vuejs.org/guide/)
- [Inertia.js](https://inertiajs.com/)
- [Tailwind CSS](https://tailwindcss.com/docs)
- [Pest](https://pestphp.com/docs)
- [SQLite](https://sqlite.org/docs.html)
- [GitHub Actions](https://docs.github.com/actions)

## Autor

Josue Uriel Quiñones Camacho

Universidad de Guadalajara — CUCEI
