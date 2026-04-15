# PrestaSys - Sistema de Gestión de Préstamos

PrestaSys es un sistema web moderno diseñado para la gestión integral de préstamos, clientes, cajas diarias y cronogramas de pagos. Está enfocado en ofrecer una experiencia de usuario rápida, robusta y con una estética tipo SaaS (Software as a Service) inspirada en diseños de alta calidad visual.

## 🚀 Características Principales

- **Gestión de Clientes:** Registro, actualización, eliminación y asignación de créditos. Búsqueda y filtrado avanzados.
- **Administración de Créditos:** Generación automática de cronogramas de pago según la frecuencia (semanal, quincenal, mensual). 
- **Control de Caja y Pagos:** Registro de abonos (totales o parciales), cálculo automático de saldos deudores e interfaz gráfica de pagos limpia y amigable.
- **Reportes y PDFs:** Generación instantánea de reportes en PDF utilizando *jsPDF*, de forma completamente del lado del cliente.
- **Historial y Atrasos:** Seguimiento automático de deudores, días de atraso y un registro inmutable de préstamos cancelados.
- **Modo Claro/Oscuro:** Integración nativa de Tailwind para alternar fluidamente entre interfaces claras y oscuras, recordando la preferencia del usuario.

## 🛠️ Stack Tecnológico

- **Backend:** PHP (Vanilla OOP) con una estructura personalizada **MVC** para controladores y vistas. Uso intensivo de `PDO` para la comunicación segura con la base de datos.
- **Frontend / Estilos:** [Tailwind CSS v4](https://tailwindcss.com/) corriendo y compilando de forma local (vía CLI) para máximo rendimiento, sin depender de un flujo de Node en producción.
- **Interacciones:** [Alpine.js](https://alpinejs.dev/) se usa de forma ligera para manejar el estado de los componentes reusables, modales fluidos y reactividad del lado del front-end.
- **Base de Datos:** MySQL / MariaDB

## 📦 Arquitectura del Sistema (MVC)

El proyecto sigue una estructura limpia MVC dirigida por un enrutador central `public/index.php`.

```text
prestasys/
├── public/                # Document Root (Aquí apunta Apache/Nginx)
│   ├── index.php          # Front Controller / Enrutador principal
│   ├── css/               # Tailwind compilado (app.css)
│   └── js/                # Scripts encapsulados (ej. pdf-generator)
├── src/
│   ├── controllers/       # Lógica de Negocio y Base de Datos (CajaController, DashboardController)
│   ├── views/             # Interfaz de Usuario. Archivos .php que reciben Data.
│   └── helpers.php        # Herramientas globales (validación, tokens, seguridad)
├── templates/             # Fragmentos de Layout Global (Header, Footer, Navbars)
├── config/                # Archivos sensibles (.gitignore recomendados)
│   └── database.php       # Conexión a PDO
```

## 🛡️ Seguridad Integrada

El sistema se ha reforzado durante su última fase de desarrollo con varias capas clave:
1. **Prevención de Inyección SQL:** El uso estricto de Consultas Preparadas (PDO Prepared Statements) protege la base de datos de cualquier manipulación.
2. **Tokens CSRF:** Todos los formularios críticos obligan a enviar un `csrf_token` generado por la sesión, previendo envíos de dinero automatizados.
3. **Manejo de Excepciones:** Los errores SQL de PDO no se imprimen crudos (para evitar que expongan estructuras); se atrapan, guardan en logs internos y retornan un mensaje silencioso al usuario.

## ⚙️ Instalación y Despliegue

### 1. Requisitos Previos
- PHP >= 8.1
- Servidor Web (Apache, Nginx... o *WAMP/XAMPP* localmente).
- MySQL / MariaDB (Recomendada v8+)
- Node.js (Sólo requerido temporalmente para instalación y compilación de *Tailwind CSS* en entorno de desarrollo).

### 2. Configurar la Base de Datos
1. Crea una base de datos nueva, e.g. `prestasys`.
2. Importa las tablas base para tu esquema. *(Si se provee el script `prestasys.sql`, impórtalo desde PhpMyAdmin).*
3. Existe un archivo llamado `database_optimizations.sql` en la raíz. **Impórtalo también**. Añade *índices clave* en múltiples tablas que optimizan la velocidad de búsquedas significativamente en grandes volúmenes de datos.

### 3. Configurar Conexión en PHP
Ubica y edita tu archivo en `config/database.php` incorporando tus credenciales de entorno:
```php
<?php
// config/database.php
$host = '127.0.0.1';
$dbname = 'prestasys';
$username = 'root';
$password = '';

// ... 
```

### 4. Compilar Tailwind (Solo si harás cambios visuales)
Si quieres compilar las clases y añadir colores a `input.css`:
```bash
npm install
npm run dev
# Ejecuta un watcher que escucha tus cambios en .php para añadir estilos dinámicos a public/css/app.css
```

---

*Diseñado y estilizado basándose en patrones de interfaces **Salient Premium SaaS**, combinando usabilidad, colores envolventes y arquitectura performante.*
