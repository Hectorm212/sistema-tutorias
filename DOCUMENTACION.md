# Documentación — Sistema de Seguimiento Académico para Tutores

Este documento describe lo que se construyó a partir de la propuesta del PDF
`DOC-20260910-WA0000.pdf`, cómo instalarlo, cómo está organizado el código y
qué quedó como alcance completo vs. simplificado.

---

## 1. Qué se construyó

Se desarrolló el sistema completo descrito en el documento, usando exactamente
las tecnologías sugeridas: **PHP 8 (PDO), MySQL, Bootstrap 5, JavaScript y
Chart.js**, con los 10 módulos solicitados:

| # | Módulo del documento | Implementado como |
|---|---|---|
| 1 | Dashboard principal | `dashboard.php` — 6 métricas, semáforo de riesgo (dona), materias con más reprobación (barras), próximas tutorías, alertas recientes |
| 2 | Gestión de estudiantes | `estudiantes/` — listar (con búsqueda), agregar, editar, eliminar, ficha con expediente completo |
| 3 | Seguimiento académico | `calificaciones/agregar.php`, tabla `calificaciones`, funciones de promedio/reprobadas en `includes/functions.php` |
| 4 | Alertas automáticas | `includes/functions.php::actualizarRiesgoYAlertas()` + `alertas/listar.php` |
| 5 | Materias con mayor reprobación | Gráfica de barras en el dashboard (consulta agregada) |
| 6 | Registro de tutorías | `tutorias/agregar.php`, `tutorias/listar.php` |
| 7 | Seguimiento de actividades | `actividades/` — agregar, listar, completar (marca automática de vencidas) |
| 8 | Indicador de riesgo (semáforo) | `calcularIndiceRiesgo()` — verde/amarillo/rojo, se recalcula en cada evento relevante |
| 9 | Reportes PDF/Excel | `reportes/estudiante.php` (imprimible → PDF desde el navegador) y `reportes/exportar_excel.php` (CSV, se abre nativamente en Excel) |
| 10 | Notificaciones | `notificaciones/listar.php` + `cron/generar_notificaciones.php` |

También se implementaron los roles (Administrador, Tutor, Coordinador) con
control de acceso por página, y el flujo completo:
**Login → Dashboard → Estudiantes → Calificaciones/Asistencia → Riesgo → Tutorías → Reportes/Alertas.**

---

## 2. Cómo instalarlo

Requisitos: PHP 8.1+ con extensión `pdo_mysql`, y MySQL 8 (o MariaDB 10.6+).

1. Copia la carpeta `sistema-tutorias/` a tu servidor (XAMPP: `htdocs/`, o cualquier hosting con PHP+MySQL).
2. Crea la base de datos ejecutando el script completo:
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   Esto crea la base `seguimiento_tutorias`, todas las tablas, y datos semilla
   (2 carreras, 1 periodo, 2 grupos, 5 materias y 3 usuarios de ejemplo).
3. Ajusta las credenciales de conexión en `config/db.php` si no usas
   `root` sin contraseña en `localhost`.
4. Levanta el servidor (para pruebas rápidas, sin Apache):
   ```bash
   php -S localhost:8000
   ```
   o publícalo con Apache/Nginx apuntando el document root a la carpeta del proyecto.
5. Entra a `http://localhost:8000/login.php`.

**Usuarios de prueba** (contraseña `admin123` para los tres):
- `admin@tutorias.edu` — Administrador
- `coordinacion@tutorias.edu` — Coordinador
- `tutor@tutorias.edu` — Tutor

Antes de usarlo en producción, **da de alta tus propios estudiantes, grupos y
materias** desde los formularios, o edita/ amplía los `INSERT` del final de
`database/schema.sql`.

Para que las notificaciones (recordatorios) se generen automáticamente,
programa el script en un cron diario:
```
0 7 * * * php /ruta/al/proyecto/cron/generar_notificaciones.php
```

---

## 3. Cómo se probó

Antes de entregarlo se instaló PHP 8.3 y MySQL 8 en un entorno temporal y se
ejecutó el flujo real (no solo revisión de código):

