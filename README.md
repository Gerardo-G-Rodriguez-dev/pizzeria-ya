# Pizzería Ya

Sistema web de una pizzería del Centro Histórico de San Luis Potosí, México. Es un solo proyecto Laravel con una base de datos compartida y tres partes:

* **Página comercial** (`/`): menú, promociones, reseñas, ubicación con mapa, armado de pizza en 6 pasos, carrito, pedido y seguimiento del pedido con cancelación.
* **Panel administrativo** (`/admin`): Dashboard por rol, Pedidos, Menú, Inventario, Personal, Quejas, Incidencias, Reportes, Configuración y exportación a PDF y Excel.
* **API REST** (`/api/v1`): catálogo del armador y cálculo de precios.

**Objetivo.** Que los clientes armen y pidan su pizza desde casa y que el personal opere el negocio (pedidos, menú, inventario por sucursal, personal, quejas y reportes) con permisos distintos según su rol.

## Tecnologías

* Laravel 13 (PHP 8.3 o superior), Blade y Eloquent
* SQLite (puede cambiarse a MySQL o PostgreSQL desde el `.env`)
* Bootstrap 5 personalizado con Sass y Bootstrap Icons
* jQuery y JavaScript en módulos (ES modules)
* Vite como empaquetador
* Leaflet con OpenStreetMap (mapa de sucursales)
* Laravel DomPDF (`barryvdh/laravel-dompdf`) y Laravel Excel (`maatwebsite/excel`) para exportar
* PHPUnit (pruebas) y Laravel Pint (formato)

## Requisitos

* PHP 8.3 o superior con las extensiones `gd`, `zip`, `mbstring`, `dom`, `fileinfo`, `iconv`, `libxml`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, `ctype` y `pdo_sqlite`
* Composer
* Node.js 18 o superior y npm
* Git

Para revisar las extensiones: `php -m`.

## Instalación paso a paso

1. Descarga el proyecto:

```bash
git clone https://github.com/Gerardo-G-Rodriguez-dev/pizzeria-ya.git
cd pizzeria-ya
```

2. Instala las dependencias:

```bash
composer install
npm install
```

3. Crea el archivo de entorno y la clave de la aplicación:

```bash
copy .env.example .env
php artisan key:generate
```

En Mac o Linux usa `cp .env.example .env`.

4. Abre `.env` y define `ADMIN_PASSWORD` con la contraseña que usarán todas las cuentas de ejemplo (mínimo 8 caracteres). Si tiene espacios o `#`, ponla entre comillas.

5. Crea la base de datos con datos de ejemplo:

```bash
php artisan migrate:fresh --seed
```

Si el archivo `database/database.sqlite` no existe, Artisan ofrece crearlo. También se puede crear vacío antes: `New-Item database\database.sqlite -ItemType File`.

## Variables de entorno

| Variable | Valor | Para qué sirve |
|---|---|---|
| `APP_NAME` | `"Pizzería Ya"` | Nombre de la aplicación |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | Entorno de desarrollo. En producción: `production` y `false` |
| `APP_KEY` | se genera con `key:generate` | Cifrado de sesiones y cookies |
| `APP_URL` | `http://localhost:8000` | URL base |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `es` | Idioma y fechas |
| `DB_CONNECTION` | `sqlite` | Base de datos. Para MySQL se definen también `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` |
| `SESSION_DRIVER` | `database` | Las sesiones se guardan en la tabla `sessions` |
| `SESSION_LIFETIME` | `120` | Minutos de vida de la sesión |
| `CACHE_STORE` | `file` | La caché usa archivos |
| `ADMIN_PASSWORD` | la que elijas | Contraseña de las cuentas creadas por `UsuarioSeeder` |

## Migraciones, seeders y factories

```bash
php artisan migrate                         # crea las tablas que falten
php artisan migrate:fresh --seed            # borra todo, crea las tablas y carga datos de ejemplo
php artisan db:seed                         # ejecuta todos los seeders
php artisan db:seed --class=UsuarioSeeder   # ejecuta uno solo
```

`migrate:fresh` borra todos los datos. Los seeders de Personal, Quejas y Pedidos duplican registros si se repiten sobre una base con datos, por eso se usa `migrate:fresh --seed`.

