# Sistema de Gestión de Gimnasio - Arquitectura Cliente-Servidor con MVC

[![CI/CD Pipeline](https://github.com/mpguallo/gym-cliente-servidor/actions/workflows/ci-cd.yml/badge.svg)](https://github.com/mpguallo/gym-cliente-servidor/actions/workflows/ci-cd.yml)
[![Security Scan](https://github.com/mpguallo/gym-cliente-servidor/actions/workflows/security.yml/badge.svg)](https://github.com/mpguallo/gym-cliente-servidor/actions/workflows/security.yml)

## 📋 Descripción

Aplicación web PHP que demuestra la arquitectura **Cliente-Servidor** utilizando el patrón **MVC** (Modelo-Vista-Controlador). El sistema permite gestionar miembros, clases y pagos de un gimnasio, además de servicios, casilleros, rutinas de ejercicios, dieta semanal, accesos y productos.

**Incluye pipeline completo de DevSecOps con GitHub Actions** para garantizar calidad de código, seguridad y despliegue automatizado.

## 🏗️ Arquitectura

### Cliente-Servidor

- **CLIENTE**: Navegador web (HTML, CSS, JavaScript)
  - Presenta la interfaz de usuario
  - Captura datos del usuario
  - Envía peticiones HTTP al servidor
  - Recibe y muestra respuestas

- **SERVIDOR**: PHP + PostgreSQL
  - Procesa peticiones HTTP
  - Ejecuta lógica de negocio
  - Accede a la base de datos
  - Genera respuestas HTML

### Patrón MVC

- **Modelo (Models)**: Acceso a datos (base de datos)
- **Vista (Views)**: Presentación (HTML)
- **Controlador (Controllers)**: Lógica de negocio y coordinación

## 📁 Estructura del Proyecto

```
ClienteServidor/
├── config/
│   └── database.php          # Conexión PostgreSQL (lee DB_* del entorno o de .env)
├── models/                    # Modelos - Acceso a datos
│   ├── Member.php, Class.php, Payment.php, Instructor.php
│   ├── CrudModel.php         # Base CRUD reutilizable (PDO + prepared statements)
│   └── Service.php, Locker.php, Routine.php, DietPlan.php, AccessLog.php, Product.php
├── controllers/               # Controladores - Lógica de negocio
│   ├── MemberController.php, ClassController.php, PaymentController.php, InstructorController.php
│   ├── CrudController.php    # Base CRUD: validación y flujo HTTP
│   └── ServiceController.php, LockerController.php, RoutineController.php,
│       DietController.php, AccessController.php, ProductController.php
├── views/                     # Vistas - Interfaz de usuario
│   ├── members/, classes/, payments/
│   ├── crud/                 # Vistas genéricas (lista y formulario) de los módulos nuevos
│   └── layouts/
├── cliente/                   # NODO 1 (cliente): HTML/CSS/JS estáticos, sin PHP
│   ├── index.html, config.js
│   └── assets/ (css, js/client.js)
├── evidencia/                 # Capturas de la ejecución de los 2 nodos
├── iniciar-nodos.ps1 / .sh    # Levantan los 2 nodos en una sola máquina
├── docker-compose.yml, docker/ # Los 2 nodos + base de datos como contenedores
├── public/                    # NODO 2 (servidor): punto de entrada público
│   ├── index.php             # Router principal
│   └── assets/ (css, js)
├── database/
│   └── schema.sql            # Tablas y datos de ejemplo (se puede ejecutar varias veces)
├── .env.example              # Plantilla de credenciales (copiar a .env)
├── GUIA_ESTUDIANTE.md        # Guía paso a paso para estudiantes
└── README.md                 # Este archivo
```

## 🚀 Requisitos Previos

### Todos los Sistemas Operativos
- PHP 7.4 o superior
- PostgreSQL 12 o superior
- Extensión PDO de PHP habilitada

### Específico por Sistema
- **Linux/macOS**: Servidor web (Apache/Nginx) o PHP built-in server
- **Windows**: XAMPP, WAMP, o PHP built-in server

## 📦 Instalación

### 1. Clonar o descargar el proyecto

```bash
cd ClienteServidor
```

### 2. Configurar la conexión a la base de datos

Las credenciales **no se escriben en el código**. Copia la plantilla y edítala con tus datos de PostgreSQL:

```bash
# Linux/macOS
cp .env.example .env
# Windows (PowerShell)
Copy-Item .env.example .env
```

```env
DB_HOST=localhost
DB_PORT=5432
DB_NAME=gimnasio_db
DB_USER=postgres
DB_PASS=tu_contraseña
```

El archivo `.env` está en `.gitignore`, por lo que no se sube al repositorio. También puedes usar variables de entorno con los mismos nombres; tienen prioridad sobre `.env`.

### 3. Crear la base de datos

```bash
# Conectar a PostgreSQL
psql -U postgres

# Crear la base de datos
CREATE DATABASE gimnasio_db;

# Salir de psql
\q

# Ejecutar el script SQL
psql -U postgres -d gimnasio_db -f database/schema.sql
```

El script crea las tablas y carga datos de ejemplo; es seguro ejecutarlo más de una vez (no duplica registros).

> **Windows:** si los acentos se ven mal ("PÃ©rez"), crea la base con `CREATE DATABASE gimnasio_db ENCODING 'UTF8' TEMPLATE template0;` y ejecuta el script con `$env:PGCLIENTENCODING = "UTF8"` antes de `psql`.

### 4. Configurar el servidor web

#### Opción A: Usar el script run.sh (Linux/macOS)

```bash
# Desde la raíz del proyecto
./run.sh
```

El script verifica automáticamente los requisitos e inicia el servidor.

#### Opción B: Servidor PHP built-in (Todos los sistemas)

**Linux/macOS:**
```bash
cd public
php -S localhost:8000
```

**Windows (PowerShell o CMD):**
```cmd
cd public
php -S localhost:8000
```

**Windows (XAMPP/WAMP):**
1. Copia el proyecto a `C:\xampp\htdocs\gimnasio` (o `C:\wamp64\www\gimnasio`)
2. Accede a: `http://localhost/gimnasio/public/index.php`

Accede a: `http://localhost:8000/index.php`

#### Opción B: Apache/Nginx (producción)

Configura el DocumentRoot de tu servidor web apuntando a la carpeta `public/`.

**Ejemplo para Apache (.htaccess en public/):**

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

## 🎯 Funcionalidades

### Gestión de Miembros
- Listar todos los miembros
- Crear nuevo miembro
- Editar miembro existente
- Eliminar miembro
- Validación de email único

### Gestión de Clases
- Listar todas las clases
- Crear nueva clase
- Editar clase existente
- Eliminar clase
- Información de horarios e instructores

### Gestión de Pagos
- Listar todos los pagos
- Registrar nuevo pago
- Relación con miembros y tipos de membresía
- Historial de pagos

### Módulos adicionales

Todos siguen el mismo flujo cliente-servidor y permiten listar, crear, editar y eliminar. Se construyen sobre `CrudModel` / `CrudController` y las vistas genéricas de `views/crud/`.

| Módulo | Ruta | Qué gestiona |
|---|---|---|
| Instructores | `?controller=instructor` | Instructores: contacto, especialidad, fecha de contratación y estado |
| Servicios | `?controller=service` | Servicios del gimnasio: precio, duración y estado |
| Casilleros | `?controller=locker` | Número único, ubicación, estado y miembro asignado |
| Rutinas de ejercicios | `?controller=routine` | Ejercicios por rutina: día, series, repeticiones, descanso; por miembro o plantilla |
| Dieta semanal | `?controller=diet` | Comidas por miembro, día y tipo de comida, con calorías (sin repetir combinación) |
| Accesos | `?controller=access` | Entradas y salidas de miembros, con método y fecha/hora |
| Productos | `?controller=product` | Productos del gimnasio: categoría, precio, stock y estado |

### Usuarios y roles

El sistema pide iniciar sesión. Hay dos roles y el SERVIDOR decide los permisos en cada petición (el cliente solo oculta botones por comodidad):

| Rol | Puede |
|---|---|
| Administrador | Todo: crear, editar y eliminar en todos los módulos |
| Recepcionista | Operar miembros (crear/editar), pagos (registrar), accesos y casilleros (crear/editar); solo consulta clases, instructores, servicios, productos, rutinas y dietas. **No elimina nada** |

Cuentas de demostración (cámbialas fuera de clase; las contraseñas se guardan con `password_hash`, nunca en texto plano):

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@gimnasio.com` | `Admin123!` |
| Recepcionista | `recepcion@gimnasio.com` | `Recepcion123!` |

**Módulo Usuarios (solo administrador, `?controller=user`):** crear, editar, desactivar y eliminar cuentas y elegir su rol. Reglas que aplica el SERVIDOR: contraseña de 8 a 72 caracteres con letras y números (se guarda como hash y nunca se muestra), correo único, nadie puede eliminarse ni quitarse el rol de administrador a sí mismo, siempre queda al menos un administrador activo, y un cambio de rol o una cuenta desactivada rige de inmediato en las sesiones abiertas.

Cómo encaja con los dos nodos: el Nodo 1 (cliente) está en otro origen, así que no usa cookies. El Nodo 2 entrega un identificador de sesión en la cabecera `X-Session-Token`; el cliente lo guarda en `sessionStorage` y lo reenvía en cada petición (CORS lo permite solo para `CLIENT_ORIGIN`). Sin token válido el servidor redirige al login (302) y una acción no permitida responde **403**. Al abrir el servidor directamente (sin cliente) se usa una cookie de sesión `HttpOnly` y `SameSite=Lax`. Tras 5 intentos fallidos seguidos se bloquea el login 30 segundos. Si ya tienes la base creada, vuelve a ejecutar `database/schema.sql` para agregar la tabla `users`.

### Portada pública (landing)

La primera pantalla sin sesión (`?controller=home`) es una portada pública de FitLife: héroe con video, horario del club, experiencia por zonas, disciplinas con filtro por día, coaches y membresías. No pide login; el SERVIDOR la arma con datos reales de la base (clases, instructores activos, servicios y planes) y **no expone correos ni datos personales**. Desde ahí el botón «Iniciar sesión» lleva al formulario, y si ya hay sesión se redirige al dashboard. El resto de módulos sigue exigiendo login.

### Dashboard y diseño

La pantalla de inicio (`?controller=dashboard`) es un panel con datos reales de la base: personas en sala ahora, ingresos del mes, miembros activos, clase destacada, actividad semanal, resumen de casilleros, evolución de ingresos, instructor destacado y últimos accesos. Las consultas las hace el SERVIDOR (`models/Dashboard.php`); el cliente solo muestra el HTML recibido.

La interfaz (tema oscuro "FitLife", con selector de color de acento) usa menú lateral agrupado, buscador por tabla y barra inferior en móvil. Los estilos están en `public/assets/css/style.css` (el Nodo 1 usa su copia en `cliente/assets/css/` con los estilos extra del registro de comunicación). Las fotos de `assets/img/` son imágenes de ejemplo para la presentación.

Cada módulo nuevo es un modelo con la definición de sus campos y un controlador de pocas líneas; la validación (requeridos, rangos, fechas, valores únicos y claves foráneas) la hace el SERVIDOR.

## 🔄 Flujo de Comunicación Cliente-Servidor

```
1. CLIENTE (Navegador)
   ↓ Envía petición HTTP (GET/POST)
   
2. SERVIDOR (public/index.php - Router)
   ↓ Interpreta URL y delega
   
3. CONTROLADOR (ej: MemberController)
   ↓ Procesa lógica y valida
   
4. MODELO (ej: Member)
   ↓ Ejecuta consultas SQL
   
5. BASE DE DATOS (PostgreSQL)
   ↓ Retorna resultados
   
6. MODELO → CONTROLADOR → VISTA
   ↓ Genera HTML
   
7. SERVIDOR → CLIENTE
   ↓ Envía respuesta HTML
   
8. CLIENTE (Navegador)
   ↓ Renderiza la página
```

## 🛠️ Tecnologías Utilizadas

- **Backend**: PHP 7.4+
- **Base de Datos**: PostgreSQL
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Patrón**: MVC (Modelo-Vista-Controlador)
- **Arquitectura**: Cliente-Servidor

## 📚 Guía para Estudiantes

Consulta `GUIA_ESTUDIANTE.md` para:
- Explicación detallada de la arquitectura Cliente-Servidor
- Explicación del patrón MVC
- Paso a paso para agregar nueva funcionalidad (ejemplo: Gestión de Instructores)
- Código completo para cada paso
- Ejercicios prácticos

## 🪟 Instalación en Windows

Si estás usando Windows, consulta `INSTALACION_WINDOWS.md` para:
- Instalación paso a paso de PHP y PostgreSQL
- Configuración con XAMPP/WAMP
- Solución de problemas comunes en Windows
- Instrucciones específicas para Windows

## 🔒 DevSecOps

El proyecto incluye un pipeline completo de DevSecOps con GitHub Actions:

- ✅ **Análisis de código**: PHP_CodeSniffer y PHPStan
- ✅ **Análisis de seguridad**: Búsqueda de vulnerabilidades y secretos
- ✅ **Pruebas de base de datos**: Validación automática del schema
- ✅ **Build automatizado**: Validación y generación de reportes
- ✅ **Deploy**: Pipeline de despliegue automatizado

Consulta `DEVSECOPS.md` para más detalles sobre el pipeline CI/CD.

## ☁️ Demo en línea (Render)

El proyecto está desplegado en Render con los dos nodos separados y una base PostgreSQL:

| Nodo | URL |
|---|---|
| **Nodo 1 · Cliente** (HTML/CSS/JS estático) | https://gym-cliente.onrender.com |
| **Nodo 2 · Servidor** (PHP + PostgreSQL) | https://gym-servidor.onrender.com |

- Para ver la barra de nodos y el registro de tráfico entre ellos, abre https://gym-cliente.onrender.com/?demo=1 (`?demo=0` la oculta).
- En el plan gratuito el servidor se duerme tras unos minutos sin uso: la primera carga puede tardar cerca de un minuto.
- La configuración está en `render.yaml` y los pasos en `DESPLIEGUE_DOS_NODOS.md`.

## 🖥️ Despliegue en Dos Nodos

El proyecto puede desplegarse en dos nodos separados para demostrar claramente la arquitectura Cliente-Servidor:

- **NODO 1 (Cliente)**: carpeta `cliente/`, HTML/CSS/JavaScript estáticos (sin PHP)
- **NODO 2 (Servidor)**: PHP + PostgreSQL con la aplicación (CORS habilitado para el cliente)

### Simular los 2 nodos en una sola PC

```powershell
.\iniciar-nodos.ps1        # Windows: abre una ventana por nodo
./iniciar-nodos.sh         # Linux / macOS
```

Abre **http://localhost:8081/?demo=1** (Nodo 1; el parámetro `demo=1` muestra la barra de nodos y el botón «Ver tráfico entre nodos», que en el uso normal están ocultos). El cliente pide cada pantalla por HTTP al Nodo 2 (`http://localhost:8000`) y muestra un *registro de comunicación* con cada petición y qué nodo respondió. Si apagas el Nodo 2, el cliente lo detecta y lo informa. Pasos para la evidencia de ejecución y capturas de referencia en `DESPLIEGUE_DOS_NODOS.md` y `evidencia/`.

### Los 2 nodos con Docker

```bash
docker compose up -d --build    # Nodo 1 (cliente) :8081, Nodo 2 (servidor) :8082 y PostgreSQL
```

Abre **http://localhost:8081**. Cada nodo es un contenedor con su propia IP (`172.28.77.10` cliente, `.20` servidor, `.30` base de datos); no hace falta instalar PHP ni PostgreSQL. Detalles y cómo mostrarlo como evidencia en `DESPLIEGUE_DOS_NODOS.md`.

Consulta `DESPLIEGUE_DOS_NODOS.md` para instrucciones completas, incluido el despliegue en dos máquinas reales con `deploy-cliente.sh` y `deploy-servidor.sh`.

## 🔒 Seguridad

- **Prepared Statements**: Previene SQL injection
- **Validación en Servidor**: Siempre validar datos en el servidor
- **Sanitización**: Uso de `htmlspecialchars()` para prevenir XSS
- **Validación de Email**: Verificación de formato y unicidad
- **Credenciales fuera del código**: Se leen de `.env` / variables de entorno (el `.env` no se versiona)
- **Router con lista blanca**: Solo se pueden invocar las acciones `index`, `create`, `store`, `edit`, `update` y `delete`
- **Eliminar por POST** en los módulos nuevos (no se puede borrar con un enlace GET)

## 📝 Notas de Desarrollo

- El código está comentado para facilitar el aprendizaje
- Los comentarios indican claramente qué parte es CLIENTE y qué parte es SERVIDOR
- Se sigue el patrón MVC estricto
- La validación se realiza tanto en cliente (UX) como en servidor (seguridad)

## 🐛 Solución de Problemas

### Error de conexión a la base de datos
- **Linux/macOS**: Verifica que PostgreSQL esté ejecutándose (`pg_isready`)
- **Windows**: Verifica el servicio PostgreSQL en "Services" (`services.msc`)
- Confirma las credenciales en `config/database.php`
- Asegúrate de que la base de datos `gimnasio_db` exista
- **Windows**: Verifica que la extensión `pdo_pgsql` esté habilitada en `php.ini`

### Página en blanco
- Verifica los logs de PHP
- Asegúrate de que todas las rutas sean correctas
- Verifica permisos de archivos

### Estilos no se cargan
- Verifica que la ruta `/assets/css/style.css` sea accesible
- Confirma la configuración del servidor web
- **Windows**: Verifica que los archivos estén en la ruta correcta (rutas con barras `/` o `\`)

## 📄 Licencia

Este proyecto es educativo y está diseñado para fines de enseñanza.

## 👥 Autor

Proyecto base: @xavicrip

Módulos adicionales (Servicios, Casilleros, Rutinas, Dieta semanal, Accesos y Productos): @mpguallo
---

**Para más información, consulta `GUIA_ESTUDIANTE.md`**

