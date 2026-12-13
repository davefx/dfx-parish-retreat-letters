---
title: "DFX Cartas de retiros parroquiales: el manual"
plugin_version: 26.12.13
language: es
translation: en.md
---

# DFX Cartas de retiros parroquiales: el manual

En muchos retiros parroquiales hay un momento que nadie que lo haya vivido olvida: la noche en que cada asistente recibe un montón de cartas de la gente que le quiere. Su mujer, sus padres, sus hijos, el amigo que le invitó... Reunir esas cartas era un lío de sobres que pasan de mano en mano, llamadas, correos con adjuntos perdidos en la bandeja de entrada de alguien y mucha buena voluntad. Este plugin se encarga de eso.

Cada asistente tiene un enlace privado. Quien quiera escribirle lo abre, escribe la carta (o adjunta una foto, un PDF o un documento de Word) y la envía. La carta se guarda cifrada y nadie puede leerla en pantalla: el equipo solo ve quién la manda y cuándo, y la imprime cuando llega el momento. Todo lo demás (los permisos del equipo, el historial de contactos, devolver las cartas cuando alguien no va, limpiar cuando el retiro termina) gira alrededor de esa idea.

He escrito este manual para la versión 26.12.13. El plugin es gratuito y está en [WordPress.org](https://es.wordpress.org/plugins/dfx-parish-retreat-letters/).

Las capturas salen de una parroquia de ejemplo, la Parroquia de Santa María, que está preparando su Retiro de Cuaresma 2027. Tus retiros y tus asistentes serán otros, pero las pantallas serán las mismas. Todos los nombres que salen son inventados.

## Índice

1. [Cómo funciona](#cómo-funciona)
2. [Instalación](#instalación)
3. [Perfiles y permisos](#perfiles-y-permisos)
4. [Retiros](#retiros)
5. [Gestión de acceso e invitaciones](#gestión-de-acceso-e-invitaciones)
6. [Asistentes](#asistentes)
7. [Importar y exportar asistentes (CSV)](#importar-y-exportar-asistentes-csv)
8. [El formulario de cartas](#el-formulario-de-cartas)
9. [Cartas: imprimir, borrar y devolver](#cartas-imprimir-borrar-y-devolver)
10. [Bajas, reactivaciones y fin del retiro](#bajas-reactivaciones-y-fin-del-retiro)
11. [Ajustes globales](#ajustes-globales)
12. [Privacidad y cumplimiento](#privacidad-y-cumplimiento)
13. [Seguridad y cifrado](#seguridad-y-cifrado)
14. [Un retiro de principio a fin](#un-retiro-de-principio-a-fin)
15. [Problemas y preguntas frecuentes](#problemas-y-preguntas-frecuentes)

## Cómo funciona

1. **Creas un retiro** con su nombre, lugar y fechas, y das de alta a los asistentes (uno a uno o importando un archivo CSV).
2. **Cada asistente tiene una dirección privada** para recibir cartas. La copias desde la lista de asistentes y se la mandas a su familia y amigos, normalmente a través de su contacto de emergencia. El plugin te escribe hasta el mensaje.
3. **Quien escribe abre el enlace** en cualquier navegador, sin registrarse. Escribe la carta en un editor sencillo o adjunta fotos y documentos, resuelve una suma para demostrar que no es un robot y la envía.
4. **La carta se guarda cifrada.** En el panel solo se ve quién la manda, cuándo y de qué tipo es; nunca lo que dice.
5. **El equipo imprime las cartas** durante el retiro. Cada impresión queda registrada con el usuario, la fecha y la dirección IP.
6. **Las cartas se entregan** cuando el equipo decida.

Todo está en el menú **Retiros** del escritorio de WordPress. No hace falta crear páginas ni entradas: el formulario de cartas lo sirve el propio plugin.

Además, todas las páginas del plugin tienen un botón **Manual** arriba a la derecha. Abre una versión más corta de este manual dentro de WordPress, en el idioma de cada usuario y adaptada a lo que su perfil puede hacer.

## Instalación

Necesitas WordPress 5.0 o posterior y PHP 7.4 o posterior, con la extensión OpenSSL (la tiene prácticamente cualquier hosting). En el escritorio de WordPress, ve a **Plugins → Añadir nuevo**, busca «DFX Parish Retreat Letters», pulsa **Instalar ahora** y luego **Activar**. Las tablas que necesita se crean al activarlo.

El plugin está traducido al español, catalán, euskera, gallego, inglés, portugués, francés, italiano y alemán: tanto el panel como el formulario de cartas.

### Antes de la primera carta: HTTPS y la clave de cifrado

Dos cosas que conviene dejar resueltas antes de repartir ningún enlace.

**HTTPS.** La dirección de cada asistente lleva un código secreto. Comprueba que tu web funciona con HTTPS, para que ese código no viaje nunca sin cifrar.

**La clave de cifrado.** Al activarse, el plugin genera una clave aleatoria, la guarda en la base de datos y muestra un aviso con una línea como esta:

```php
define( 'DFXPRL_ENCRYPTION_KEY', 'una-cadena-larga-y-aleatoria' );
```

Copia esa línea en `wp-config.php` (encima de la que dice «¡Eso es todo, deja de editar!»). Así la clave no está en el mismo sitio que las cartas cifradas, y una copia robada de la base de datos no sirve de nada sin ella. Hazlo **antes de recibir cartas**, y guarda una copia de la clave en lugar seguro: lo que se cifra con una clave solo se puede leer con esa misma clave. Si se pierde la clave, se pierden las cartas. (Hay más sobre esto en [Seguridad y cifrado](#seguridad-y-cifrado).)

Después echa un vistazo a **Retiros → Ajustes globales** y a **Retiros → Privacidad y cumplimiento**, y crea tu primer retiro.

## Perfiles y permisos

Los permisos se dan **por retiro**: una persona puede llevar un retiro y no ver nada de otro. Además de los administradores del plugin, hay tres perfiles.

| Qué se puede hacer | Administrador del plugin | Gestor de retiro | Gestor de mensajes | Solo lectura |
|---|---|---|---|---|
| Crear y borrar retiros | Sí | No | No | No |
| Editar la configuración del retiro y sus campos personalizados | Sí | Sí | No | No |
| Dar y quitar permisos, enviar invitaciones | Sí | Sí | No | No |
| Ver la lista de asistentes y el recuento de cartas | Sí | Sí | Sí | Sí |
| Añadir, editar, dar de baja y reactivar asistentes | Sí | Sí | No | No |
| Importar y exportar archivos CSV | Sí | Sí | No | No |
| Anotar las cartas en papel recibidas | Sí | Sí | Sí | No |
| Escribir en el historial de contactos | Sí | Sí | Sí | No (solo lo lee) |
| Copiar la URL de mensajes y el mensaje de invitación | Sí | Sí | Sí | Sí |
| Imprimir y borrar cartas | Sí | Sí | Sí | No |
| Devolver cartas por email | Sí | Sí | Sí | No |
| Vaciar el retiro cuando ha terminado | Sí | Sí | No | No |
| Ajustes globales, y Privacidad y cumplimiento | Sí | No | No | No |

### Administrador del plugin

Lo son los administradores de WordPress y los usuarios a los que se da la gestión global de retiros en **Retiros → Ajustes globales → Gestión de usuarios**. Ven todos los retiros y son los únicos que pueden crear o borrar retiros y tocar los ajustes globales y la privacidad.

### Gestor de retiro

Tiene el control completo de su retiro: configuración, asistentes, cartas y permisos. No ve otros retiros ni los ajustes globales. Es el perfil de quien coordina el equipo.

### Gestor de mensajes

El perfil de quien se encarga de las cartas: las imprime, las borra si hace falta y las devuelve por email cuando un asistente se da de baja. Ve la lista de asistentes y puede abrir la ficha de cada uno en modo restringido, donde solo puede cambiar el número de cartas en papel recibidas, los campos personalizados que tenga permitidos y el historial de contactos.

### Solo lectura

Para quien necesita consultar sin tocar nada: por ejemplo, la persona que reparte los enlaces a las familias. Ve los asistentes (activos y dados de baja), los recuentos de cartas, los campos personalizados abiertos a los gestores de mensajes y el historial de contactos, y puede copiar la URL de mensajes y el mensaje de invitación de cada asistente.

Si un asistente aún no tiene URL, al copiarla se le genera una; pero nunca se sustituye una que ya exista, así que los enlaces ya repartidos siguen funcionando. No puede abrir, imprimir ni descargar cartas, ni ve la configuración del retiro o sus permisos. En la lista de asistentes tiene el botón **Ver** en lugar de **Editar**.

Los miembros del equipo no necesitan ningún perfil especial de WordPress: basta una cuenta de Suscriptor, y el plugin les enseña el menú **Retiros** en cuanto tienen un permiso en algún retiro.

## Retiros

### La lista de retiros

**Retiros → Todos los retiros** muestra los retiros a los que tienes acceso, con su ubicación, fechas y número de asistentes activos. Puedes buscar por nombre. **Editar** abre la configuración del retiro (gestores de retiro y administradores), **Asistentes** abre la lista de asistentes y **Eliminar** borra el retiro (solo administradores del plugin). Al pulsar en el nombre del retiro, los gestores de retiro van a la configuración y los demás, a los asistentes.

![La lista de retiros, con los tres retiros de la parroquia de ejemplo y los botones Editar, Asistentes y Eliminar](images/es/retreats-list.png)

### Crear o editar un retiro

Los administradores del plugin crean retiros desde **Retiros → Añadir nuevo**. Los primeros campos son lo básico y lo que verá quien escribe en el formulario:

![Los primeros campos de un retiro: nombre, ubicación, fechas, el mensaje para los remitentes, la advertencia legal y la opción de formulario multilingüe](images/es/retreat-basics.png)

| Campo | Para qué sirve |
|---|---|
| Nombre del retiro, Ubicación, Fecha de inicio, Fecha de fin | Lo básico. El nombre y las fechas son obligatorios, y el fin no puede ser anterior al inicio. El formulario se los enseña a quien escribe. |
| Mensaje personalizado para remitentes de cartas | Texto que aparece encima del formulario. Úsalo para explicar para qué es la carta, cuándo se entregará o qué tono funciona mejor. Admite HTML. |
| Texto de advertencia legal | Si lo escribes, el formulario lo muestra con una casilla que hay que marcar antes de enviar. Es un buen sitio para explicar cómo se tratará la carta. Admite HTML. |
| Texto de aceptación de la advertencia | Lo que aparece junto a esa casilla. Por defecto, «Acepto los términos y condiciones». |
| Formulario multilingüe | Activado (lo normal), quien escribe ve el formulario en el idioma de su navegador o en el que elija en un selector. Desactivado, el formulario sale siempre en el idioma principal de la web. |

Guarda con **Añadir retiro** (o **Actualizar retiro** si lo estás editando). **Gestionar asistentes**, al lado, te lleva a la lista de asistentes.

### Traducciones de los textos del retiro

El mensaje personalizado, la advertencia y su texto de aceptación se escriben en el idioma principal de la web. Si el formulario es multilingüe, en **Traducciones de estos textos** puedes escribir una versión para cada uno de los otros idiomas. Los idiomas que ya tienen texto aparecen marcados como «(escrito)».

![Las traducciones de los textos del retiro, con la versión en inglés del mensaje para los remitentes desplegada](images/es/retreat-translations.png)

Si un idioma se deja vacío, el formulario usa una traducción automática de DeepL (si has puesto una clave de DeepL en los ajustes globales) o, si no, el texto original. Cada traducción automática se hace una vez y se guarda; solo se rehace si cambias el original. A DeepL solo se mandan estos textos del retiro, nunca cartas ni datos personales. Con clave de DeepL, cada idioma tiene además un botón **Traducir automáticamente** que rellena sus campos a partir del original, para que los revises antes de guardar.

### Notas y la plantilla de solicitud de mensaje

**Activar campo de notas** añade un campo de notas a cada asistente, que se ve en la lista y va en los archivos CSV. **Activar campo de notas internas** hace lo mismo con unas notas que nunca salen del panel: ni se importan ni se exportan.

La **Plantilla de solicitud de mensaje** es el texto que el equipo manda a la familia de cada asistente para pedirles que escriban (y que pasen el enlace a otros). Si tiene texto, la lista de asistentes muestra un botón **Mensaje de invitación** en cada asistente, con la plantilla rellena con sus datos y su enlace. Debajo del campo tienes todos los marcadores que puedes usar: los datos del asistente, los del contacto de emergencia, `[messages_url]` para el enlace, el nombre y las fechas del retiro, y uno por cada campo personalizado (`[tshirt]` en el ejemplo).

![Las opciones de notas y la plantilla de solicitud de mensaje, con la lista de marcadores debajo](images/es/retreat-template.png)

### El email de devolución

Cuando un asistente se da de baja, sus cartas se pueden devolver a quien las escribió (si dejó su email). **Asunto del email de devolución** y **Texto del email de devolución** son ese correo. Vienen con un texto por defecto que puedes adaptar, con marcadores como `[sender_name]`, `[attendant_name]`, `[retreat_name]` o `[message_date]`. Si los vacías, se usa el texto por defecto. Ver [Devolver cartas por email](#devolver-cartas-por-email).

![El asunto y el texto del email que devuelve una carta, con sus marcadores](images/es/retreat-return-email.png)

### Cabecera, pie y aspecto del formulario

Los últimos campos del retiro cambian el aspecto de su formulario de cartas. **Bloque de cabecera personalizado** y **Bloque de pie de página personalizado** permiten elegir un bloque reutilizable, una parte de plantilla o un patrón para mostrar encima y debajo del formulario (se crean en **Apariencia → Editor → Patrones**); si no eliges ninguno, se usan los de los ajustes globales. **Clases adicionales del body** añade clases CSS al `<body>` del formulario, para darle otro aspecto con el CSS de tu tema.

![Los campos de cabecera, pie y clases del body de un retiro](images/es/retreat-appearance.png)

Estos tres campos solo aparecen si está activada la **Personalización por retiro** en los ajustes globales.

### Campos personalizados de los asistentes

Cada retiro puede añadir sus propios campos a la ficha del asistente: talla de camiseta, grupo, alergias, si necesita que le lleven... Pulsa **Añadir campo** y rellena la tarjeta.

![Tres campos personalizados del retiro de ejemplo: una lista de opciones para la talla de camiseta, un campo sí/no y un texto largo para la dieta y las alergias](images/es/custom-fields.png)

| Ajuste | Qué hace |
|---|---|
| Nombre y Slug | El nombre es lo que ve todo el mundo. El slug identifica el campo en los archivos CSV y en la plantilla de solicitud, como `[slug]`. |
| Tipo | Texto, texto largo, número, fecha, sí/no o lista de opciones (una opción por línea). |
| Visible para | Solo gestores de retiro, o también gestores de mensajes. Los usuarios de solo lectura ven los campos visibles para los gestores de mensajes. |
| Editable por | La misma elección. Un campo no puede ser editable por más gente de la que lo ve. |
| Mostrar en la lista de asistentes y Ordenable | Añade una columna a la lista, y permite ordenarla por esa columna. |
| Importar desde CSV y Exportar a CSV | Si el campo se lee de los archivos CSV, o se escribe en ellos. |

**Quitar campo** borra el campo y sus valores en todos los asistentes al guardar el retiro. Se te pide confirmación.

### Borrar un retiro

Solo los administradores del plugin pueden borrar un retiro, con **Eliminar** en la lista de retiros. El retiro se va con todos sus asistentes y todas sus cartas, y no hay vuelta atrás: para confirmarlo hay que escribir el nombre exacto del retiro. Si lo que quieres es reutilizarlo el año que viene con la misma configuración, usa [Vaciar retiro](#vaciar-el-retiro).

## Gestión de acceso e invitaciones

La caja **Gestión de acceso**, a la derecha de la configuración del retiro, muestra quién tiene permiso en el retiro y permite dar permisos nuevos. Cada persona aparece con su perfil y con quién se lo dio.

![La caja Gestión de acceso, con una usuaria de solo lectura, un gestor de mensajes y una gestora de retiro, y las pestañas para otorgar acceso](images/es/access-management.png)

Para cambiar el perfil de alguien, elige otro en su desplegable: el cambio se aplica al momento. **Revocar** le quita el permiso. Nadie puede cambiar ni revocar su propio permiso, y los gestores de retiro no pueden cambiar el de los otros gestores de retiro (los administradores del plugin, sí).

### Dar acceso a alguien que ya tiene cuenta

En **Otorgar acceso → Usuarios existentes**, busca por nombre de usuario, email o nombre (al menos dos letras), elige a la persona y el perfil (**Gestor de retiro**, **Gestor de mensajes** o **Solo lectura**) y pulsa **Otorgar**.

### Invitar a alguien nuevo

En **Invitar nuevos usuarios**, escribe su email, elige el perfil y pulsa **Enviar invitación**. Le llega un correo con un enlace que vale 7 días. Al abrirlo, escribe su nombre y pulsa **Aceptar invitación**: si su email ya pertenece a un usuario de la web, simplemente recibe el permiso; si no, se le crea una cuenta y recibe sus datos de acceso por email.

Las invitaciones aún no aceptadas aparecen en **Invitaciones pendientes**, con su fecha de caducidad, y se pueden cancelar. Las caducadas se limpian solas. Dar y quitar permisos, y cada paso de una invitación, quedan en el registro de auditoría.

## Asistentes

### La lista de asistentes

El botón **Asistentes** de un retiro abre su lista. Arriba tienes el número de asistentes y el recuento de cartas: cuántas han llegado por la web, cuántas de ellas faltan por imprimir y el total contando las cartas en papel. Hay dos pestañas, **Asistentes** (los activos) y **Asistentes dados de baja**.

![La lista de asistentes del retiro de ejemplo, con el resumen de cartas arriba y los botones de cada asistente a la derecha](images/es/attendants-list.png)

| Columna | Qué muestra |
|---|---|
| Nombre y apellidos | Cada clic en la cabecera ordena por nombre, por apellidos y luego igual al revés. Si no caben todas las columnas, los apellidos pasan debajo del nombre. |
| Fecha de nacimiento, Contacto de emergencia, Invita, Incompatibilidades | Los datos de la ficha. Las incompatibilidades son los asistentes con los que mejor no juntarle (misma mesa, misma habitación). |
| Notas y Notas internas | Si el retiro las tiene activadas. |
| Mensajes | Cartas recibidas por la web y, entre paréntesis, las que faltan por imprimir. Al pulsar la cabecera se ordena por el total o por las pendientes de imprimir. |
| Cartas físicas | Cartas en papel recibidas fuera de la web. |
| Total de cartas | La suma de las dos columnas anteriores. Ordena por ella para ver quién tiene pocas cartas. |
| Historial de contactos | Un icono de cuaderno con el número de entradas. Púlsalo para abrir el historial. |
| Campos personalizados | Los marcados como «Mostrar en la lista de asistentes» que tienes permiso para ver. |

En el ordenador, la lista se desplaza dentro de su propio panel, como una hoja de cálculo: las cabeceras, los nombres y los botones están siempre a la vista. En el móvil, cada asistente se convierte en una tarjeta con el nombre completo arriba y sin los valores vacíos, y aparece un desplegable **Ordenar por**.

Cada asistente tiene estos botones, según tu perfil:

- **Editar** (o **Ver**, para los usuarios de solo lectura) abre la ficha.
- **Mensajes** abre sus cartas (gestores de retiro y de mensajes).
- **Mensaje de invitación** muestra la plantilla de solicitud rellena con sus datos, lista para copiar. Solo aparece si el retiro tiene plantilla.
- **Generar URL de mensajes** o **Copiar URL de mensajes**: ver [La URL de mensajes](#la-url-de-mensajes-y-el-mensaje-de-invitación).
- **Dar de baja**: ver [Bajas](#bajas-reactivaciones-y-fin-del-retiro) (gestores de retiro).

### Buscar, filtrar y ordenar

El buscador mira en el nombre, los apellidos, el contacto de emergencia, quién le invita y las incompatibilidades. **Filtros** abre un filtro por campo, incluidas las notas y los campos personalizados que puedes ver: los de texto se filtran por lo que contienen, las listas de opciones y los sí/no con un desplegable, y los números y las fechas con un intervalo Desde/Hasta (puedes rellenar solo un extremo). Pulsa **Aplicar filtros** para aplicarlos. Al pulsar en la cabecera de cualquier columna se ordena por ella.

![Los filtros de la lista de asistentes, incluidos los campos personalizados Talla de camiseta, Necesita transporte y Dieta y alergias](images/es/attendants-filters.png)

### Reordenar columnas y editar en la lista

Los gestores de retiro pueden arrastrar las cabeceras de las columnas por su asa (aparece al pasar el ratón por encima). El orden se guarda para todos los que usan ese retiro, y **Restaurar el orden por defecto** lo deja como estaba.

También puedes cambiar muchos valores sin abrir la ficha: pulsa en la celda, cámbiala y pulsa **Intro** para guardar (**Esc** cancela; en los textos largos, guarda **Ctrl+Intro**). Los gestores de retiro pueden editar el nombre, los apellidos, la fecha de nacimiento, quién le invita, las incompatibilidades y las notas; los gestores de retiro y de mensajes, las cartas en papel; los campos personalizados siguen su propio ajuste de edición.

### Añadir o editar un asistente

**Añadir nuevo asistente**, encima de la lista, o **Editar** en la fila de un asistente, abren su ficha. El nombre, los apellidos y la fecha de nacimiento son obligatorios, igual que el nombre y el teléfono del contacto de emergencia. El contacto de emergencia suele ser la persona que recibe el enlace para las cartas (la mujer del asistente, un padre...). La ficha incluye también quién le invita, las incompatibilidades, las notas, los campos personalizados y el número de **Cartas físicas recibidas**.

![La ficha de un asistente, con sus datos, el contacto de emergencia, los campos personalizados, el número de cartas en papel, el enlace a sus cartas y su historial de contactos](images/es/attendant-edit.png)

Debajo de los campos tienes el número de cartas recibidas (con un enlace a ellas), la URL de mensajes y el historial de contactos. Si un campo no pasa la validación, el formulario conserva todo lo que escribiste y solo tienes que corregir ese campo.

Los gestores de mensajes abren la ficha en modo restringido: solo pueden cambiar las cartas en papel, los campos personalizados que tengan permitidos y el historial de contactos. Los usuarios de solo lectura la ven toda bloqueada, con un botón **Volver a los asistentes**.

### La URL de mensajes y el mensaje de invitación

Cada asistente tiene una dirección única, algo como `https://tuparroquia.org/messages/<código-secreto>`, y es la única forma de escribirle. El código es largo y aleatorio: no se puede adivinar. La URL se crea con el asistente y sigue funcionando hasta que se le da de baja o se le borra.

**Copiar URL de mensajes** la copia al portapapeles con las iniciales del asistente al final (por ejemplo, `…/messages/<código>/#JMO`), para que sepas de quién es el enlace sin enseñar su nombre. Si un asistente aún no tiene URL, el botón dice **Generar URL de mensajes**. Comparte el enlace solo con quien deba escribir: cualquiera que lo tenga puede mandar cartas a ese asistente.

La forma más cómoda de mandarlo es el botón **Mensaje de invitación**: la plantilla de solicitud del retiro, rellena con los datos y el enlace del asistente. **Copiar mensaje** lo copia, listo para pegar en un correo o en un WhatsApp.

![El mensaje de invitación para Javier Morales, con la plantilla del retiro rellena con sus datos y su enlace](images/es/invitation-message.png)

### Historial de contactos

Pedir cartas es hacer muchas llamadas: «Llamé a su mujer el martes, pasará el enlace a sus hermanos», «No contesta, volver a llamar el jueves». El historial de contactos es donde el equipo lo apunta, para que nadie llame dos veces a la misma familia y nadie se quede sin llamada. Ábrelo desde la columna **Historial de contactos** de la lista o desde la ficha.

![El historial de contactos de Javier Morales, con dos entradas de dos personas del equipo](images/es/contact-log.png)

Los gestores de retiro y de mensajes añaden entradas con una fecha y una descripción (**Añadir entrada**). Quien escribe una entrada puede editarla durante 15 minutos y borrarla cuando quiera; las entradas editadas se marcan como «(editado)». Los gestores de retiro pueden editar o borrar cualquier entrada y ver el **Historial de cambios** completo, incluidas las entradas borradas. Los usuarios de solo lectura pueden leer el historial, pero no escribir en él.

### Lo que ven los otros perfiles

Un gestor de mensajes ve la misma lista, pero sin **Editar** (tiene **Ver**, con la ficha restringida), **Dar de baja**, **Importar CSV** ni **Exportar CSV**:

![La lista de asistentes tal como la ve un gestor de mensajes: los botones son Ver, Mensajes, Mensaje de invitación y Copiar URL de mensajes](images/es/attendants-message-manager.png)

Un usuario de solo lectura tampoco tiene **Mensajes**, porque no puede abrir cartas:

![La lista de asistentes tal como la ve una usuaria de solo lectura: solo Ver, Mensaje de invitación y Copiar URL de mensajes](images/es/attendants-read-only.png)

## Importar y exportar asistentes (CSV)

### Importar

**Importar CSV**, en la lista de asistentes, abre la página de importación. La propia página te recuerda qué columnas y formatos acepta.

![La página de importación, con las columnas obligatorias y opcionales, la nota sobre los formatos de fecha y el campo del archivo](images/es/import-csv.png)

- La primera fila tiene que llevar los nombres de las columnas. Pueden ir en cualquier orden, en inglés o en el idioma del panel, y las columnas que el plugin no reconoce se ignoran.
- Las columnas obligatorias son Nombre, Apellidos, Fecha de nacimiento, Nombre del contacto de emergencia y Teléfono del contacto de emergencia.
- También puede llevar los apellidos, el email y la relación del contacto de emergencia, Invita, Incompatibilidades, Notas y cualquier campo personalizado marcado para importar (con su slug como nombre de columna).
- El archivo puede ocupar hasta 2 MB.

**Fechas.** Se aceptan los formatos AAAA-MM-DD, DD/MM/AAAA, MM/DD/AAAA, DD-MM-AAAA, MM-DD-AAAA y DD.MM.AAAA. Una fecha como 01/10/2025 puede ser el 1 de octubre o el 10 de enero: elige cómo leerla en **Preferencia de formato de fecha** o, mejor aún, usa AAAA-MM-DD. Al terminar, la importación te avisa de las fechas ambiguas que haya encontrado.

**Asistentes que ya existen.** Una fila con el mismo nombre, apellidos y fecha de nacimiento que un asistente del retiro no crea un duplicado: actualiza su contacto de emergencia y sus campos personalizados. Las filas que coinciden con un asistente dado de baja se dejan como están.

Al final te dice cuántos asistentes se han añadido, cuántos se han actualizado y qué filas tenían errores, con su número de línea.

### Exportar

**Exportar CSV** descarga los asistentes activos con sus datos, su URL de mensajes, el número de cartas y los campos personalizados marcados para exportar. Las notas internas no se exportan nunca. El archivo lleva datos personales y los enlaces privados: guárdalo bien, y bórralo cuando ya no lo necesites.

## El formulario de cartas

Es la página que ve la gente al abrir el enlace de un asistente. No hace falta tener cuenta en la web. Arriba tienen el nombre del asistente, el retiro y el mensaje personalizado del retiro; si el formulario es multilingüe, un selector de **Idioma** arriba a la derecha (cambiar de idioma no recarga la página, así que no se pierde nada de lo escrito).

![El formulario de cartas para Javier Morales, con el mensaje del retiro, el nombre y el email de quien escribe, el editor de texto, la verificación de seguridad y la advertencia legal](images/es/letter-form.png)

Quien escribe pone su nombre y, si quiere, su email (dos veces, para evitar erratas). El email se guarda cifrado y solo se usa para avisarle de cualquier problema con su carta, como devolvérsela si el asistente al final no va. Después elige el tipo de carta:

- **Mensaje de texto**: un editor con negrita, cursiva, subrayado, listas y deshacer. Se puede pegar texto de Word o de Google Docs, e imágenes también.
- **Subida de archivos**: fotos o documentos (PDF, DOC, DOCX, TXT, JPG, PNG y GIF). El formulario le dice el tamaño máximo que acepta el servidor.

![El mismo formulario con Subida de archivos elegido: un campo para adjuntar archivos, con los tipos permitidos y el tamaño máximo](images/es/letter-form-files.png)

Al final vienen la **Verificación de seguridad**, una suma sencilla (los usuarios con la sesión iniciada en la web no la tienen), y la advertencia legal, si el retiro la tiene: el botón de enviar está desactivado hasta que se marca su casilla. Tras **Enviar mensaje confidencial**, una página confirma que la carta ha llegado.

Para evitar abusos, cada dirección IP solo puede mandar un número limitado de cartas en poco tiempo. Si alguien se queda bloqueado tras varios intentos, un administrador del plugin puede levantar el bloqueo en **Privacidad y cumplimiento → Restablecer todos los límites de solicitudes**. Si el asistente está dado de baja, el formulario dice «Ya no se aceptan mensajes para este asistente»; una dirección con un código que no existe da un error de página no encontrada.

## Cartas: imprimir, borrar y devolver

### Las cartas de un asistente

El botón **Mensajes** de cada asistente abre sus cartas. Por seguridad, la lista nunca muestra lo que dice una carta: solo quién la manda, su email (si lo dejó), si es texto o archivos, cuándo llegó y si se ha impreso. Puedes filtrar por tipo, buscar por remitente y ordenar por cualquier columna, también por el **Estado de impresión** (las cartas sin imprimir primero).

![Las cartas de Javier Morales: dos de texto y dos con archivos, dos de ellas ya impresas](images/es/messages-list.png)

### Imprimir

Pulsa **Imprimir**. Se abre una pestaña nueva con la carta lista para imprimir, descifrada en ese momento, y aparece el diálogo de impresión del navegador. Al cerrarlo, la pestaña se cierra sola. Las cartas se imprimen con un encabezado **Para/De**, para que una hoja que se pierda en un montón siempre pueda volver a su dueño. Cómo se imprime depende de lo que sea la carta:

| La carta es... | Cómo se imprime |
|---|---|
| Texto escrito en el formulario | Como texto, con el encabezado Para/De encima. |
| Un solo PDF | El propio PDF, con su primera página algo reducida dentro de un recuadro y el encabezado Para/De encima, fuera de la carta. El encabezado se puede desactivar en los ajustes globales. |
| Un solo documento de Word (.docx) | El navegador lo dibuja y lo imprime como un PDF, con el mismo encabezado, sin descargar nada. Solo si no se puede dibujar se ofrece un enlace para descargarlo. |
| Un solo archivo de texto (.txt) | Como texto en letra de ancho fijo, dentro de un recuadro, bajo el encabezado. |
| Una sola imagen (JPG, PNG o GIF) | En una hoja A4 orientada como la imagen (derecha aunque se hiciera con el móvil), dentro de un recuadro, bajo el encabezado. |
| Varias imágenes | Cada una en su hoja, sin partir ninguna imagen entre dos páginas. |
| Varios archivos que no son todos imágenes, o un Word antiguo (.doc) | Se descargan en un archivo ZIP con el nombre de para quién es la carta y de quién. Dentro va también un archivo de texto que lo dice. |

Así sale una carta escrita en el formulario:

![Una carta de texto impresa: Para Javier Morales Ortega, De Mamá, y el texto de la carta](images/es/printed-text-letter.png)

Y así, una carta enviada como PDF. El encabezado va fuera del recuadro, para que quede claro que no es parte de la carta:

![La primera página impresa de una carta en PDF: el encabezado Para/De arriba y la carta, algo reducida, dentro de un recuadro](images/es/printed-pdf-letter.png)

El dibujo de un niño enviado como imagen sale en una hoja apaisada, porque el dibujo es apaisado:

![Un dibujo impreso en una hoja A4 apaisada, con el encabezado Para/De encima del recuadro](images/es/printed-picture-letter.png)

Los documentos y las imágenes los prepara para imprimir el navegador de quien imprime, sin cargar el servidor, y la carta no sale de ese ordenador. Usa un navegador actualizado (Edge, Chrome, Firefox o Safari). Internet Explorer no está soportado y no muestra las cartas.

### Historial de impresiones

El estado de impresión de cada carta dice si se ha impreso, cuántas veces y cuándo se imprimió la primera. Púlsalo para ver el historial completo: quién la imprimió, cuándo y desde qué dirección IP.

![El historial de impresiones de una carta impresa dos veces, por dos personas del equipo](images/es/print-history.png)

Imprime cada carta una sola vez si puedes, y guarda bien las copias en papel hasta entregarlas.

### Borrar una carta

**Eliminar** borra la carta, sus archivos y su historial de impresiones. No se puede deshacer.

### Devolver cartas por email

Cuando un asistente se da de baja (al final no va al retiro, por ejemplo), sus cartas se pueden devolver a quienes las escribieron, siempre que dejaran su email. En las cartas de un asistente dado de baja, **Devolver por email** devuelve una carta y **Devolver todas por email**, todas las que se puedan devolver.

Antes de enviar nada, una vista previa muestra el destinatario, el asunto, el texto y los adjuntos: las cartas de texto van como un documento HTML adjunto, y las de archivos, con los archivos originales. El asunto y el texto son los del retiro (ver [El email de devolución](#el-email-de-devolución)).

![La vista previa de una carta devuelta: destinatario, asunto, el texto del correo y la carta adjunta](images/es/return-letter.png)

Una vez enviado el correo, la carta se borra del sistema. Si el envío falla, la carta se conserva y se muestra el error del servidor de correo. Si la carta ya estaba impresa, se te recuerda que destruyas la copia en papel. Las cartas sin email aparecen como «Sin email: no se puede devolver».

En la pestaña **Asistentes dados de baja**, **Devolver cartas pendientes por email** devuelve las cartas de todos los asistentes dados de baja a la vez. Si alguna no se puede devolver, se te dice cuál y por qué, y se queda en el sistema.

## Bajas, reactivaciones y fin del retiro

### Dar de baja a un asistente

Si alguien no va a ir al retiro, pulsa **Dar de baja** en su fila. No se borra nada. El asistente pasa a la pestaña **Asistentes dados de baja**, con la fecha y quién le dio de baja; ya no se puede editar y su enlace deja de aceptar cartas. Sus cartas se quedan, y se pueden seguir imprimiendo o devolviendo, igual que su historial de contactos, que sigue abierto.

![La pestaña Asistentes dados de baja, con dos asistentes dados de baja, sus cartas y el botón Devolver cartas pendientes por email](images/es/attendants-withdrawn.png)

Desde esa pestaña puedes **Volver a dar de alta** a un asistente (vuelve a la lista y su enlace funciona otra vez) o **Borrar permanentemente**. Solo se pueden borrar asistentes dados de baja. Si aún tienen cartas que se pueden devolver por email, se te ofrece devolverlas antes; si no es posible (porque la devolución falló, por ejemplo), puedes borrarlas sin devolverlas, tras una confirmación que queda en el registro de auditoría.

**Dar de baja a todos los asistentes**, en la lista, hace lo mismo con todo el retiro. Para confirmarlo hay que escribir «DAR DE BAJA A TODOS LOS ASISTENTES».

### Vaciar el retiro

Cuando pasa la fecha de fin del retiro, los gestores de retiro tienen el botón **Vaciar retiro**. Borra para siempre a todos los asistentes, activos y dados de baja, con sus cartas, archivos, historial de impresiones, historial de contactos y valores de los campos personalizados. El retiro conserva su configuración, sus campos personalizados y su equipo, listo para la próxima vez.

Para confirmarlo hay que escribir el nombre exacto del retiro. Si aún quedan cartas de asistentes dados de baja que se pueden devolver por email, se te ofrece devolverlas antes; las que no se puedan devolver se pueden borrar después sin devolverlas.

## Ajustes globales

**Retiros → Ajustes globales** es solo para los administradores del plugin.

![Los ajustes globales: cabecera y pie del formulario, clases del body, el encabezado de los PDF, la clave de DeepL y la gestión global de retiros](images/es/global-settings.png)

| Ajuste | Qué hace |
|---|---|
| Personalización por retiro | Activada, cada retiro puede tener su propia cabecera, pie y clases del body. Desactivada, todos los retiros usan los de esta página. |
| Bloque de cabecera por defecto y Bloque de pie de página por defecto | Un bloque reutilizable, una parte de plantilla o un patrón para mostrar encima y debajo del formulario de cartas. Si no eliges ninguno, se usan la cabecera y el pie del tema. |
| Clases adicionales del body | Clases CSS para el `<body>` de todos los formularios de cartas. La página lleva siempre además la clase `dfxprl-message-form`. |
| Añadir encabezado al PDF | Añade el encabezado Para/De a las cartas que son PDF, documentos de Word o imágenes. Lo hace el navegador de quien imprime, sin cargar el servidor. Activado por defecto. |
| Clave de API de DeepL | Opcional. Permite traducir automáticamente los textos de cada retiro al idioma de quien abre el formulario. El plan gratuito, DeepL API Free (500.000 caracteres al mes), sobra. También se puede definir en `wp-config.php` como `DFXPRL_DEEPL_API_KEY`. |

En **Gestión de usuarios** das o quitas la gestión global de retiros. Quien la tiene es administrador del plugin: ve todos los retiros y puede crear otros nuevos. Los permisos de un solo retiro se dan desde la configuración de ese retiro, como se explica en [Gestión de acceso](#gestión-de-acceso-e-invitaciones).

## Privacidad y cumplimiento

**Retiros → Privacidad y cumplimiento**, también solo para administradores del plugin, reúne todo lo que tiene que ver con la protección de datos.

![La página Privacidad y cumplimiento: el estado de cumplimiento, las estadísticas, la política de retención, las herramientas de privacidad y la actividad de auditoría reciente](images/es/privacy-compliance.png)

- **Resumen del estado de cumplimiento**: cifrado, anonimización de IP, política de retención y registro de auditoría de un vistazo, con estadísticas de los datos guardados.
- **Política de retención de datos**: cuántos días se guardan las cartas (de 30 a 3.650; 0 para no borrarlas nunca) y cuántos días se guarda el registro de auditoría (de 365 a 3.650). Lo más antiguo se borra solo. Las direcciones IP de quienes escriben se anonimizan siempre a los 30 días.
- **Limpieza manual**: lanza ahora mismo la limpieza que, si no, se hace sola cada día.
- **Gestión de límites de solicitudes**: desbloquea a quien se haya pasado del límite de envíos del formulario.
- **Exportación/borrado de datos personales**: busca por nombre o email del remitente para atender las peticiones de acceso y de supresión del RGPD. Para borrar hay que escribir «BORRAR TODOS LOS DATOS». El contenido de las cartas no se exporta en claro, porque está cifrado.
- **Actividad de auditoría reciente**: los últimos sucesos registrados. El registro guarda identificadores e iniciales, nunca lo que dicen las cartas.

## Seguridad y cifrado

- El texto de las cartas y sus archivos se cifran con AES-256 y se autentican con HMAC-SHA256 antes de guardarse. El email de quien escribe también se guarda cifrado.
- Las cartas solo se descifran para imprimirlas o para devolverlas por email. No hay vista previa en pantalla, así que nadie puede leerlas por encima de tu hombro.
- La clave de cifrado se crea al activar el plugin. Pásala a `wp-config.php` como `DFXPRL_ENCRYPTION_KEY` y guarda una copia en lugar seguro: si se pierde la clave, las cartas no se pueden recuperar.
- Si la clave de `wp-config.php` y la de la base de datos no coinciden, aparece un aviso. Puedes corregir la de `wp-config.php` o pulsar **Eliminar clave de base de datos y emplear clave de wp-config.php**; lo cifrado con la otra clave dejará de poder leerse.
- Los permisos, las invitaciones y todas las operaciones sobre retiros, asistentes y cartas quedan en el registro de auditoría.

## Un retiro de principio a fin

1. **Semanas antes.** Crea el retiro (o vacía el del año pasado), escribe el mensaje para los remitentes, la advertencia legal y la plantilla de solicitud. Da a cada persona del equipo el perfil que necesita.
2. **Inscripciones.** Da de alta a los asistentes, o impórtalos desde un archivo CSV.
3. **Petición de cartas.** Copia el **Mensaje de invitación** de cada asistente y mándaselo a su contacto de emergencia. Apunta en el historial de contactos a quién has llamado y qué te ha dicho.
4. **Seguimiento.** Ordena la lista por **Total de cartas** para ver quién tiene pocas, y vuelve a llamar si hace falta. Anota las cartas en papel en **Cartas físicas**.
5. **Bajas.** Si alguien al final no va, dale de baja y devuelve sus cartas por email.
6. **Durante el retiro.** Imprime las cartas (ordena por **Mensajes** para ver las que faltan por imprimir) y prepáralas para entregarlas.
7. **Después.** Destruye las copias que sobren y pulsa **Vaciar retiro**, para que se borren los datos personales y el retiro quede listo para la próxima vez.

## Problemas y preguntas frecuentes

### ¿Quién puede leer las cartas?

Nadie, en pantalla. Solo se pueden imprimir, y solo pueden hacerlo los administradores del plugin y los gestores de retiro y de mensajes de ese retiro. Cada impresión queda registrada.

### Un familiar dice que el enlace no funciona

Comprueba que copió la dirección completa y que el asistente no está dado de baja. Si le sale «Demasiadas solicitudes», que espere un rato, o restablece los límites en **Privacidad y cumplimiento**.

### Al subir archivos sale un error de tamaño

El límite lo pone el servidor, y el formulario lo muestra. Que mande archivos más pequeños, o menos a la vez. Quien gestione el hosting puede subir `upload_max_filesize` y `post_max_size` de PHP.

### Al enviar una carta con archivos sale «Acceso denegado»

Suele ser un cortafuegos como Wordfence: revisa cada archivo subido y, de vez en cuando, confunde por casualidad una foto o un PDF con código PHP. El formulario envía las cartas a la dirección `/wp-json/dfxprl/v1/letters` de tu web, así que quien gestione la web puede añadir en el cortafuegos una excepción solo para esa dirección. El plugin comprueba por su cuenta que cada archivo es de un tipo permitido, y lo guarda cifrado.

### No veo el botón Mensaje de invitación

Solo aparece si el retiro tiene **Plantilla de solicitud de mensaje**.

### No puedo editar un asistente

O está dado de baja (vuelve a darle de alta primero) o tu perfil no lo permite: los gestores de mensajes solo pueden editar algunos campos, y los usuarios de solo lectura no pueden editar nada.

### No veo el botón Vaciar retiro

Solo lo ven los gestores de retiro, y solo cuando ha pasado la fecha de fin del retiro.

### He perdido la clave de cifrado

Las cartas cifradas con ella no se pueden recuperar. Por eso conviene guardar una copia de `wp-config.php`, o solo de la clave, en lugar seguro.

### ¿El formulario está en mi idioma?

El formulario está traducido al español, catalán, euskera, gallego, inglés, portugués, francés, italiano y alemán. Los textos de cada retiro los tienes que escribir o traducir tú (o DeepL; ver [Traducciones de los textos del retiro](#traducciones-de-los-textos-del-retiro)).

¿Has encontrado un error o echas algo en falta? Cuéntamelo en el [foro de soporte de WordPress.org](https://wordpress.org/support/plugin/dfx-parish-retreat-letters/) o en [GitHub](https://github.com/davefx/dfx-parish-retreat-letters/issues).