**Seeders** (`database/seeders/`), en este orden: `SucursalSeeder` (3 sucursales), `UsuarioSeeder` (11 cuentas), `InventarioSeeder` (29 productos con existencias por sucursal), `CatalogoSeeder` (tamaños, masas, quesos, ingredientes, 5 pizzas y artículos), `EmpleadoSeeder`, `PedidoSeeder` (30 pedidos creados con los mismos servicios que usa el checkout) y `QuejaSeeder`.

**Factories** (`database/factories/`): `User`, `Sucursal`, `Pizza`, `Producto`, `Empleado`, `Pedido` y `Queja`, con estados como `deshabilitada()`, `inactivo()`, `recoger()`, `cancelado()`, `enSeguimiento()` y `resuelta()`. Los seeders de Personal y Quejas las usan, y las pruebas también. Para generar datos extra:

```bash
php artisan tinker
```

```php
App\Models\Pedido::factory()->count(5)->create();
App\Models\Empleado::factory()->count(3)->inactivo()->create();
```

## Cómo ejecutarlo

1. En una terminal:

```bash
npm run dev
```

2. En otra terminal, dentro de la misma carpeta:

```bash
php artisan serve
```

3. Abrir en el navegador:

* Página comercial: http://localhost:8000
* Panel administrativo: http://localhost:8000/admin/ingresar
* API: http://localhost:8000/api/v1/pizzas

Las dos terminales deben quedar abiertas mientras se usa el sistema. Una versión compilada se genera con `npm run build` (la carpeta `public/build` se borra al volver a `npm run dev`).

**Varias sesiones a la vez.** Un navegador guarda una sola sesión por sitio. Para probar dos usuarios al mismo tiempo se abre una cuenta en `http://localhost:8000` y otra en `http://127.0.0.1:8000`, o se usa una ventana de incógnito.

## Usuarios de prueba

Todas las cuentas usan la contraseña definida en `ADMIN_PASSWORD`. Las crea `UsuarioSeeder`.

| Rol | Cuentas | Sucursal | Acceso |
|---|---|---|---|
| Administrador | `admin@correo.com` | todas | Todo, con selector de sucursal |
| Recursos Humanos | `rh1@`, `rh2@`, `rh3@correo.com` | 1, 2, 3 | Personal de su sucursal y quejas de conducta de su sucursal (solo lectura) |
| Jefe de cocina | `cocina1@`, `cocina2@`, `cocina3@correo.com` | 1, 2, 3 | Pedidos por preparar, marca «En preparación», devuelve inventario de pedidos cancelados, recibe la alarma de cancelación, edita y deshabilita pizzas, e Inventario de su sucursal |
| Caja | `caja1@`, `caja2@`, `caja3@correo.com` | 1, 2, 3 | Pedidos de su sucursal (crear, marcar «En camino» y «Entregado», cancelar) y registro de quejas |
| Atención al cliente | `atencion@correo.com` | todas | Pedidos (lectura y cancelación), Quejas, Incidencias y reporte de quejas |

Recursos Humanos, Jefe de cocina y Caja quedan fijos a su sucursal y no pueden iniciar sesión sin una.

## Estructura de carpetas

```
app/
  Enums/                       Roles, estados, métodos de pago y demás valores fijos
  Exceptions/                  Errores propios (stock insuficiente, pedido o queja inválidos)
  Exports/                     Clases de Laravel Excel
  Http/
    Controllers/               Controladores de la página comercial
      Api/V1/                  Controladores de la API
      Panel/                   Controladores del panel
    Middleware/                VerificarPermiso
    Requests/                  Validación de formularios (FormRequest)
    Resources/                 Respuestas JSON de la API
  Models/                      Modelos Eloquent
  Policies/                    PedidoPolicy, EmpleadoPolicy, QuejaPolicy
  Providers/                   AppServiceProvider (Gates y datos compartidos de vistas)
  Services/                    Lógica de negocio
  Support/                     Formato, Ordenamiento y ComposicionPizza
config/pizzeria.php            Datos fijos del negocio (promociones, reseñas, horarios, niveles)
database/                      Migraciones, factories y seeders
resources/
  js/                          app.js (comercial), admin.js (panel) y módulos
  sass/                        app.scss (comercial) y admin.scss (panel)
  views/
    layouts/                   comercial, panel y panel_base
    components/                Componentes Blade reutilizables
    comercial/ panel/ exportaciones/ parciales/ errors/
routes/                        web.php (comercial), admin.php (panel, /admin) y api.php (/api/v1)
tests/                         Pruebas automáticas
```

