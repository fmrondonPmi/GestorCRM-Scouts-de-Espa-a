# 67 · Perfil de administrador total del área privada (sin ser administrador de WordPress)

Cómo crear una cuenta que tenga **todos los permisos del área privada** (fichas, usuarios, informes, tesorería, tienda, inventario, eventos, lista de espera, reintegros, caja, accesos, datos del grupo…) **sin** ser administrador de WordPress: sin `wp-admin`, sin plugins, sin temas, sin ajustes del sitio.

> No hace falta código nuevo ni un rol nuevo: el área privada suma los permisos de **todos los roles** que tenga una persona (doc 02, «Una persona con varios roles»). El perfil «administrador total» es, por tanto, **una cuenta con todos los roles de gestión a la vez**.

## 1. Qué roles dan «todo»

Una cuenta con estos cinco roles reúne todas las capabilities `asde_*` repartibles (los permisos de fábrica de `Install\Roles::definitions()`):

| Rol | Aporta lo que no tienen los demás |
|---|---|
| **Secretaría** (`asde_secretaria`) | `asde_edit_all` (editar toda la ficha), `asde_lista_espera_alta` (dar de alta desde la lista de espera) |
| **Coordinación** (`asde_coordinacion`) | `asde_crm_sync`, `asde_annotate_health`, `asde_grupo_datos`, `asde_tienda_pedido`, `asde_eventos_grupo`, `asde_eventos_config`, `asde_seguimiento` |
| **Tesorería** (`asde_tesoreria`) | `asde_tienda_pago`, `asde_inventario_aprobar`, `asde_eventos_economia`, `asde_reintegros_aprobar` |
| **Intendente** (`asde_intendente`) | `asde_eventos_material` |
| **Scouter** (`asde_scouter`) | `asde_seguimiento_editar`, `asde_reintegros` (pedir reintegros) y el ámbito por secciones |

Con Secretaría + Coordinación se tiene además **visión global** de todo el grupo (`Ambito::vision_global()`), y `asde_accesos` (Gestión de accesos) lo traen Secretaría, Coordinación y Tesorería.

**No se añade** (a propósito):

- `asde_oficina` (`asde_multigrupo` + `asde_solo_lectura`): este último **bloquea toda escritura**, justo lo contrario de un administrador total. Además solo sirve en una web de oficina y no ve otros grupos desde un grupo.
- `asde_tutor` y `asde_participante`: son roles de familia (representados, firma SEPA); no aportan gestión. Si la persona también es socio/a y quiere «Mis pagos» y «Mis eventos», ya los trae cualquiera de los cinco roles de arriba.

## 2. Requisitos previos

1. **La persona tiene que existir en el CRM** del grupo (SinergiaCRM) como **adulto con membresía activa** (Scouter o Voluntario de apoyo). Los roles de socio exigen membresía activa en cada petición (`Auth\Ambito::roles_vigentes()`); si la membresía no está activa por fechas, la cuenta entra pero sin ningún rol vigente: *«Tu membresía no está activa en el CRM del grupo»*.
2. Que el **email** de la ficha en el CRM sea el de la persona (el alta crea la cuenta con él y envía la invitación para elegir contraseña).
3. Que el grupo tenga **escrituras y conexión al CRM** configuradas (wp-admin → Grupos Scouts), como para cualquier otra alta.

## 3. Crear el perfil (por la propia aplicación, sin tocar wp-admin)

Lo hace una persona que ya tenga **Dar acceso / Usuarios** (Secretaría o Coordinación del grupo, o un administrador de WordPress la primera vez):

1. Entrar en **Área privada → Alta de usuarios** y buscar a la persona (por nombre, DNI o nº de socio/a).
2. En **«Dar acceso a la persona»** (los roles son combinables, doc 11) marcar a la vez:
   - ☑ Scouter / Voluntario
   - ☑ Secretaría
   - ☑ Coordinación
   - ☑ Tesorería
   - ☑ Intendente (responsable de material)
3. **Secciones:** marcar todas las que quiera ver como scouter, o ninguna si no va a trabajar como scouter de sección.
   - Atención: la casilla *«Voluntario sin sección»* **desmarca** el rol de Scouter y las secciones. Para el perfil total **no** se usa: sin Scouter no tendrá `asde_seguimiento_editar` ni `asde_reintegros` por rol (se pueden dar sueltos, ver §5, pero es más sencillo marcar Scouter).
