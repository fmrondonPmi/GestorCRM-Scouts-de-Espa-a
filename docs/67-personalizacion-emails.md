# 67 · Personalización de emails del grupo (v0.64.24)

Pestaña **«Personalización de emails»** en *Datos del grupo* (solo con el permiso `asde_grupo_datos`, es decir, Coordinación).

## Qué hace
- Lista los mensajes personalizables con su asunto con el botón **«Personalizar»** y, a su derecha, **«Visualizar»**: abre en una ventana la vista previa del email (marco aislado, datos de ejemplo; el personalizado o, si no hay, el original).
- «Personalizar» abre una ventana (`<dialog>`): cabecera con **dónde se envía**, **asunto** y el **texto** en un editor visual propio (`assets/js/editor-email.js`: negrita, cursiva, subrayado, listas, enlace, deshacer/rehacer y un desplegable «Insertar datos…»). **No hay vista de código**: el HTML va a un `<textarea hidden>` al enviar.
- «Volver al texto original» borra la personalización.

## Dónde vive
- `src/Emails/Personalizacion.php`: catálogo (clave, etiqueta, dónde se envía, asunto y texto por defecto, variables), guardado por grupo en la opción `asde_ap_emails_<grupo>` (`clave => asunto + cuerpo`), limpieza del HTML y composición.
- `templates/email/personalizado.php`: la cabecera de colores del grupo + el texto personalizado.
- `templates/grupo/pestanas.php` y `templates/grupo/emails.php`; `DatosGrupoView` (`?pestana=emails`, acciones `guardar_email_personalizado` y `restaurar_email_personalizado`, nonce `asde_grupo_emails`).
- Cableado en el envío: `Usuarios\Invitacion::componer_y_enviar()` (invitación, bienvenida y recuperar contraseña) y `Usuarios\EmailRechazo` (solicitud rechazada).

## Decisiones y supuestos
- Mensajes de la v1: `invitacion`, `bienvenida`, `recuperar`, `rechazo`. Los demás emails (tienda, eventos, reintegros, baja, lista de espera…) llevan tablas y partes condicionales y quedan para otra tanda: un mensaje nuevo es una entrada del catálogo más su llamada a `Personalizacion::componer()` al enviar.
- Variables entre llaves (`{saludo}`, `{nombre}`, `{grupo}`, `{usuario}`, `{roles}`, `{dias}`, `{enlace}`, `{url}`, `{contacto}`); los valores se escapan, `{enlace}` es un botón.
- `invitacion`, `bienvenida` y `recuperar` **no se guardan sin `{enlace}` o `{url}`** (la persona no podría entrar).
- HTML permitido al guardar y al enviar: `p br strong b em i u ul ol li h2 a[href]` (enlaces http, https, mailto o las variables). Todo lo demás (scripts, estilos, eventos) se elimina.
- El texto personalizado es **uno solo** para todos los idiomas.
- `wp_kses` de la página quita `contenteditable` y `aria-*` del HTML: el JavaScript los pone al abrir el editor.
- El registro de emails reconstruye la vista previa del rechazo con `EmailRechazo::html()`, que ya usa el texto personalizado.

## Pruebas
`tests/emails-personalizados.php` (45 comprobaciones): catálogo, validaciones, limpieza, variables escapadas, rechazo, restaurar, pestaña y permisos.