## Cómo está organizado el código

Una petición recorre: ruta → middleware → `FormRequest` (validación) → controlador → servicio → modelos → vista. Los controladores no calculan nada: llaman a los servicios. Por eso el checkout de la página, el seeder de pedidos, las pruebas y la pantalla "+ Agregar pedido" comparten las mismas reglas.

**Servicios principales** (`app/Services/`):

| Servicio | Responsabilidad |
|---|---|
| `CalculadoraPrecios` | Única fuente de precios, envío y pedido mínimo |
| `ServicioRecetas` | Cuánto inventario consume un pedido |
| `ServicioInventario` | Descuentos, devoluciones, mermas, entradas y ajustes, con bloqueo de filas |
| `DisponibilidadMenu` | Qué pizzas y artículos se pueden ofrecer según el stock |
| `AsignadorSucursal` | Elige la sucursal con stock y menos pedidos pendientes |
| `ServicioPedidos` | Crea el pedido en una transacción y cambia su estado |
| `ServicioCancelaciones` | Cancelación por cliente, personal o contingencia, y registro de merma pendiente |
| `ServicioCarrito` | Carrito en sesión |
| `ServicioQuejas` | Registro, notas y estados de las quejas |
| `ServicioReportes` y `ServicioExportaciones` | Cálculo de reportes y datos para PDF y Excel |
| `ServicioConfiguracion` y `ServicioPausas` | Ajustes del negocio y pausa por contingencia |
| `ServicioTablero`, `FiltroSucursal` y `ArmadorPedidoManual` | Dashboards, sucursal activa del panel y formulario "+ Agregar pedido" |

**Módulos del panel:**

| Módulo | Controlador | Operaciones |
|---|---|---|
| Acceso | `SesionPanelController` | Inicio y cierre de sesión |
| Dashboard | `TableroPanelController` | Un resumen distinto por rol |
| Pedidos | `PedidoPanelController` | Lista, detalle, crear, cambiar estado, cancelar y devolver inventario |
| Menú | `MenuPanelController` | CRUD de pizzas, habilitar y deshabilitar |
| Inventario | `InventarioPanelController` | CRUD de productos y movimientos (entrada, merma, ajuste) |
| Personal | `PersonalPanelController` | CRUD de empleados |
| Quejas | `QuejaPanelController` | Registro, notas y estados |
| Incidencias | `IncidenciaPanelController` | Cancelaciones y pausas por contingencia |
| Reportes | `ReportePanelController` | Reporte general y de quejas |
| Configuración | `ConfiguracionPanelController` | Envío, pedido mínimo y pausa de pedidos |
| Exportación | `ExportacionPanelController` | PDF y Excel de cada pantalla |

## Base de datos y relaciones

```mermaid
erDiagram
    SUCURSALES ||--o{ PEDIDOS : recibe
    SUCURSALES ||--o{ EXISTENCIAS : guarda
    SUCURSALES ||--o{ EMPLEADOS : emplea
    SUCURSALES ||--o{ USERS : "fija a"
    PRODUCTOS ||--o{ EXISTENCIAS : tiene
    PRODUCTOS ||--o{ MOVIMIENTOS_INVENTARIO : registra
    PEDIDOS ||--o{ MOVIMIENTOS_INVENTARIO : genera
    PEDIDOS ||--o{ PEDIDO_DETALLES : contiene
    PEDIDOS ||--o{ HISTORIAL_PEDIDOS : historial
    PEDIDOS ||--o{ QUEJAS : origina
    PEDIDO_DETALLES ||--o{ PEDIDO_DETALLE_INGREDIENTES : composicion
    PIZZAS }o--o{ INGREDIENTES : "receta (pizza_ingrediente)"
    CATEGORIAS_MENU ||--o{ ARTICULOS : agrupa
    QUEJAS ||--o{ NOTAS_QUEJA : seguimiento
    USERS ||--o{ HISTORIAL_PEDIDOS : cambia
    USERS ||--o{ PAUSAS_CONTINGENCIA : pausa
```

