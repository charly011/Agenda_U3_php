# AgendaWeb

Agenda web personal para organizar eventos. Cada persona crea su cuenta, inicia sesión y administra **sus propios eventos** (crear, consultar, buscar, editar y eliminar). Pensada para estudiantes y personas que quieren tener sus fechas, horarios y pendientes en un solo lugar, sin ver ni mezclar los eventos de nadie más. Incluye un panel de administración para gestionar usuarios y consultar todos los eventos.

## Qué incluye

- **Cuentas de usuario:** registro e inicio de sesión con contraseñas cifradas (`password_hash`) y sesiones de PHP.
- **Mi Agenda:** lista de eventos ordenada por fecha y hora, con filtros por texto, categoría y rango de fechas.
- **Eventos (CRUD):** registrar, editar y eliminar, siempre limitado al usuario que inició sesión.
- **Explorar:** búsqueda en vivo (mientras escribes) que consume una API JSON propia (`api.php`) con `fetch`.
- **Panel de administración** (solo rol `admin`): estadísticas, gestión de usuarios (editar, cambiar rol, restablecer contraseña, eliminar) y consulta de todos los eventos.
- **Seguridad:** consultas preparadas (contra inyección SQL), escape de salida (contra XSS) y filtrado de datos por usuario en cada consulta.

## Tecnologías

- **PHP** (sin frameworks) con `mysqli`
- **MySQL / MariaDB**
- **HTML5, CSS3** y **JavaScript** (`fetch` para la página Explorar)
- Desplegada en **InfinityFree**

## Estructura

```
├── index.php            Mi Agenda (listado y filtros)
├── p1.php               Formulario para registrar evento
├── guardar.php          Guarda un evento nuevo
├── editar.php           Formulario de edición
├── actualizar.php       Guarda los cambios de un evento
├── eliminar.php         Elimina un evento
├── explorar.php         Página de búsqueda en vivo
├── api.php              API JSON: mis eventos (GET, filtros q y categoria)
├── login.php / registro.php / logout.php
├── conexion.php         Datos de conexión (NO se versiona)
├── conexion.example.php Plantilla de conexión
├── agenda.sql           Script para crear la base de datos
├── admin/               Panel de administración
├── partes/              Guardias de sesión y de rol
├── css/                 Hojas de estilo
└── js/explorar.js       Lógica de la página Explorar
```

## Cómo correrla

### 1. Crear la base de datos con el script SQL

Crea una base de datos vacía (por ejemplo `agenda`) y importa `agenda.sql`:

```bash
mysql -u TU_USUARIO -p agenda < agenda.sql
```

O desde phpMyAdmin: selecciona la base → **Importar** → elige `agenda.sql`.

### 2. Configurar `conexion.php` (no se versiona)

Copia la plantilla y pon tus datos:

```bash
cp conexion.example.php conexion.php
```

Edita `$host`, `$usuario`, `$password`, `$base_datos` y `$puerto`. Este archivo está en `.gitignore` para no publicar credenciales.

### 3. Abrir la URL pública

En local, desde la carpeta del proyecto:

```bash
php -S localhost:8000
```

y abre <http://localhost:8000/login.php>. En el hosting, abre la URL pública indicada abajo.

### Crear el primer administrador

Registra una cuenta desde `registro.php` y conviértela en admin con SQL:

```sql
UPDATE usuarios SET rol = 'admin' WHERE correo = 'tu_correo@ejemplo.com';
```

Al iniciar sesión con esa cuenta entrarás directo al panel de administración.

## API

`GET /api.php` (requiere sesión iniciada). Parámetros opcionales: `q` (texto en título o descripción) y `categoria` (id).

```json
{
  "usuario": "Ana",
  "total": 1,
  "filtros": { "q": "examen", "categoria": 0 },
  "eventos": [
    { "id": 15, "titulo": "Examen de Cálculo", "fecha": "2026-11-20",
      "hora": "08:00", "categoria": "Estudio", "descripcion": "Repasar integrales" }
  ]
}
```

Códigos: `200` OK, `401` sin sesión, `405` método no permitido, `500` error de conexión.

## URL en vivo

https://miagendaphp.xo.je/login.php

## Autor

Juan Carlos Gutiérrez López
