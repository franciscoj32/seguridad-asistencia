# API endpoints

## Criterios generales

- todas las validaciones criticas ocurren en backend
- la API sera la fuente unica de verdad para autenticacion, asignaciones y asistencia
- las rutas se protegeran con Sanctum y permisos por rol
- la primera implementacion ya usa grupos `agent`, `coordinator` y `admin`

## Auth

- `POST /api/login`
- `POST /api/logout`
- `GET /api/me`

## Agente

- `GET /api/agent/dashboard`
- `GET /api/agent/current-assignment`
- `POST /api/agent/check-in`
- `POST /api/agent/check-out`
- `GET /api/agent/attendance-history`

## Coordinador

- `GET /api/coordinator/agents`
- `POST /api/coordinator/agents`
- `POST /api/coordinator/assign-agent`
- `POST /api/coordinator/manual-attendance`
- `GET /api/coordinator/attendance`

## Administrador

- CRUD `companies`
- CRUD `work_points`
- CRUD `users`
- CRUD `shifts`
- `GET /api/admin/reports`

## Campos de seguridad y trazabilidad esperados

En operaciones sensibles se esperara capturar:

- token de usuario autenticado
- IP
- user agent
- identificador de dispositivo cuando aplique
- coordenadas GPS para marcaciones

## Estado actual

Ya estan implementados:

- autenticacion con `POST /api/login`, `POST /api/logout` y `GET /api/me`
- endpoints base de agente
- endpoints base de coordinador
- CRUD base administrativo para empresas, puntos, usuarios y turnos