4. Confirmar. La persona recibe la **invitación por email** para elegir su contraseña (si ya tenía cuenta, los roles se **añaden** a ella y no se envía invitación).
5. **Activar la verificación en dos pasos** (Wordfence → Login Security) para esa cuenta: es la cuenta con más poder del grupo y ve salud y datos de menores. Recomendado, no obligatorio salvo para el rol Oficina.

### Alternativa por línea de comandos (WP-CLI, para quien administre el servidor)

Solo si la cuenta ya existe y está enlazada a su ficha del CRM (tiene `asde_socio`). Sustituir `USUARIO`:

```bash
for rol in asde_scouter asde_secretaria asde_coordinacion asde_tesoreria asde_intendente; do
  wp user add-role USUARIO "$rol"
done
wp user get USUARIO --field=roles   # debe listar los cinco, y ninguno de WordPress distinto de «subscriber»/vacío
```

No se usa `administrator`, `editor`, etc.: así la cuenta no ve `wp-admin` ni la barra de administración y al iniciar sesión va al área privada (doc 11, «Seguridad»).

## 4. Módulos que hay que encender (los apaga la configuración, no los roles)

Aunque la cuenta tenga todos los permisos, un módulo **apagado en el grupo** no existe para nadie de ese grupo (`Domain\Modulos`, doc 02 «módulos por grupo»). Nacen **apagados por defecto**: Lista de espera, Eventos, Reintegros, Caja y libro mayor y Mi sección. Un administrador de WordPress los enciende en **wp-admin → Grupos Scouts → Módulos** (una vez por grupo). Si falta una pantalla, es esto y no el perfil.

## 5. Comprobación de que tiene «todo»

Con la sesión de esa cuenta iniciada:

- Menú: Inicio, Personas, Usuarios, Solicitudes, Cambios, Informes, Tesorería, Tienda, Inventario, Eventos, Lista de espera, Reintegros, Caja, Menús, **Accesos**, **Datos del grupo**, Mi sección.
- **Gestión de accesos → Permisos por rol → Accesos por persona**: abrir su ficha; debe poner que **no le falta ningún permiso** («Conceder» no aparece en ninguno). Si alguno falta es, casi siempre, un módulo apagado (§4) o una concesión retirada.
- Salud y dietas: se piden al CRM en cada consulta (no se guardan nunca, doc 08); la cuenta las ve porque tiene `asde_view_health`.

Para repartir un permiso suelto a alguien que no sea esta cuenta desde Gestión de accesos, **nadie puede concederse permisos a sí mismo** (regla 2 del doc 56): otra persona de Secretaría, Coordinación o Tesorería tiene que hacerlo.

## 6. Lo que este perfil **no** puede hacer (límites de WordPress)

Es administrador del **área privada**, no del sitio, así que **no** puede:

- Entrar en wp-admin ni cambiar plugins, temas, ajustes de WordPress, ni crear usuarios con roles de WordPress.
- Encender/apagar **Módulos**, ver la configuración de los **Grupos Scouts** (credenciales del CRM, identificador del grupo) ni asignar el rol **Oficina**.
- Ver otros grupos: *un grupo no ve a otro* (regla 3), tampoco con todos los roles.
- Desactivarse a sí misma ni a un administrador de WordPress (doc 11).

## 7. Supuestos para confirmar

- **S-1.** Se resuelve con roles combinados y no con un rol nuevo «Administrador» (el doc 56 ya permite repartir y retirar permisos sueltos, y un rol nuevo sería un tercer sitio donde cambiar permisos). Si prefieres un rol propio `asde_admin_total` en `Roles::definitions()` (unión de los cinco), se hace como cambio de versión con su prueba `tests/roles-admin-total.php`.
- **S-2.** Se recomienda la verificación en dos pasos, pero no se exige.
- **S-3.** La persona debe estar en el CRM con membresía activa de adulto: sin ficha no entra. (La cuenta sin ficha solo existe para la Oficina federal y para los administradores de WordPress.)