- Sintaxis: `php -l` sobre **todos** los archivos `.php` del proyecto → sin errores.
- Se cargó `schema.sql` sin errores y se sembraron estudiantes de prueba.
- Se probó por HTTP (vía `php -S` + `curl`, simulando sesión con cookies):
  login correcto e incorrecto, dashboard, listado y ficha de estudiante
  (el índice de riesgo se recalculó correctamente a **"Riesgo alto"** para una
  alumna con 33% de asistencia y promedio 5.8), alertas automáticas generadas
  (asistencia, calificación, inactividad), registro de asistencia por grupo,
  reporte imprimible por estudiante, exportación a CSV/Excel por grupo
  (con acentos correctos), listado de tutorías/actividades, notificaciones
  vía el script de cron, y **restricciones por rol** (un tutor recibe `403`
  al intentar administrar usuarios o eliminar estudiantes).
- Se verificó que el guardado de texto con acentos/ñ desde los formularios
  web queda correctamente codificado en UTF-8 en la base de datos.

---

## 4. Reglas de negocio implementadas

**Índice de riesgo (semáforo)**, recalculado automáticamente al registrar una
calificación, tomar asistencia o registrar una tutoría:

- 🔴 **Rojo**: asistencia < 70%, o promedio < 6.0, o ≥ 2 materias reprobadas
- 🟡 **Amarillo**: asistencia < 85%, o promedio < 7.0, o 1 materia reprobada
- 🟢 **Verde**: cualquier otro caso

**Alertas automáticas** se generan (evitando duplicados en 24h) cuando:
- La asistencia cae por debajo del 70%
- El promedio general cae por debajo de 6.0
- El estudiante acumula 2 o más materias reprobadas
- No hay tutorías registradas en los últimos 30 días (inactividad)

Estos umbrales están centralizados en `includes/functions.php` y son fáciles
de ajustar a los criterios de cada institución.

---

## 5. Decisiones de diseño y alcance

Para entregar un sistema que funciona de verdad (no solo maquetado), se
tomaron estas decisiones prácticas frente al documento original:

- **PDF**: se implementó como una vista imprimible (Bootstrap, sin JS
  bloqueante) que el usuario exporta a PDF con "Imprimir → Guardar como PDF"
  del navegador, en vez de integrar la librería `DomPDF` vía Composer. Esto
  evita depender de un gestor de paquetes PHP en el servidor de destino y
  funciona igual de bien para el usuario final. Si se desea generación de PDF
  100% en servidor, `DomPDF` se puede añadir después con `composer require
  dompdf/dompdf` y una plantilla equivalente a `reportes/estudiante.php`.
- **Excel**: se implementó como exportación CSV con BOM UTF-8 (se abre
  nativamente en Excel, Google Sheets y Numbers, con acentos correctos), en
  vez de `PhpSpreadsheet`. Si más adelante se necesita un `.xlsx` con
  formato/colores, se puede sustituir por `PhpSpreadsheet` sin cambiar el
  resto del sistema.
- **Autenticación**: contraseñas con `password_hash()`/`password_verify()`
  (bcrypt), protección CSRF en todos los formularios, sesiones PHP nativas.
- **Permisos por rol**: un Tutor solo ve/gestiona a sus estudiantes
  asignados; Coordinador y Administrador ven todo. Solo Administrador puede
  crear usuarios; Administrador y Coordinador pueden eliminar estudiantes.

## 6. Qué queda pendiente / sugerido como siguientes pasos

- Panel de administración de catálogos (carreras, grupos, materias, periodos)
  vía interfaz — hoy se gestionan directamente en `schema.sql` o por SQL.
  Es una extensión directa del mismo patrón CRUD usado en `estudiantes/`.
- Notificaciones por correo/SMS (hoy son internas, dentro del sistema).
- Edición/baja de usuarios desde la interfaz (hoy solo alta y listado).
- Gráfica histórica de asistencia/calificaciones por estudiante (con Chart.js,
  reutilizando el patrón ya usado en el dashboard).
- Tests automatizados (unitarios/integración) — las pruebas realizadas para
  esta entrega fueron manuales end-to-end vía `curl`.

---

## 7. Estructura del proyecto

```
sistema-tutorias/
├── config/db.php                  Conexión PDO
├── database/schema.sql            Esquema + datos semilla
├── includes/                      auth.php, functions.php, header.php, footer.php
├── login.php / logout.php / index.php
├── dashboard.php
├── estudiantes/                   listar, agregar, editar, eliminar, ficha
├── calificaciones/agregar.php
├── asistencia/pasar_lista.php
├── tutorias/                      listar, agregar
├── actividades/                   listar, agregar, completar
├── alertas/listar.php
├── notificaciones/listar.php
├── usuarios/                      listar, agregar
├── reportes/                      index, estudiante (PDF/imprimible), exportar_excel (CSV)
├── cron/generar_notificaciones.php
└── assets/css/estilos.css
```
