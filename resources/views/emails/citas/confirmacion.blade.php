<x-mail::message>
# ¡Tu cita está agendada!

Hola, **{{ $cita->user->name }}**.

Tu cita médica ha sido registrada correctamente en nuestro sistema.

A continuación, te compartimos los detalles de tu consulta.

<x-mail::table>
| Concepto | Detalles |
| :--- | :--- |
| Folio | #{{ $cita->id }} |
| Servicio | {{ $cita->servicio->nombre }} |
| Fecha | {{ $cita->fecha_hora->format('d/m/Y') }} |
| Hora | {{ $cita->fecha_hora->format('h:i A') }} |
| Duración | {{ $cita->servicio->duracion_minutos }} minutos |
| Precio | ${{ number_format($cita->servicio->precio, 2) }} MXN |
</x-mail::table>

<x-mail::panel>
Te recomendamos llegar 10 minutos antes de tu consulta.

Si necesitas cancelar o reprogramar tu cita, puedes hacerlo desde nuestra plataforma.
</x-mail::panel>

<x-mail::button :url="route('citas.index')" color="primary">
Consultar mis citas
</x-mail::button>

Gracias por confiar en nosotros.

Atentamente,<br>
**Equipo de Control Citas**

---

Este correo ha sido generado automáticamente.
Por favor, no respondas a este mensaje.
</x-mail::message>