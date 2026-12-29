<?php
defined('APP') || exit;
/* Contenido del manual. $has(permiso) dice si quien lo lee puede usar la función; lo que no puede usar no se incluye.
   Al cambiar una pantalla, actualizar aquí su explicación. **texto** = negrita. */
function manual_sections($has, $owner) {
    global $B; $w = function ($p, $t) use ($has) { return $has($p) ? $t : null; }; $no = function ($p, $t) use ($has) { return $has($p) ? null : $t; };
    $tip = (int)$B['tip_percent']; $S = [];
    /* tema: [título, explicación, pasos, notas] */
    $add = function ($id, $title, $icon, $url, $intro, $topics) use (&$S) { $t = array_values(array_filter($topics)); if ($t) $S[] = ['id' => $id, 'title' => $title, 'icon' => $icon, 'url' => $url, 'intro' => $intro, 'topics' => array_map(function ($x) { return ['t' => $x[0], 'd' => $x[1], 's' => array_values(array_filter($x[2] ?? [])), 'n' => array_values(array_filter($x[3] ?? []))]; }, $t)]; };
    $ped = $has('orden');

    $add('empezar', 'Primeros pasos', 'home', '', 'Lo básico para moverte en el sistema.', [
        ['Entrar y salir', 'Cada persona usa su propio usuario. Así queda registrado quién hizo cada cosa.', ['Abre el sistema en el navegador.', 'Escribe tu **usuario o correo** y tu contraseña, y toca **Entrar**.', 'Para salir, toca **Cerrar sesión**. En computadora está abajo del menú; en el celular, en **Más** o en **Mi cuenta**.'], ['Después de 8 intentos fallidos hay que esperar 15 minutos.', $owner ? 'Si alguien olvida su contraseña, se la cambias en **Mi negocio**, **Usuarios**.' : 'Si olvidas tu contraseña, pídele al propietario que te la cambie.']],
        ['Moverte por el menú', 'Solo ves las opciones que tu rol tiene permitidas.', ['En **computadora**, el menú está a la izquierda.', 'En **celular**, las opciones principales están abajo. Si tienes más, toca **Más** para verlas todas.', 'Si en una pantalla hay muchas opciones, toca **Ver más** para abrir la lista completa.']],
        ['Buscar y filtrar', 'Los buscadores funcionan solos: la lista cambia mientras escribes.', ['Escribe parte del nombre. No hace falta tocar Enter.', 'Toca **Filtrar** para reducir la lista.', 'Al final de las listas largas están los números de página.']],
        ['Instalarlo como aplicación', 'Lo abres desde un ícono, a pantalla completa.', ['**Android:** abre el menú del navegador (tres puntos) y toca **Agregar a pantalla principal** o **Instalar app**.', '**iPhone:** en Safari toca **Compartir** y luego **Agregar a inicio**.']],
        ['Mi cuenta y contraseña', 'Cambia tu nombre o tu contraseña cuando quieras.', ['Abre **Mi cuenta**.', 'Para la contraseña, escribe la actual y la nueva, de al menos 8 caracteres.', 'Toca **Guardar**.'], ['Al cambiar la contraseña se cierran tus sesiones en otros dispositivos.']],
    ]);

    if ($ped || $has('cobrar')) $add('avisos', 'Avisos y campanita', 'bell', '', 'La campanita está siempre arriba y muestra cuántas cosas faltan por atender.', [
        ['Qué avisa', 'Suena y muestra un mensaje cuando pasa algo que necesita atención.', [$w('mesas', 'Un cliente **llama al mesero** o **pide la cuenta** desde su celular.'), $w('mesas', 'Llega un **pedido nuevo** desde el QR.'), $w('mesas', 'Cocina marca un pedido como **listo para servir**.'), $w('cobrar', 'Un cliente envía un **voucher** para revisar.')]],
        ['Atender un aviso', '', ['Toca la **campanita** para ver la lista.', 'Toca un aviso para abrir la mesa o el pedido.', 'Toca el **check** para marcarlo como atendido. Se quita para todos.'], ['Muchos se quitan solos, por ejemplo al aceptar el pedido o cerrar la cuenta.']],
        ['Activar sonido y notificaciones', 'Se activan en cada celular o computadora por separado.', ['Toca la **campanita** y busca **En este dispositivo**.', 'Activa **Sonido** y pruébalo con **Probar sonido**.', 'Activa **Notificaciones** y acepta el permiso. Llegan aunque tengas el sistema cerrado.'], ['El navegador solo deja sonar después de que tocas la pantalla al menos una vez.', 'En iPhone primero hay que instalarlo como aplicación y abrirlo desde ese ícono.', 'Al cerrar sesión, ese dispositivo deja de recibirlas.']],
    ]);

    if ($ped) {
    $add('vender', 'Vender', 'cart', url('orden'), 'Para tomar pedidos para llevar o para una mesa.', [
        ['Pedido para llevar', 'Es la opción que aparece al abrir **Vender**.', ['Deja elegido **Para llevar**.', 'Toca los productos. Cada toque agrega uno más.', $w('cobrar', 'Toca **Cobrar** si paga de una vez, o **Dejar abierto** si pagará al recoger.'), $no('cobrar', 'Toca **Enviar pedido**. Caja lo cobra después.'), 'Al dejarlo abierto puedes escribir a nombre de quién es. Se verá en **Mesas**, en la parte de pedidos sin mesa.'], ['En el celular, toca la barra de abajo para ver el pedido completo.']],
        ['Pedido para comer aquí', '', ['Toca **Comer aquí** y elige la mesa.', 'Si está **libre**, escribe el nombre del cliente si quieres y elige cómo será la cuenta.', 'Si está **ocupada**, confirma y los productos se agregan a la cuenta que ya tiene.', 'Toca los productos y luego **Enviar pedido**.']],
        ['Encontrar un producto', '', ['Escribe el nombre o el código en el buscador.', 'O toca una categoría. Las que no caben están en **Ver más**.', 'Si el producto tiene tamaños o presentaciones, se abre una ventana para elegir.'], ['Los productos que controlan existencia muestran cuántos quedan. Si dice **Agotado**, no se puede vender.']],
        ['Cambiar cantidad o agregar una nota', 'Mientras el producto dice **Sin enviar**.', ['Toca el producto dentro del pedido.', 'Cambia la cantidad con **+** y **−**.', 'Escribe una **nota para cocina**, por ejemplo "sin azúcar".', 'Toca **Listo**, o **Quitar** para sacarlo.']],
        ['Para la mesa o para llevar', 'En una misma mesa puede haber productos para comer ahí y otros para llevar.', ['Antes de tocar el producto, elige **Para la mesa** o **Para llevar**.', 'Si te equivocaste, toca el producto en el pedido y cámbialo.'], ['Cocina y el ticket muestran cuáles son para llevar.', 'Después de enviar, vuelve solo a **Para la mesa**.']],
        ['Descartar una venta', 'Si el cliente ya no quiere nada y no ha pagado.', ['Toca **Descartar venta**, debajo del total, y confirma.', 'También se borra sola si quitas todos los productos.'], ['Solo funciona en ventas sin mesa. En una mesa se usa **Liberar mesa**.', 'Si sales sin enviar, el sistema pregunta antes. Si recargas la página, lo que llevabas sigue ahí.']],
    ]);
    $add('mesas', 'Mesas', 'mesa', url('mesas'), 'El plano muestra todas las mesas y cómo están en este momento.', [
        ['Entender el plano', '', ['**Blanca:** está libre.', '**De color:** está ocupada. Muestra cuánto debe y hace cuánto se abrió.', 'Las **sillas de color** indican cuántas personas hay.', 'Una etiqueta amarilla pide atención: **por confirmar**, **Voucher** o **Servir**.'], ['Se actualiza solo cada pocos segundos.', 'Si hay secciones, como Salón o Terraza, tócalas arriba para ver solo esas mesas.']],
        ['Abrir una mesa', '', ['Toca una mesa libre.', 'Escribe el nombre del cliente si quieres.', 'Elige **Una sola cuenta** o **Cuentas separadas** y toca **Empezar pedido**.'], ['Si cancelas, la mesa sigue libre.']],
        ['Una sola cuenta o separadas', '**Una sola cuenta:** una persona paga todo. **Cuentas separadas:** cada quien paga lo que pidió.', ['En **Cuentas separadas**, indica cuántas personas son y escribe sus nombres.', 'Antes de agregar un producto, toca el cuadro de la persona. Arriba dice a quién se le cobrará.', 'Toca **Compartir** para dividir un producto entre todos.', 'Para cambiar después, toca **Separar cuentas** o **Cambiar**.'], ['Cada cuadro muestra lo que esa persona debe.', 'Si dejas un nombre vacío queda como "Persona 2".']],
        ['Agregar o quitar personas', '', ['Para agregar, toca **+ Persona**.', 'Para quitar, toca **Cambiar** y luego el basurero junto a su nombre.'], ['No se puede quitar a alguien con productos o pagos. Primero pasa sus productos a otra persona.']],
        ['Aceptar pedidos del QR', 'Lo que piden los clientes desde su celular espera tu confirmación.', ['Abre la mesa con la etiqueta **por confirmar**.', 'Revisa el pedido y toca **Aceptar todo**. En ese momento pasa a cocina.', 'Si no es correcto, toca **Rechazar**.'], ['Si el negocio activó la aceptación automática, pasan directo a cocina.']],
        ['Cambiar o quitar un producto ya enviado', '', ['Abre la mesa y toca el producto.', 'Si hay varios iguales, en **Aplicar a** elige cuántos vas a cambiar.', 'Elige a quién se le cobra, o toca **Quitar del pedido**.'], [$no('cobrar', 'Si ya se preparó o se entregó, solo caja puede quitarlo.'), 'Al quitarlo, la existencia regresa.']],
        ['Marcar como servido', '', ['Cuando cocina termina, la mesa muestra **Servir**.', 'Entrega el pedido, abre la mesa y toca **Servido**.']],
        ['Cambiar de mesa o unir dos', '', ['Abre la mesa y toca los **tres puntos**.', 'Elige **Cambiar o unir mesa** y toca la mesa de destino.'], ['Si la de destino está ocupada, las dos cuentas se unen en una.']],
        ['Poner cliente en la cuenta', 'Para que su nombre y NIT salgan en el ticket.', ['Abre el pedido y toca los **tres puntos**, luego **Cliente**.', 'Búscalo por nombre, NIT o teléfono, o escribe uno nuevo.']],
        ['Imprimir la cuenta', '', ['Toca el ícono de **impresora** en el pedido para la cuenta completa.', 'Para la de una sola persona, toca los **tres puntos**, **Personas y cuentas**, y la impresora junto a su nombre.'], ['El ticket no es una factura.']],
        ['Liberar una mesa', 'Si los clientes se arrepienten o hay que cancelar.', ['Abre la mesa y toca **Liberar mesa**.', 'Si no hay productos enviados, solo confirma.', $w('cobrar', 'Si ya hay productos, elige o escribe el motivo.'), $no('cobrar', 'Si ya hay productos enviados, pide a caja que la libere.')], [$w('cobrar', 'Se anula el consumo, sale de cocina y la existencia regresa. Si ya habían pagado algo, avisa cuánto devolver.')]],
        ['Lo que ve el cliente en su celular', 'Para que puedas ayudarle.', ['Escanea el **QR** de su mesa y escribe su nombre.', 'La primera persona elige si es una sola cuenta o separadas. Los demás tocan su nombre en la lista o escriben el suyo.', 'Elige del menú, toca **Ver pedido** y luego **Enviar pedido**.', 'En **Cuenta** ve lo que pidió cada uno y cuánto le toca.', 'Desde ahí puede **pedir la cuenta**. Con **Mesero** pide que alguien se acerque.'], [$B['qr_voucher'] && $B['bank_info'] ? 'También puede pagar con transferencia y enviar la foto del voucher.' : null]],
    ]);
    }

    if ($has('cobrar')) $add('cobrar', 'Cobrar', 'cash', '', 'Registrar pagos de una venta o de una mesa.', [
        ['Cobrar una cuenta', '', ['Abre el pedido y toca **Cobrar**.', 'Elige cómo se paga: **Todo**, **Por persona**, **Partes iguales** u **Otro monto**.', 'Elige la forma: **Efectivo**, **Tarjeta**, **Transferencia** u **Otro**.', 'Agrega la propina si hay.' . ($tip ? " El botón **Sugerir $tip%** la calcula." : ''), 'En efectivo, escribe cuánto recibes y verás el **cambio**.', 'Toca **Registrar pago**.'], ['Al pagarse todo, la cuenta se cierra, la mesa queda libre y el pedido sale de cocina.', 'Con tarjeta o transferencia puedes anotar el número y adjuntar la foto del voucher.']],
        ['Cobrar por separado', '', ['En **Por persona**, toca el nombre. Sale lo que debe, con su parte de lo compartido.', 'Registra su pago. El sistema pasa al siguiente que falta.', 'En **Partes iguales**, indica entre cuántos se divide.']],
        ['Recibir un anticipo', '', ['En **Cobrar**, elige **Otro monto** y escribe la cantidad.', 'Registra el pago. La cuenta sigue abierta y muestra cuánto **falta**.']],
        ['Descuentos', '', ['En **Cobrar**, toca **Descuento**.', 'Escribe un **porcentaje** o un **monto** y toca **Aplicar**.', 'Para quitarlo, toca la **X** junto a la línea.'], ['Se aplica a toda la cuenta y se reparte según lo que consumió cada quien.', 'Con 100% puedes cerrar la cuenta sin cobro, como cortesía.', 'No se puede bajar el total por debajo de lo ya pagado.']],
        ['Otros cargos', 'Empaque, domicilio, servicio, recargo por tarjeta.', ['En **Cobrar**, toca **Otro cargo**.', 'Escribe el concepto o toca uno sugerido.', 'Pon el monto o porcentaje y toca **Aplicar**. Puedes agregar varios.']],
        ['Revisar vouchers de clientes', 'Cuando pagan por transferencia desde su celular.', ['Abre la mesa con la etiqueta **Voucher**.', 'Toca **Ver** y confirma en el banco que el dinero llegó.', 'Toca **Aprobar** o **Rechazar**.'], ['No apruebes solo por la foto. Verifica el depósito.', 'Mientras haya un voucher sin revisar, no se puede cerrar la cuenta.']],
        ['Anular un pedido con pagos', 'Si ya pagaron una parte y hay que cancelar.', ['Abre el pedido, toca los **tres puntos** y elige **Anular pedido** o **Liberar mesa**.', 'Elige el motivo y confirma.', 'Devuelve el dinero que indica el aviso.']],
        ['Imprimir el ticket', '', ['Al terminar de cobrar, toca **Ticket**.', $w('ventas', 'Para reimprimirlo, abre **Ventas**, toca la venta y luego **Ticket**.')]],
    ]);

    if ($has('libre')) $add('libre', 'Venta libre', 'edit', url('libre'), 'Para vender algo que no está en tus productos, como un pastel personalizado o un evento.', [
        ['Registrar una venta libre', '', ['Abre **Venta libre** en el menú, o toca ese botón en **Vender**.', 'Si quieres, escribe el cliente o evento.', 'En cada línea escribe qué se vende, la cantidad, el precio y el costo.', 'Usa **Agregar línea** si hay más de una cosa.', 'Toca **Agregar al pedido** y luego ' . ($has('cobrar') ? '**Cobrar**.' : '**Enviar pedido**.')], ['No se agrega a los productos ni mueve inventario.', 'Sin costo, todo el precio cuenta como ganancia.', 'Si ya registraste esos ingredientes como gasto, no los pongas otra vez como costo.', 'Puedes mezclarla con productos normales en la misma cuenta.']],
    ]);

    if ($owner) $add('eventos', 'Eventos', 'cal', url('eventos'), 'Pedidos para una fecha: bodas, cumpleaños, pasteles por encargo. Solo los ve el propietario.', [
        ['Programar un evento', '', ['Abre **Eventos** y toca **Nuevo evento**.', 'Escribe el nombre, la fecha, la hora, el cliente y cómo se entrega.', 'En **Indicaciones para preparar** pon lo que cocina debe saber. Lo que va en **Notas privadas** solo lo ves tú.', 'Si quieres, sube una **foto de referencia**.', 'Toca **Crear y agregar productos**.'], ['Si el cliente es nuevo, se guarda en **Clientes**.']],
        ['Agregar lo que lleva', '', ['Toca productos de tu catálogo, usa **Venta libre** para escribir algo especial, o mezcla los dos.', 'Toca **Guardar**.', 'Para cambiarlo después, abre el evento y toca **Cambiar productos**.', 'El descuento y otros cargos, como el domicilio, están en los **tres puntos** y al cobrar.'], ['Mientras está programado no se descuenta existencia. Si no te alcanza, el evento te lo avisa.', 'La existencia no queda apartada: si vendes ese producto antes, se descuenta normal.']],
        ['Recibir anticipos y pagos', '', ['Abre el evento y toca **Registrar pago**.', 'Escribe el monto en **Anticipo o abono**, o elige **Todo**.', 'Toca el botón de **Registrar pago**. Después puedes imprimir el **Comprobante**.'], ['El evento muestra siempre el total, lo cobrado y lo que falta.', 'El dinero entra a la caja abierta ese día. La venta cuenta en tus ganancias cuando el evento está entregado y pagado.', 'Si te equivocas, toca el **basurero** junto al pago. Si ya cerraste esa caja, se registra como devolución en la de hoy.']],
        ['Fechas de pago', 'Para cobrar en partes y que el sistema te recuerde.', ['En **Pagos**, toca **Agregar fecha de pago**.', 'Elige la fecha y el monto. Puedes poner varias.'], ['Lo que no tenga fecha se cobra el día del evento.', 'Los abonos cubren primero la fecha más antigua.']],
        ['Recordatorios', 'Llegan a la campanita y, si las activaste, como notificación. Solo a ti.', ['Un día antes de cada pago, ese día y si se atrasa.', 'Antes del evento, según lo que elegiste en **Recordarme**, y el mismo día.', 'Si pasó la fecha y no lo marcaste como entregado.', 'Cada semana, si lo entregaste y todavía te deben.'], ['Salen entre las 7 de la mañana y las 9 de la noche, mientras alguien tenga el sistema abierto o al abrirlo.']],
        ['Escribirle al cliente', '', ['En **Datos**, toca **Enviar detalle por WhatsApp** o **Recordar pago por WhatsApp**.', 'Se abre WhatsApp con el mensaje escrito. Revísalo y envíalo.'], ['El recordatorio incluye tu cuenta bancaria si la pusiste en **Mi negocio**.']],
        ['Enviar a cocina', '', ['El día que toque prepararlo, abre el evento y toca **Enviar a cocina**.', 'Cocina ve los productos, la fecha de entrega, las indicaciones y la foto. No ve precios.'], ['En ese momento se descuenta la existencia.', 'Cuando cocina termina, te llega un aviso.']],
        ['Entregar', '', ['Abre el evento y toca **Marcar como entregado**.', 'Si está pagado, la cuenta se cierra. Si falta dinero, queda en **Por cobrar** hasta que pague.']],
        ['Cancelar', '', ['Abre el evento y toca **Cancelar evento**.', 'Si ya había pagado, elige si se lo devuelves o te quedas con el anticipo.'], ['Si te lo quedas, cuenta como venta de ese día.']],
        ['Ver el calendario', '', ['Toca **Calendario** y usa las flechas para cambiar de mes.', 'Toca un día para ver sus eventos.']],
    ]);

    if ($has('cocina')) $add('cocina', 'Cocina', 'chef', url('cocina'), 'La pantalla de lo que hay que preparar. Lo más antiguo sale primero.', [
        ['Preparar pedidos', '', ['Cada cuadro es un pedido, con su mesa o nombre y los minutos que lleva.', 'Toca un producto para marcarlo **Preparando**. Tócalo otra vez para **Listo**.', 'O toca **Todo listo** para terminar el cuadro completo.', 'Cuando se lo lleven, toca **Entregado** y desaparece.'], ['Las **notas** salen en rojo debajo del producto.', 'El encabezado se pone rojo después de 20 minutos.', 'Al marcar listo, se avisa a quienes atienden mesas.']],
        ['Por qué aparece o desaparece algo', '', [], ['Solo salen los productos que tienen activado **Enviar a cocina**.', 'Si la cuenta se cobra completa, el pedido desaparece aunque no se haya marcado.', 'Si se cancela, también desaparece.']],
    ]);

    if ($has('ventas')) $add('ventas', 'Ventas', 'receipt', url('ventas'), $owner ? 'El historial de todas las ventas.' : 'Las ventas de hoy. El historial de otros días solo lo ve el propietario.', [
        ['Consultar ventas', '', [$owner ? 'Elige **Hoy**, **7 días**, **Este mes** u **Otras fechas**.' : null, 'Arriba ves lo vendido, cuántas ventas hay, el promedio y las propinas.', 'Busca por número o por cliente.', 'Con **Filtrar** ves solo las cobradas, abiertas o anuladas.', 'Toca una venta para ver el detalle o imprimir su ticket.'], [$owner ? null : 'El día cambia a medianoche.']],
        $has('anular') ? ['Anular una venta cobrada', '', ['Abre la venta y toca los **tres puntos**.', 'Elige **Anular venta**, indica el motivo y confirma.', 'Devuelve el dinero al cliente.'], ['La venta sale de los reportes y la existencia regresa.', $owner ? null : 'Solo puedes anular ventas de hoy.', 'No se puede deshacer.']] : null,
    ]);

    if ($has('caja')) $add('caja', 'Caja', 'cash', url('caja'), 'Controla el efectivo de cada turno.', [
        ['Abrir caja', 'Al empezar el turno.', ['Cuenta el efectivo con el que empiezas.', 'Toca **Abrir caja** y escribe la cantidad.'], ['Si la caja está cerrada se puede cobrar, pero esos pagos no entran en ningún corte.']],
        ['Durante el turno', '', ['**Efectivo que debe haber** suma el fondo y lo cobrado en efectivo con propinas, y resta los gastos pagados de la caja.', 'También ves lo cobrado con tarjeta y transferencia.']],
        ['Cerrar caja', 'Al terminar el turno.', ['Cuenta el efectivo.', 'Toca **Cerrar caja** y escribe lo contado.', 'El sistema dice si cuadró, si sobra o si falta.'], ['Usa las notas para explicar una diferencia.', 'Los cierres anteriores quedan en la misma pantalla.']],
    ]);

    if ($has('gastos')) $add('gastos', 'Gastos', 'out', url('gastos'), 'Lo que el negocio paga: alquiler, luz, sueldos, insumos.', [
        ['Registrar un gasto', '', ['Toca **Nuevo gasto**.', 'Elige o escribe la categoría, el monto, la fecha y la forma de pago.', 'Si lo pagaste con dinero de la caja, activa **Salió del efectivo de la caja**.', 'Adjunta la foto de la factura si la tienes y toca **Guardar gasto**.'], ['La mercadería para vender va en **Compras**, no aquí. Si la pones en los dos, se resta doble.', $owner ? 'Para eliminar uno, toca el basurero. No se puede si es de una caja ya cerrada.' : 'Solo el propietario puede eliminar gastos.']],
    ]);

    if ($has('clientes')) $add('clientes', 'Clientes', 'users', url('clientes'), 'Guarda a quienes te compran y ve cuánto han comprado.', [
        ['Agregar o editar', '', ['Toca **Nuevo cliente** y escribe al menos el nombre.', 'Para cambiar sus datos, toca el **lápiz**.', 'Para eliminarlo, toca el **basurero**. Sus compras se conservan.']],
        $ped ? ['Usarlo en una venta', '', ['En el pedido, toca los **tres puntos** y luego **Cliente**.', 'Elígelo de la lista. Su nombre y NIT salen en el ticket.']] : null,
    ]);

    if ($has('productos')) $add('productos', 'Productos', 'box', url('productos'), 'Todo lo que vendes, con precios, costos y existencias.', [
        ['Crear un producto o servicio', '', ['Toca **Nuevo producto**.', 'Sube la **foto**, elige si es producto o servicio, y su categoría.', 'Escribe el nombre, el **precio de venta** y el **costo**.', 'Activa lo que corresponda: controlar existencias, mostrar en el menú QR, enviar a cocina, disponible.', 'Toca **Guardar producto**.'], ['El costo es lo que hace real tu ganancia. Con las compras se actualiza solo.', 'Las fotos horizontales con el producto al centro se ven mejor.']],
        ['Variantes: tamaños o presentaciones', 'Por ejemplo, café de 12 onz y de 16 onz.', ['En el producto, toca **Agregar variante**.', 'Escribe el nombre, precio y costo de cada una.', 'Al vender, el sistema pide elegir cuál.'], ['Si el producto controla existencias, en **Unidades** indica cuánto resta cada una. Un pastel entero de 8 porciones resta 8.', 'Cambiar un precio no altera ventas anteriores.']],
        ['Controlar existencias', '', ['Activa **Controlar existencias** y escribe cuántos hay y con cuántos quieres que te avise.', 'Se descuenta al vender y se suma al comprar.', 'Para corregir la cantidad, toca las **flechas** en la lista y escribe lo que hay de verdad.', 'El ícono de **nota** muestra todos los movimientos.'], ['Usa el ajuste para mermas o producto vencido, y anota el motivo.']],
        ['Marcar agotado', 'Para dejar de venderlo por un rato sin borrarlo.', ['Toca el ícono de **prohibido** en la lista.', 'Para volver a venderlo, toca el **check**.'], ['También se marca agotado en el menú QR.']],
        ['Categorías', 'Ordenan tu menú y la pantalla de venta.', ['Toca **Categorías**. En el celular es el ícono de nota, arriba.', 'Crea o edita con nombre, emoji y orden.'], ['Si eliminas una, sus productos no se borran; quedan sin categoría.']],
        ['Ver lo que está por agotarse', '', ['Toca **Filtrar** y elige **Existencia baja**.', $w('compras', 'Al hacer una compra, esos productos salen primero.')]],
        ['Editar o eliminar', '', ['Toca el **lápiz** para editar, incluida la foto.', 'Toca el **basurero** para eliminar. Las ventas anteriores se conservan.']],
    ]);

    if ($has('proveedores')) $add('proveedores', 'Proveedores', 'truck', url('proveedores'), 'A quién le compras y qué te vende cada uno.', [
        ['Agregar o editar', '', ['Toca **Nuevo proveedor** y escribe sus datos.', 'La lista muestra cuánto le has comprado.']],
        ['Asociar sus productos', 'Es necesario para poder comprarle: en una compra solo salen los suyos.', ['Toca el ícono de **caja** junto al proveedor.', 'En **Sin proveedor**, toca los productos que te vende.', 'Toca **Guardar**.'], ['Cada producto tiene un solo proveedor. Si marcas uno que ya es de otro, te dice de quién es antes de cambiarlo.', $w('productos', 'También puedes elegirlo al editar el producto.')]],
    ]);

    if ($has('compras')) $add('compras', 'Compras', 'bag', url('compras'), 'La mercadería que entra. Suma existencias y actualiza costos.', [
        ['Registrar una compra', '', ['Toca **Nueva compra** y elige el **proveedor**. Salen solo sus productos.', 'Toca los que compraste, o usa **Agregar los que faltan** para los que están por agotarse.', 'En cada uno escribe la cantidad y el costo por unidad.', 'Elige la forma de pago y si queda **Pagada** o **Por pagar (crédito)**.', 'Adjunta la factura si la tienes y toca **Guardar compra**.'], ['Con **Sin proveedor** puedes buscar cualquier producto, para compras sueltas.', 'El costo de cada producto se vuelve el promedio entre lo que había y lo que entró.']],
        ['Compras a crédito', '', ['Las que dicen **Por pagar** siguen en la lista aunque cambies las fechas.', 'Cuando la pagues, toca el **check**.'], ['Arriba ves cuánto debes en total.']],
        ['Anular una compra', '', ['Toca el **basurero** y confirma.'], ['Se descuenta la existencia que había sumado. El costo promedio no cambia; revísalo si fue un error.']],
    ]);

    if ($has('reportes')) $add('reportes', 'Inicio y reportes', 'chart', url('reportes'), 'Cómo va el negocio.', [
        ['Pantalla de inicio', '', ['Muestra lo vendido hoy, lo que hay en mesas y la ganancia del mes.', 'También las ventas de los últimos 30 días, lo más vendido y lo que está por agotarse.'], ['Toca una barra de la gráfica para ver su valor.']],
        ['Entender la ganancia', '**Ganancia neta = ventas − costo de lo vendido − gastos.**', [], ['Las compras no se restan aquí. Su costo se cuenta cuando vendes cada producto.', 'Las propinas no son ganancia.', 'Los otros cargos y las ventas libres ya están dentro de las ventas.', 'Si un producto no tiene costo, su ganancia sale más alta de lo real.']],
        ['Ver un reporte', '', ['Elige el reporte. Con **Ver más** salen todos: productos, formas de pago, horas, inventario, clientes, mesas, personal, compras, anuladas y otros.', 'Elige las fechas.', 'Usa **Descargar** para abrirlo en Excel, o **Imprimir**.'], ['Si la lista es larga tiene páginas, pero el total es de todo. Al imprimir salen todas las filas.', '**Anuladas** incluye las ventas descartadas antes de cobrar. Revísalo de vez en cuando.']],
    ]);

    if ($has('configuracion')) $add('negocio', 'Mi negocio', 'gear', url('configuracion'), 'Cómo se ve y cómo funciona tu negocio.', [
        ['Datos, logo y colores', '', ['En **Datos y colores** cambia nombre, teléfono, NIT y dirección. Salen en el ticket.', 'Sube el **logo** y la **portada** del menú QR.', 'Elige una combinación de colores o los tuyos.', 'Define el ancho del ticket, el mensaje final y la propina sugerida.', 'Toca **Guardar cambios**.']],
        ['Crear mesas y secciones', '', ['En **Mesas y QR**, toca **Sección** para crear Salón, Terraza u otras.', 'Toca **Crear mesas**: cuántas, en qué sección, para cuántas personas y la forma.', 'Para cambiar una, toca su **lápiz**.'], ['No se puede eliminar una mesa con cuenta abierta.']],
        ['Descargar los QR', '', ['Toca la flecha de **descargar** en una mesa, o **Descargar todos**.', 'Con **Imprimir QR** salen varios por hoja.', 'Pon cada QR en su mesa.'], ['Si alguien usa mal un QR, toca **Crear QR nuevo**. El impreso deja de funcionar.', 'El QR lleva la dirección del sitio. Si cambias de dominio, hay que imprimirlos otra vez.']],
        ['Menú QR y pagos', '', ['**Permitir pedidos desde el QR:** si lo apagas, el cliente solo ve el menú.', '**Aceptar pedidos sin confirmar:** van directo a cocina. Apagado evita pedidos falsos.', '**Recibir vouchers de transferencia:** el cliente sube la foto y caja la aprueba.', 'Escribe el mensaje de bienvenida y los datos de tu cuenta bancaria.'], ['Revisa bien la cuenta bancaria: ahí transferirán los clientes.']],
    ]);

    if ($owner) $add('equipo', 'Usuarios, roles y membresía', 'users', url('configuracion', ['r' => 'usuarios']), 'Solo el propietario ve esta parte.', [
        ['Crear roles', 'Un rol es un grupo de funciones, por ejemplo mesero que también cobra.', ['En **Mi negocio**, abre **Roles** y toca **Nuevo rol**.', 'Ponle nombre y activa lo que puede hacer.', 'Toca **Guardar rol**.'], ['Cada persona ve en su menú, y en este manual, solo lo que su rol permite.', 'Cobrar, ventas, anular y venta libre activan también mesas y pedidos.', 'Un rol en uso no se puede borrar.']],
        ['Qué funciones dar con cuidado', '', [], ['**Mi negocio** permite cambiar la cuenta bancaria que ven los clientes.', '**Inicio y reportes** muestra ventas y ganancias de cualquier fecha.', '**Anular ventas cobradas** quita ventas de los reportes.', '**Ventas del día** solo muestra lo de hoy.']],
        ['Crear usuarios', '', ['En **Usuarios**, toca **Nuevo usuario**.', 'Escribe el nombre, elige el rol y pon un usuario para entrar, como maria.caja. No necesita correo.', 'Pon una contraseña de al menos 8 caracteres.'], ['Si alguien deja de trabajar contigo, edítalo y apaga **Activo**. Sus registros se conservan.', 'Da un usuario a cada persona para saber quién hizo qué.']],
        ['Manual para cada rol', '', ['Arriba de este manual, elige un rol para ver lo que lee esa persona.', 'Toca **Imprimir** para guardarlo en PDF o en papel.'], ['Si cambias las funciones de un rol, su manual cambia solo.']],
        ['Pagar la membresía', '', ['En **Membresía** ves el monto, la fecha de vencimiento y dónde pagar.', 'Toca **Enviar voucher** y adjunta la foto.', 'Cuando se apruebe, la fecha se extiende.'], ['Si vence, el sistema y el menú QR se pausan, pero tus datos no se pierden.']],
    ]);

    $faq = [
        ['No veo una opción que otra persona sí tiene', $owner ? 'Depende del rol de cada quien. Puedes cambiarlo en **Mi negocio**, **Roles**.' : 'Depende de tu rol. Pide al propietario que active esa función.', []],
        ['Algo no se actualizó o se ve raro', 'Recarga la página. Si estabas tomando un pedido, lo que llevabas sin enviar se conserva.', []],
        ['Dice "Sin conexión"', 'Revisa tu internet y vuelve a intentar. Antes de repetir un cobro, abre el pedido y confirma que no se haya registrado.', []],
        ['No escucho los avisos', 'Toca la pantalla una vez, sube el volumen y usa **Probar sonido** en la campanita.', []],
        $ped ? ['El cliente dice que no puede pedir desde el QR', 'Puede que solo esté viendo el menú. En la pestaña **Cuenta** toca **Unirme a la mesa** y escribe su nombre. Si dice que no está disponible, avisa al propietario.', []] : null,
        $ped ? ['Un producto sale agotado y sí hay', $has('productos') ? 'Corrige la cantidad en **Productos** con las flechas, o revisa que esté disponible.' : 'Avisa a quien maneja el inventario para que corrija la cantidad.', []] : null,
        $has('cobrar') ? ['No me deja cerrar la cuenta', 'Revisa si hay productos del QR por confirmar o un voucher por revisar. Hay que resolverlos primero.', []] : null,
        $has('caja') ? ['La caja no cuadra', 'Revisa si hubo gastos pagados de la caja sin registrar, cobros con la forma de pago equivocada o pagos hechos con la caja cerrada.', []] : null,
    ];
    $add('dudas', 'Dudas frecuentes', 'ask', '', '', $faq);
    return $S;
}