| Grupo | Tablas |
|---|---|
| Acceso | `users` (nombre, email, password, `rol`, `sucursal_id`), `sessions`, `password_reset_tokens` |
| Negocio | `sucursales`, `empleados`, `ajustes` (configuración clave-valor) |
| Catálogo | `pizzas`, `ingredientes`, `pizza_ingrediente`, `tamanos`, `masas`, `quesos`, `categorias_menu`, `articulos` |
| Inventario | `productos`, `existencias` (producto por sucursal), `insumos_base`, `movimientos_inventario` |
| Pedidos | `pedidos` (incluye `merma_pendiente`), `pedido_detalles`, `pedido_detalle_ingredientes`, `historial_pedidos` |
| Atención | `quejas`, `notas_queja`, `pausas_contingencia` |

**Relaciones Eloquent importantes:**

* `Sucursal` tiene muchos `Existencia`, `Pedido` y `Empleado`. `User` pertenece a una `Sucursal` (nula para Administrador y Atención).
* `Pizza` e `Ingrediente` se relacionan muchos a muchos con la tabla `pizza_ingrediente` (la receta).
* `Ingrediente`, `Masa`, `Queso`, `Articulo` y `Tamano` (su caja) apuntan a un `Producto` del inventario, y de ahí sale el consumo.
* `Pedido` tiene muchos `PedidoDetalle`, `HistorialPedido`, `MovimientoInventario` y `Queja`. Cada `PedidoDetalle` tiene muchos `PedidoDetalleIngrediente`, que guardan la composición real de la pizza.
* `Queja` pertenece a un `Pedido` y a una `Sucursal` y tiene muchas `NotaQueja`.

Los detalles de un pedido guardan nombre y precio del momento, así que el historial no cambia si luego se edita el menú.

## Autenticación

* **Guard y provider.** Se usa el guard `web` (driver de sesión) con el provider `users` (Eloquent, modelo `App\Models\User`) de `config/auth.php`. No hizo falta un guard adicional: los clientes de la página comercial no tienen cuenta y solo el personal inicia sesión.
* **Inicio de sesión.** `SesionPanelController` valida con `SolicitudIngresoPanel`, autentica con `Auth::attempt($credenciales, $recordarme)`, regenera la sesión y bloquea cuentas de roles con sucursal obligatoria que no tengan una. La ruta limita a 10 intentos por minuto.
* **Cierre de sesión.** `Auth::logout()`, invalidación de la sesión y nuevo token CSRF.
* **Sesiones y cookies.** El driver es `database` (tabla `sessions`) y la cookie de sesión la emite Laravel. La casilla "Recordarme en este equipo" crea la cookie de sesión larga `remember_web_*`. La página comercial guarda el carrito en sesión.
* **Protección de rutas.** Todo `/admin` (salvo el login) está dentro del middleware `auth`. Un invitado es enviado a `/admin/ingresar`, y un usuario con sesión que abre el login va al Dashboard (`redirectGuestsTo` y `redirectUsersTo` en `bootstrap/app.php`).
* **CSRF.** Todos los formularios usan `@csrf`, y las peticiones AJAX envían el token en la cabecera `X-CSRF-TOKEN`.

## Autorización

1. **Roles y permisos.** `App\Enums\RolUsuario` define cinco roles y la lista de permisos de cada uno (`permisos()`).
2. **Gates.** `AppServiceProvider` recorre esa lista y define un Gate por cada permiso.
3. **Middleware.** `permiso:` (`VerificarPermiso`) consulta los Gates y devuelve 403 si el rol no los cumple. Acepta varios permisos y pasa con cualquiera. Ejemplo: `->middleware('permiso:pedidos.ver')`.
4. **Policies.** Validan el registro concreto, no solo el rol:

| Policy | Reglas |
|---|---|
| `PedidoPolicy` | Un rol con sucursal solo ve los pedidos de la suya y solo los estados visibles para su rol. Cocina ve además los pedidos cancelados con merma pendiente. Cada rol marca solo los estados que le tocan. |
| `EmpleadoPolicy` | Recursos Humanos solo gestiona personal de su sucursal. |
| `QuejaPolicy` | Ve y gestiona según rol, sucursal y tipo de queja. Recursos Humanos solo ve las de conducta. |

