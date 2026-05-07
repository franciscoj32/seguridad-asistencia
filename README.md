# Seguridad Asistencia

Sistema de asistencia geolocalizada para empresas de resguardo, vigilancia y seguridad privada.

## Objetivo

Construir una solucion con:

- `backend/`: API Laravel 12 + panel administrativo con Filament
- `mobile/`: aplicacion Flutter para agentes de seguridad
- `docs/`: documentacion funcional y tecnica
- `docker/`: configuracion de contenedores para entorno principal

## Principios del proyecto

- La validacion real de asistencia ocurre en backend.
- La app movil nunca marca una asistencia como valida por si sola.
- El proyecto no depende de Laragon como entorno principal.
- El backend se ejecuta en contenedores Docker sobre WSL2.
- La app movil se desarrolla en Windows host con Flutter.

## Fases iniciales

1. Analisis, estructura y documentacion base.
2. Backend Laravel 12 con Docker, PostgreSQL y PostGIS.
3. Modelo de datos, migraciones y seeders.
4. API de autenticacion, asistencia y coordinacion.
5. Geocerca, pruebas y trazabilidad.
6. Panel administrativo con Filament.
7. App Flutter para agentes.

## Estructura inicial

```text
backend/
mobile/
docs/
docker/
MEMORY.md
README.md
```

## Estado actual

Se completo la estructura inicial del repositorio y la documentacion base de la fase 1.

Tambien quedo listo el backend base de la fase 2 con:

- Laravel 12 en `backend/`
- Docker Compose
- PHP 8.4 + Nginx
- PostgreSQL 16 + PostGIS 3.5
- Sanctum
- Roles base con `spatie/laravel-permission`

El siguiente paso es formalizar las migraciones del dominio a partir del modelo propuesto en `docs/03-modelo-base-datos.md`.
