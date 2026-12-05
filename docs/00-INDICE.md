# Área privada · Grupo Scout — Base de conocimiento

Proyecto: plugin de WordPress **«ASDE Scouts de España - Gestor CRM para Grupos Scouts»** (`asde-area-privada`): área privada con gestión de usuarios, tesorería, tienda, eventos y más para los Grupos Scouts de ASDE (empezó en Scouts de Balears, Grupo Myotragus 684). **En la rama `Grids-Paginados` (sin subir versión):** todos los grids paginados, doc 64. **Versión actual: 0.60.0** (traducciones por translate.wordpress.org con el original en inglés y solo el idioma de WordPress, doc 62; aviso de publicación también al equipo del evento, reenvío de avisos y registro de emails con filtros, doc 63). 0.59.3 (nueva revisión de WordPress.org del 2026-10-28: sin `languages/*.php` en el paquete —los catálogos ca/eu/gl/es están en `idiomas-archivo/` del repo, fuera del zip, y el área queda en castellano hasta migrar a translate.wordpress.org, doc 38—; nonce comprobado el primero y en su propio `if` en las descargas; más entradas saneadas; salidas de shortcode y plantillas con `wp_kses`). 0.59.1 (revisión de WordPress.org del 2026-10-26: el dominio de textos es el slug `asde-scouts-de-espana-gestor-crm-para-grupos-scouts`, el tamaño de página solo se guarda con nonce, `View::post()` sanea y toda salida HTML va con `wp_kses( …, asde_html_permitido() )`, sin `phpcs:ignore EscapeOutput`; las descargas que no son HTML conservan un ignore justificado). 0.59.0 (módulo nuevo **«Caja y libro mayor»**, doc 61: caja de efectivo del grupo y de cada sección, con lo cobrado y pagado en efectivo en los demás módulos en vivo, traspasos, arqueos y libro mayor del banco y las cajas; apagado por defecto). 0.58.1 (ajustes del usuario a la 0.58: el control de pagos tampoco enseña en pantalla las familias sin asociados activos, P-215, y el Excel del banco lleva los nombres de los asociados de cada familia, P-218). 0.58.0, peticiones del 2026-10-24: Excel del control de pagos sin las familias sin asociados activos, sin el enlace «Todos los informes» en Tesorería, el scouter ve el DNI de su sección en los informes, informe del banco en Excel y movimientos del banco asociados entre sí, doc 16 «v0.58»; el **libro mayor y la caja** están solo en plan, doc 61, pendiente de las respuestas P-206…P-214). Antes, 0.57.1: altas y bajas que no se veían al momento (doc 26) y el reparto de los presupuestos con la inscripción y el seguro (doc 57 §3). El historial de versiones está en el `readme.txt` del plugin y en el git.

- Los datos personales se leen del **CRM federal de ASDE** (SinergiaCRM) y **no se guardan en WordPress**.
- La web guarda solo números de socio, familias, configuración, pagos y lo que cada módulo necesita, y lo sensible va **cifrado** y con caducidad: el email de cada cuenta, lo escrito en solicitudes de acceso y listas de espera, las autorizaciones SEPA, los datos de quien compra sin sesión, los IBAN de los reintegros y las credenciales del CRM (doc 08).
- Reglas de trabajo, convenciones y cómo se prueba: `CLAUDE.md` en la raíz del repo. Para orientarse antes de tocar nada: **doc 40** (mapa e inventario generado).

## Documentos