5. **Vistas.** Los botones se muestran u ocultan con `@can('permiso')` y el menú lateral se arma con los mismos Gates.
6. **Controladores.** Usan `Gate::authorize('ver', $pedido)` y consultas filtradas por la sucursal fija del usuario, así que manipular la URL o el formulario no abre datos ajenos.

| Rol | Permisos |
|---|---|
| Administrador | `tablero`, `pedidos.ver`, `pedidos.crear`, `pedidos.cancelar`, `pedidos.elegir_merma`, `pedidos.registrar_merma`, `menu.editar`, `menu.administrar`, `inventario.usar`, `inventario.eliminar`, `personal.usar`, `configuracion.usar`, `quejas.ver`, `quejas.crear`, `quejas.gestionar`, `incidencias.ver`, `reportes.ver` |
| Recursos Humanos | `tablero`, `personal.usar`, `quejas.ver` |
| Jefe de cocina | `tablero`, `pedidos.ver`, `pedidos.registrar_merma`, `pedidos.alarma`, `menu.editar`, `inventario.usar` |
| Caja | `tablero`, `pedidos.ver`, `pedidos.crear`, `pedidos.cancelar`, `quejas.ver`, `quejas.crear` |
| Atención al cliente | `tablero`, `pedidos.ver`, `pedidos.cancelar`, `quejas.ver`, `quejas.crear`, `quejas.gestionar`, `incidencias.ver`, `reportes.quejas` |

## Requisitos de la rúbrica y dónde están

| Requisito | Dónde se implementa |
|---|---|
| Diseño responsivo con Bootstrap | Layouts `layouts/comercial` y `layouts/panel`, Sass personalizado en `resources/sass/` y rejilla de Bootstrap en todas las vistas |
| Rutas, controladores, redirecciones y rutas con nombre | `routes/web.php`, `routes/admin.php` y `routes/api.php`; todas las rutas tienen nombre |
| Layouts, herencia y componentes Blade | `@extends`, `@section`, `@yield`, `@include`, `@foreach`, `@if`, `@can`, y componentes en `resources/views/components/` |
| Migraciones, modelos y relaciones | `database/migrations/` y `app/Models/` |
| CRUD | Pizzas (Menú), productos (Inventario) y empleados (Personal) completos; pedidos, quejas y ajustes con las operaciones que les corresponden |
| Seeders y Factories | `database/seeders/` y `database/factories/` |
| Ordenamiento y paginación | Encabezados ordenables con lista blanca (`App\Support\Ordenamiento`) y `paginate()` en todas las listas |
| Formularios, validación y CSRF | `app/Http/Requests/`, errores bajo cada campo y `@csrf` |
| Autenticación y autorización | Secciones anteriores |
| Exportación a PDF y Excel | Botones en Pedidos, Inventario, Personal, Quejas y Reportes |
| Consumo de API REST | La página de armado de pizza consume `/api/v1` con `fetch` |

## Reglas de negocio importantes

* **Precios.** El precio de una pizza se calcula, nunca se escribe a mano: precio base de "Arma la tuya" + tamaño + masa + queso + ingredientes. Armar una pizza paso a paso cuesta lo mismo que pedirla del menú. El servidor es la única fuente de precios.
* **Inventario.** Cada pedido descuenta existencias al crearse. El consumo depende de la receta, del nivel de cada ingrediente (Poco, Normal, Extra) y del tamaño. Una pizza sin insumos en ninguna sucursal se oculta del menú.
* **Sucursal.** Un pedido a domicilio se asigna a la sucursal con stock suficiente para todo el pedido y menos pedidos pendientes. Si hay empate, gana la de menor número. Un pedido para recoger va a la sucursal elegida.
* **Estados.** Cocina marca «En preparación». Caja marca «En camino» y «Entregado». El Administrador marca todos.
* **Cancelaciones.** El cliente cancela solo en «Recibido», con su código. El Administrador, Caja y Atención cancelan en «Recibido» o «En preparación». En preparación, Caja y Atención cancelan sin lista de ingredientes y el pedido queda con merma pendiente. Cocina o el Administrador pulsan «Devolver inventario» y deciden qué regresa al inventario y qué es merma. El stock no cambia hasta ese momento.
* **Alarma.** Cuando un pedido abierto se cancela, Cocina recibe una alarma sonora de 5 minutos (con botón para silenciarla). El Administrador, Caja y Atención no la reciben y solo ven el aviso normal.
* **Domicilio.** Envío y pedido mínimo editables en Configuración (por defecto $30 y $100), solo para pedidos a domicilio.
* **Pago simulado.** No se realiza ningún cobro. Solo se guarda el método elegido.
* **Pausa por contingencia.** Desde Configuración se pausan los pedidos: la página muestra "cerrado temporalmente", no se crean pedidos nuevos y los pendientes (Recibido y En preparación) se cancelan con el motivo "contingencia". Los pedidos «En camino» no se cancelan. Cada pausa queda en el historial de Incidencias.

