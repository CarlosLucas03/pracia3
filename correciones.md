# Feedback de la P2 Grupo7.

## Funcionalidades implementadas (4 integrantes)

- [X] Funcionalidad 0: Gestión de Usuarios
- [X] Funcionalidad 1: Gestión de Productos
- [X] Funcionalidad 2: Gestión de Pedidos


## Prototipo del Proyecto

### RESUMEN:
- Se requiere establecer estilos a través de selectores CSS (pedidos-pendientes.php)
- Se sugiere utilizar scripts de apoyo para las vistas (sobre todo en los bucles foreach).
- Se requiere utilizar DTOs para mover información entre capas.
- Se requiere aplicar validaciones a nivel de cliente y servidor (HTML y PHP)
- Se requiere sanear los datos de entrada. Por ejemplo, con filter_var.

#### Despliegue VPS
- No está desplegado en VPS. En local funciona bien. Para la P3 y siguientes entregas es imprescindible el despliegue correcto en el VPS.
#### GitHub
- Número de commits casi homogeneo. Diferencia en número de líneas agregadas y eliminadas.
#### Memoria
- Bastante completa. Falta parte de entregas


### Funcionalidad 0: Gestión de Usuarios
- [X] Registro de usuarios: registro.php
	Se requiere aplicar validaciones a nivel de cliente y servidor (HTML y PHP)
	No permite selecciona o subir imagen.
	Utilizar filtrado de datos (filter_var)

- [X] Login de usuarios: login.php
	Utilizar filtrado de datos (filter_var)

- [X] Actualización de usuarios: editar_perfil.php

- [X] Listado de usuarios (gerente): listar.php
	Se sugiere utilizar script de apoyo para las vistas

- [X] Actualización de usuarios (gerente): cambiar-rol.php/editar.php


### Funcionalidad 1: Gestión de Productos
- [X] Listado de categorias: listarCategorias.php
	Se sugiere utilizar script de apoyo para las vistas

- [X] Creación de categorias: formularioCategoria.php
	No se guarda la imagen de la categoría

- [X] Actualización de categorias: formularioCategoria.php
	No se actualiza la imagen de la categoría

- [X] Eliminación categoria: borrarCategoria.php

- [X] Listado de productos: ListarProductos.php
	se sugiere utilizar script de apoyo para las vistas

- [X] Creación de productos: formularioProducto.php

- [X] Actualización de productos: formularioProducto.php
	
- [X] Eliminación de productos: borrar_productos.php


### Funcionalidad 2: Gestión de Pedidos
Cliente:
- [X] Selección de opción "local/llevar": nuevo-pedido.php

- [X] Selección de productos y cantidades (organizados por categorías, buscador de productos): detalleProducto.php

- [X] Ver detalle del producto: detalleProducto.php

- [X] Ver detalle del pedido completo: carrito.php
	Se sugiere utilizar script de apoyo para las vistas	

- [X] Consultar estado del pedido: pedido_detalle.php

- [X] Seleccionar forma de pago: pago.php

Camarero:
- [X] Consultar pedidos en estado "Recibido": pedidos-pendientes.php
	Se sugiere vistas diferenciadas para estado "Recibido" y "Listo cocina"
	Se sugiere utilizar script de apoyo para las vistas

- [X] Cobrar pedidos en estado "Recibido"

- [X] Consultar pedidos en estado "Listo cocina": pedidos-pendientes.php
	Se sugiere vistas diferenciadas para estado "Recibido" y "Listo cocina"

- [X] Consultar detalles del pedido y pasar a estado "Terminado"

- [X] Consultar pedidos en estado "Terminado" y pasar a estado "Entregado"

Para las próximas entregas revisar:
- [ ] Existe una separación clara entre scripts de vista y scripts de lógica.
- [ ] La solución utiliza orientación a objetos al menos para las clases de entidad de la aplicación.
- [ ] Las clases de entidad se encargan de la gestión de acceso a la base de datos (o bien se aplica otro patrón más avanzado como el DAO)

Errores comunes encontrados:
- [ ] No se liberan recursos $rs->free() cuando se lanza una consulta SELECT.
- [ ] Las operaciones de base de datos no escapan ($conn->real_escape_string()) los parámetros del usuario.
- [ ] Las operaciones de base de datos no utilizan sentencias preparadas
- [ ] No se utiliza HTTP POST cuando la operación modifica el estado del servidor.
- [ ] Los datos que provienen del usuario no se validan adecuadamente (en el lado del cliente (HTML) y en el lado del servidor (PHP)).
- [ ] Los datos que provienen del usuario no se escapan adecuadamente (por ejemplom con FilterInput)
- [ ] Las clases de entidad (e.g. Usuario, Mensaje, etc.) generan HTML. Las clases de entidad no deben de tener esa responsabilidad.
- [ ] Las operaciones de BD devuelven arrays cuyo contenido son directamente las filas que se obtienen de la base de datos y no instancias de la clase correspondiente.

### Mantener
- Manten el diseño CSS en cuanto a colores y formatos