| Doc | Contenido |
|---|---|
| [01-contexto-y-alcance.md](01-contexto-y-alcance.md) | Organización, módulos, restricciones |
| [02-roles-y-permisos.md](02-roles-y-permisos.md) | Roles, matriz de permisos y capabilities (con una actualización por módulo) |
| [03-arquitectura.md](03-arquitectura.md) | Estructura del plugin y decisiones |
| [04-integracion-sinergiacrm.md](04-integracion-sinergiacrm.md) | API y **modelo real del CRM de ASDE (§7)**: campos, membresías, tutores, salud, particularidades |
| [05-secciones-educativas.md](05-secciones-educativas.md) | Secciones de ASDE y estructura del grupo y la federación |
| [06-tema-y-estilos.md](06-tema-y-estilos.md) | Enfold, paleta, tipografía e integración visual |
| [07-flujo-de-cambios.md](07-flujo-de-cambios.md) | Cola de cambios propuestos con aprobación |
| [08-proteccion-de-datos-y-seguridad.md](08-proteccion-de-datos-y-seguridad.md) | RGPD, salud de menores, qué se guarda y cuánto tiempo |
| [09-preguntas-abiertas.md](09-preguntas-abiertas.md) | **Lo que falta decidir** y los supuestos por confirmar |
| [10-entorno-local.md](10-entorno-local.md) | LocalWP, WP-CLI, Mailpit, usuario de prueba y cómo se lanzan las pruebas |
| [11-alta-de-usuarios.md](11-alta-de-usuarios.md) | Alta de usuarios, invitaciones y listado (Usuarios, Dar acceso, Registro de emails) |
| [12-identidad-y-numeros-de-socio.md](12-identidad-y-numeros-de-socio.md) | Identidad, nº de socio local y de Scouts de España, qué guarda WordPress |
| [13-informes.md](13-informes.md) | Generador de informes: columnas, ámbito, salud, Excel e impresión |
| [14-tesoreria.md](14-tesoreria.md) | Tesorería: familias, cuotas, plazos, control de pagos, coste federativo |
| [15-acceso-y-grupos.md](15-acceso-y-grupos.md) | Acceso socios, grupos, recuperar contraseña y visibilidad |
| [16-banco-importacion.md](16-banco-importacion.md) | Banco: importar Norma 43 o CSV y conciliar |
| [17-fichas-y-edicion-en-el-crm.md](17-fichas-y-edicion-en-el-crm.md) | Ficha editable y escritura en el CRM |
| [18-comprobar-el-hosting.md](18-comprobar-el-hosting.md) | Comprobar el hosting y las tareas en segundo plano |
| [19-instalar-en-un-wordpress-nuevo.md](19-instalar-en-un-wordpress-nuevo.md) | «Instalación y entorno» |
| [20-organizacion-federada.md](20-organizacion-federada.md) | Organización federada, código del nº de socio, coste federativo |
| [21-manual-de-uso.md](21-manual-de-uso.md) | Los manuales en HTML por perfil: fuentes, capturas y generador |
| [22-solicitudes-de-acceso.md](22-solicitudes-de-acceso.md) | Solicitudes de acceso |
| [23-navegacion-y-ventanas.md](23-navegacion-y-ventanas.md) | Navegación y ventanas emergentes |
| [25-domiciliacion-sepa.md](25-domiciliacion-sepa.md) | Domiciliación SEPA (`pain.008`) |
| [26-rendimiento.md](26-rendimiento.md) | Rendimiento: el CRM como cuello de botella y la instantánea de fichas |
| [27-usuario-numero-asde.md](27-usuario-numero-asde.md) | Usuario de acceso configurable (nº de Scouts de España o territorial) |
| [28-menus-tema-colores-idiomas.md](28-menus-tema-colores-idiomas.md) | Menús por rol, independencia del tema, colores e idiomas |
| [30-plan-carpeta-drive.md](30-plan-carpeta-drive.md) | **Plan aparcado (sin código):** ventana a una carpeta de Google Drive |
| [31-enlace-alta-scouters.md](31-enlace-alta-scouters.md) | Enlace de alta para scouters |
| [32-inventario.md](32-inventario.md) | Inventario de material, listas de compra e importación |
| [34-plan-accion-altas-membresias.md](34-plan-accion-altas-membresias.md) | Altas, bajas y membresías en el CRM |
| [35-ayuda-en-cada-pagina.md](35-ayuda-en-cada-pagina.md) | Ayuda de cada página según el rol |
| [39-lista-de-espera.md](39-lista-de-espera.md) | Lista de espera |
| [40-mapa-de-la-aplicacion.md](40-mapa-de-la-aplicacion.md) | **Mapa de la aplicación:** mapa mental, flujo de una petición, dónde vive cada dato, qué tocar para cada cambio e inventario generado |
| [43-modulo-eventos.md](43-modulo-eventos.md) | Módulo de eventos: equipo, presupuesto, inscripciones, cuentas, devoluciones, SEPA |
| [46-lista-espera-campos.md](46-lista-espera-campos.md) | Campos propios del formulario de la lista de espera |
| [47-avisos-configurables.md](47-avisos-configurables.md) | Avisos y normativa de los eventos configurables por entidad |
| [48-modulo-tienda.md](48-modulo-tienda.md) | **Tienda** (estado actual): productos, compra con y sin sesión, pagos, datáfono, pedido al proveedor, enlace en el menú |
| [49-campamentos-y-menus.md](49-campamentos-y-menus.md) | Calendario de tareas, recetario y menús de los campamentos |
| [50-plan-modo-oficina-y-alta-de-grupos.md](50-plan-modo-oficina-y-alta-de-grupos.md) | **Modo Oficina** (estado actual): credencial, rol de solo lectura, invitación y alta de grupos |
| [53-modulo-reintegros.md](53-modulo-reintegros.md) | Reintegros de gastos de los scouters |
| [54-pantallas-en-una-linea.md](54-pantallas-en-una-linea.md) | Regla de pantallas: filtros y acciones en una línea |
| [55-tienda-sobre-el-inventario.md](55-tienda-sobre-el-inventario.md) | La tienda toma sus existencias del inventario general |
| [56-gestion-de-accesos.md](56-gestion-de-accesos.md) | Gestión de accesos: permisos por rol, permisos sueltos por persona (con caducidad) e historial |
| [57-presupuestos.md](57-presupuestos.md) | **Presupuestos del grupo y de las secciones** (plan 2026-10-21; **fases 1 (v0.54.0), 2 y 3 (v0.55.0) hechas**: pestaña «Presupuestos» de Tesorería con el reparto cuota − coste federativo entre el grupo y cada sección, % por defecto y por sección, proyecto de cada sección; partidas por sección y grupo, estados borrador-enviado-aprobado, copiar de la ronda anterior y gasto real anotado a mano; falta enlazar con Banco y Eventos, PR-12) |
| [58-datos-del-grupo.md](58-datos-del-grupo.md) | **Datos del grupo y nº de socio/a con provincia (v0.56, 2026-10-23)**: pantalla «Datos del grupo» (nombre, denominación fiscal, CIF, dirección, código postal, población, provincia, email) visible para todos y editable por Coordinación (permiso `asde_grupo_datos`); nº de socio/a = provincia (2 cifras, con su 0 inicial) + grupo + incremental, sin código de organización; una sola fuente para la SEPA y el membrete |
| [59-revision-de-codigo.md](59-revision-de-codigo.md) | **Revisión de código de todo el plugin (v0.57, 2026-10-24)**: lista de correcciones por módulo (`RC-<módulo>-<n>`) con su commit y su prueba: carreras que podían duplicar dinero o números (banco, SEPA, plazas de eventos, familias) con actualizaciones atómicas y `GET_LOCK`, listas del CRM sin cortar, decisiones RC-DEC-1/2/3 (solicitudes rechazadas a los 90 días, justificantes borrados al rechazar) y peticiones RC-NUE-1 («Se incorpora como asociado/a» en la lista de espera) y RC-NUE-2 (solo se entra con membresía activa) |
| [61-libro-mayor-y-caja.md](61-libro-mayor-y-caja.md) | **Libro mayor y caja en efectivo (plan 2026-10-24, hecho en la v0.59.0)**: por dónde pasa hoy el efectivo en la web (cuotas, eventos, tienda, anticipos, reintegros), caja calculada en vivo con una tabla solo para saldo inicial, apuntes propios, traspasos y arqueos, libro mayor por cuentas (banco y caja) con resumen por tipo, permisos y preguntas P-206…P-214 |
| [62-traducciones-wordpress-org.md](62-traducciones-wordpress-org.md) | **Traducciones con translate.wordpress.org (v0.60)**: textos en inglés con gettext estándar, solo el idioma de WordPress (sin selector ni etiquetas propias), constantes de etiquetas convertidas en métodos, datos guardados en castellano con `asde_guardado()`, `.pot`/`.po`/`.mo` en `traducciones/` y hallazgos de la puesta en marcha |
| [63-historial-emails-y-reenvio-avisos.md](63-historial-emails-y-reenvio-avisos.md) | **Historial de emails y reenvío de avisos (v0.60)**: por qué el aviso de publicación no llegaba al equipo del evento, botón «Reenviar avisos / invitaciones» (familias, equipo o una persona) y registro de emails con filtros |
| [64-grids-paginados.md](64-grids-paginados.md) | **Grids siempre paginados (v0.61)**: regla (10 filas, 5 en móvil), paginador del servidor (`Tabla`) y del navegador (`grids.js`, `data-asde-paginar`), excepciones con motivo, inventario de todas las tablas y la prueba `grids-paginados.php` |
| [65-mi-seccion-seguimiento-educativo.md](65-mi-seccion-seguimiento-educativo.md) | **«Mi sección» · seguimiento de la progresión personal (v0.63.0, implementado)**: qué se pidió, mock-up (`docs/mockups/`), cálculo del año por edad, decisiones pendientes y esbozo técnico. Falta leer el PDF del programa educativo |
| [66-asistente-eventos.md](66-asistente-eventos.md) | **Asistente para crear eventos (v0.64.0, implementado)**: seis pasos (qué, cuándo y dónde, cuántos, dinero y normativa, inscripción, revisar), avisos de trámites según las respuestas, equipo opcional y copiar un evento anterior; mock-up en `docs/mockups/wizard-eventos.html` |
| [60-pruebas.md](60-pruebas.md) | **Revisión de las pruebas automáticas (2026-10-24)**: línea base, pruebas que leían el CRM real o morían sin decirlo, huella del sitio antes y después de cada prueba, 4 pruebas nuevas, hallazgos de código sin corregir y huecos que quedan; 3.634 OK, 0 fallos (skill de usuario `pruebas-area-privada`) |
| [pwa/README.md](pwa/README.md) | La app móvil (PWA) es un plugin aparte, `asde-area-privada-app`, en su propio repo |

