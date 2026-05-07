# Decisiones tecnicas

## Arquitectura

- repositorio unico para backend, mobile y documentacion
- backend desacoplado mediante API
- panel administrativo dentro del backend Laravel con Filament
- panel web inicial montado con `Filament 5` en la ruta `/admin`
- autenticacion del panel separada de Sanctum, usando sesion web de Laravel

## Entorno de desarrollo

- backend principal sobre Docker Desktop con motor Linux
- soporte de virtualizacion mediante WSL2
- Flutter y toolchain Android en Windows host
- SDK de Flutter administrado con `Puro`
- stack backend inicial con `PHP 8.4`, `Nginx`, `PostgreSQL 16` y `PostGIS 3.5`
- puertos locales iniciales: `8088` para web y `5438` para PostgreSQL
- en Windows con bind mounts, el contenedor `app` aplica permisos de escritura sobre `storage/` y `bootstrap/cache/` al iniciar

## Base de datos

- PostgreSQL como motor principal
- PostGIS como extension prioritaria para geocerca
- calculo de distancia en backend y/o funciones geoespaciales confiables

## Seguridad

- Laravel Sanctum para autenticacion API
- roles y permisos desde backend
- auditoria para operaciones criticas
- no confiar unicamente en coordenadas enviadas por frontend
- paquete de permisos elegido: `spatie/laravel-permission`
- middleware API por rol usando aliases `role`, `permission` y `role_or_permission`
- acceso al panel Filament habilitado solo para usuarios activos con rol `admin` o `coordinator`
- el recurso de asistencias del panel se deja inicialmente en modo lectura para proteger la trazabilidad

## Mantenibilidad

- documentacion obligatoria por fase
- `MEMORY.md` como bitacora operativa de continuidad
- logica critica encapsulada en servicios y acciones de dominio
- validaciones centralizadas en backend
- primera extraccion de logica de geocerca en `app/Services/GeoFenceService.php`
- recursos Filament base creados para `companies`, `work_points`, `users`, `shifts`, `agent_assignments` y `attendance_records`
- widget inicial de dashboard con metricas operativas diarias
- proyecto Flutter base creado en `mobile/` con package id `com.seguridadasistencia`