## Interfaz

* **Pantalla de carga.** Aparece si una navegación tarda más de 300 ms. En el checkout se bloquea de inmediato para evitar pedidos duplicados.
* **Alertas propias.** Confirmaciones con el atributo `data-confirmar` y avisos tipo toast. Los errores generales se quedan hasta que se cierran.
* **Animaciones de la página comercial.** La barra superior se oculta al bajar y reaparece al subir, las secciones aparecen al desplazarse, el contenido se desvanece al cambiar de página y las fotos del menú se acercan al pasar el cursor. Todo se desactiva si el sistema pide reducir el movimiento.
* **Actualización automática.** La página de seguimiento consulta el estado cada 15 segundos. El panel revisa cambios en pedidos cada 30 segundos y avisa con un botón "Actualizar". El detalle de un pedido consulta cada 15 segundos.
* **Botones de copiar.** Cualquier elemento con `data-copiar="valor"` copia ese valor y muestra un aviso. En Personal, el teléfono se copia (solo dígitos) al hacer clic sobre él, y la fila sigue abriendo Editar. En sitios sin HTTPS se usa un método de respaldo.
* **Menú de pulsación larga (tablet).** Mantener pulsada una fila de Menú, Inventario o Personal abre un menú con las acciones de esa fila según el rol.
* **Inventario.** Con todas las sucursales se muestra una matriz (una fila por sucursal y una columna por producto, con las cantidades bajo el mínimo en rojo). Con una sucursal se muestra la lista. Hay pestañas por tipo, filtro por categoría, búsqueda y el botón "Solo stock bajo".
* **Selector de sucursal.** Debajo de la barra superior, a la izquierda, en todo el panel.

## Quejas, incidencias y reportes

* **Quejas.** Cada queja se liga a un pedido y tiene tipo, descripción, comentario opcional del repartidor y estado (Abierta, En seguimiento, Resuelta). Resolver exige escribir la solución, y una resuelta se puede reabrir. La descripción original no se modifica: los errores se corrigen con una nota.
* **Incidencias.** Cancelaciones con su motivo, quién cancela y la nota, más el historial de las últimas 10 pausas por contingencia.
* **Reportes.** El Administrador ve el reporte general y el de quejas; Atención ve el de quejas. Filtros por fechas (últimos 30 días por defecto, máximo 367 días, sin fechas futuras) y por sucursal.

## Exportación a PDF y Excel

Pedidos, Inventario, Personal, Quejas y los dos reportes tienen los botones **Exportar PDF** y **Exportar Excel**.

* **Qué se exporta.** Lo mismo que muestra la pantalla: respetan los filtros, el orden, el selector de sucursal y los permisos del rol.
* **Excel.** Cada sección del reporte es una hoja y los números se guardan como números.
* **PDF.** Hoja carta horizontal, una tabla por sección.
* **Límites.** 500 filas en PDF y 5,000 en Excel por listado. Si hay más, el documento lo indica.
* **Código.** `ServicioExportaciones` arma los datos, `ExportacionPanelController` responde y `app/Exports` genera el Excel.

## API REST

API propia en `/api/v1`, pública, sin sesión y limitada a 120 peticiones por minuto. Responde JSON con API Resources (los datos van en la clave `data`) y los errores de validación salen con código 422.