## Qué hay (v0.51)

- **v0.65.1 (2026-12-05, petición del usuario):** **Inventario**: (1) el título de cada columna ordena (descripción, tipo, cantidad, precio, año, nº de serie): en el navegador con `inventario.js` (las casillas marcadas para la lista de compra no se pierden) y con enlaces `?orden=&dir=` sin JavaScript (`Tabla::ordenar()`); (2) **filtro de cantidad** en un desplegable (más de 1/3/5, 1/3/5 o menos, ninguna) — `Servicio::filtro_cantidad/cumple_cantidad/filtrar`; supuesto: «N o menos» incluye N y «más de N» no; (3) botón **Exportar a Excel** (`?formato=xlsx` firmado, `InventarioView::exportar()/excel()`, respeta filtros y orden, fila de totales; cap `asde_inventario` + nonce); la importación CSV no cambia. `grids.js`: el evento `asde:grid` repinta siempre en la página 1. Pruebas: parte C2 de `inventario.php` (no se ha podido lanzar en la nube; pasar `probar-todo.sh inventario tienda-proveedor idiomas-catalogos estilo-wordpress` en el Local).
- **v0.65.0 (2026-12-05, petición del usuario):** (1) **Tienda → Configuración → «Pedidos al proveedor»**: casilla «Pedir al proveedor sin esperar al pago (los clientes pagan al recibir)», **apagada por defecto**; encendida, los pedidos sin pagar también entran en «Pedido de camisas» (`Proveedor::por_pedir()`) y en la casilla de incluir en el pedido, y Tesorería los marca pagados al entregar. (2) **Listado de pedidos de la tienda**: el título de cada columna ordena (clase `Tabla::ordenar()`, enlaces `?orden=…&dir=…`, sin recargar con `parcial.js`); los filtros de siempre no cambian y la paginación sigue en el navegador. Pruebas: partes G y H nuevas en `tienda-proveedor.php` (no se han podido lanzar en la nube; pasar `probar-todo.sh tienda-proveedor idiomas-catalogos estilo-wordpress` en el Local).