| Método | Ruta | Devuelve |
|---|---|---|
| GET | `/api/v1/pizzas` | Pizzas disponibles con precio calculado, etiquetas e ids de ingredientes |
| GET | `/api/v1/ingredientes` | Ingredientes activos con su precio |
| GET | `/api/v1/tamanos` | Tamaños activos con su ajuste de precio |
| GET | `/api/v1/masas` | Masas activas con su ajuste de precio |
| GET | `/api/v1/quesos` | Quesos activos con su ajuste de precio |
| POST | `/api/v1/precio` | Precio de una pizza armada (`pizza_id`, `tamano_id`, `masa_id`, `queso_id`, `ingredientes`) |

La página de armado (`resources/js/armador/`) carga el catálogo con cinco peticiones `GET` al abrirse y pide el precio con un `POST` cada vez que cambia la pizza. Probarla desde PowerShell:

```powershell
Invoke-RestMethod http://localhost:8000/api/v1/pizzas | ConvertTo-Json -Depth 5
```

## Pruebas automáticas

```bash
php artisan test
php artisan test --filter=CalculadoraPreciosTest
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

Usan SQLite en memoria, así que no tocan `database/database.sqlite`, y no necesitan `npm run dev`. Hay más de 300 pruebas distribuidas en `tests/Unit` y `tests/Feature`.

| Grupo | Qué verifica |
|---|---|
| Precios, recetas, inventario y asignación | Cálculo de precios, consumo por tamaño y nivel, descuentos, devoluciones, mermas y elección de sucursal |
| Pedidos y cancelaciones | Creación, totales, estados, cancelación por cliente, Caja, Atención y Cocina, merma pendiente y alarma |
| Comercial y API | Menú, armador, carrito, checkout, seguimiento y respuestas JSON |
| Panel y roles | Acceso, permisos por rol, sucursal fija, Gates, políticas y dashboards |
| Módulos | Menú, Inventario, Personal, Quejas, Incidencias, Reportes, Configuración y pausas |
| Interfaz | Copiar, ordenamiento, componentes, factories y exportaciones |

Para dar formato uniforme al código PHP:

```bash
vendor\bin\pint --test
vendor\bin\pint
```

## Pendientes

Lo que describían los documentos de planeación y todavía no está construido:

* Configuración: datos de la pizzería, horarios, zonas de entrega y gestión de cuentas y roles desde el panel.
* Recetas como pantalla propia con cantidades. Hoy la receta se edita en el formulario de Menú.
* Proveedores y compras que suman stock, con historial de precios.
* Asistencia, horarios, vacaciones, permisos, capacitaciones y nómina básica.
* Rol y app móvil del repartidor, con punto de entrega y seguimiento en vivo.
* Respaldos de la base de datos en servidor y rol y reportes financieros.
* Reemplazar los datos de ejemplo (direcciones, coordenadas, teléfonos, reseñas, cuenta de transferencia, inventario y cuentas) por los reales.
* **Cobros, reembolsos y límite de cancelaciones.** Hoy el pago es simulado. La política prevista es: en mostrador se cobra antes de pedir y solo se devuelve el dinero si el pedido sigue en «Recibido»; en la página con tarjeta se cobra al confirmar y se devuelve en «Recibido»; con pago contra entrega, la cancelación en «Recibido» es gratuita y en preparación se permite, pero a la siguiente cancelación en preparación el número del cliente entra a una lista negra de celulares hasta que pague la última pizza cancelada en Atención al cliente. Requiere pasarela de pago, tabla de números bloqueados y aviso de privacidad.

## Alcance futuro: aviso por WhatsApp

La actualización automática de la página de seguimiento cubre hoy la necesidad de saber cómo va el pedido. Un aviso automático al celular del cliente (Recibido, En preparación, En camino, Entregado y Cancelado) queda como alcance futuro. Requeriría:

* API de WhatsApp Business (Meta Cloud API o un intermediario como Twilio) con un número de empresa dedicado.
* Plantillas de mensaje aprobadas por Meta, porque los avisos los inicia el negocio.
* Costo por mensaje, que conviene revisar en la tarifa vigente.
* Consentimiento del cliente: una casilla en el carrito, guardada con el pedido.
* Una interfaz `Notificador` con un driver de log (por defecto) y uno de WhatsApp, con envíos en cola, disparados desde `ServicioPedidos` y `ServicioCancelaciones`.
* Credenciales en el `.env`, sin subirlas al repositorio.

No se implementó por ser un proyecto académico y por el costo. El botón flotante y los enlaces `wa.me` permiten que el cliente escriba a la pizzería.