**Base:** acceso con nº de socio o email, por grupo; roles Scouter, Secretaría, Coordinación, Tesorería, Intendente, tutor/a y participante; fichas editables en el CRM con cola de cambios; personas y números de socio; usuarios, invitaciones y solicitudes de acceso; informes en Excel e impresión; ayuda por página y cinco manuales; idiomas ca/eu/gl; colores y tema configurables; módulos que cada grupo enciende o apaga.

**Tesorería:** familias y cuotas por ronda, control de pagos, banco (Norma 43/CSV, conciliación y revisados con tipo, evento y familia), domiciliación SEPA y coste federativo.

**Tienda y material:** inventario general con listas de compra e importación; tienda con catálogo, tienda pública, datáfono, pedido al proveedor y existencias del inventario; reintegros de gastos.

**Eventos:** eventos con equipo y presupuesto, inscripciones, cuentas y devoluciones, material, aviso opcional al publicar, calendario de tareas, recetario y menús con alérgenos; lista de espera.

**Altas en el CRM** (apagadas por defecto): crear personas y membresías, bajas y cambios de sección.

**Modo Oficina:** instalación de la federación que consulta los grupos en solo lectura y los da de alta por invitación.

## Pendiente

- Capturas de los manuales para lo último (catálogo con talla, pedido de camisas, datáfono, Reintegros, modo Oficina): hechas hasta la v0.53 (Gestión de accesos; manuales 5.2).
- Enlace para que un grupo ya existente cambie su credencial (P-191) y probar el modo Oficina con el CRM real.
- Limpieza del tipo «Camisa uniforme» y sus funciones en el inventario (ya sin uso).
- Producción: diagnóstico de tareas en segundo plano, email de contacto de cada grupo y datos reales del acreedor SEPA (doc 09).
