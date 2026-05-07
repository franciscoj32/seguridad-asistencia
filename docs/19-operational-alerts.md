# Operational alerts como capa automatica operacional

## Objetivo

Introducir `operational_alerts` como entidad operacional real derivada de eventos del sistema.

Principio:

- evento origen: `attendance`, `incident`, `supervision_visit`, `coverage`, `assignment`
- alerta generada: `operational_alert`

La alerta no es solo una notificacion. Es un registro operativo trazable con estado, severidad y reaccion.

## Implementado

### Dominio

- tabla `operational_alerts`
- modelo `OperationalAlert`
- validador `OperationalAlertValidator`
- servicio `OperationalAlertGenerator`
- servicio `OperationalAlertManager`

Campos base:

- `company_id`
- `type`
- `severity`
- `status`
- `title`
- `message`
- `source_type`
- `source_id`
- `site_id nullable`
- `post_id nullable`
- `agent_id nullable`
- `coordinator_id nullable`
- `triggered_at`
- `acknowledged_at nullable`
- `acknowledged_by_user_id nullable`
- `resolved_at nullable`
- `resolved_by_user_id nullable`
- `metadata_json nullable`

### Catálogos cerrados

Severidad:

- `info`
- `warning`
- `high`
- `critical`

Estados:

- `abierta`
- `reconocida`
- `en_proceso`
- `resuelta`
- `descartada`

Tipos iniciales:

- `ausencia`
- `salida_anticipada`
- `gps_fuera_radio`
- `incidente_critico`
- `supervision_vencida`
- `puesto_sin_cobertura`
- `coordinador_sin_cobertura`
- `otro`

## Reglas iniciales implementadas

### 1. incidente_critico

Si `Incident.severity = critica`, se genera automaticamente una alerta:

- tipo `incidente_critico`
- severidad `critical`

Se engancha desde el guardado del `Incident`.

### 2. salida_anticipada

Si un `AttendanceRecord` tipo `check_out` queda al menos `30 minutos` antes del fin esperado del turno, se genera automaticamente:

- tipo `salida_anticipada`
- severidad `warning`

Se engancha desde el guardado del `AttendanceRecord`.

### 3. puesto_sin_cobertura

Se implemento como regla de barrido controlado, no realtime:

- comando `php artisan app:generate-operational-alerts`
- recorre `posts` activos con `legacy_work_point_id`
- si no encuentra `agent_assignments` legacy vigentes, genera:
  - tipo `puesto_sin_cobertura`
  - severidad `high`

## Deduplicacion

Para evitar ruido:

- no se crea una nueva alerta abierta para la misma combinacion `type + source_type + source_id`
- si ya existe una alerta activa, se reutiliza
- solo despues de `resuelta` o `descartada` podria volver a generarse una nueva para el mismo origen

## Trazabilidad operacional

Se implemento:

- reconocer alerta
- resolver alerta
- descartar alerta

Cada cambio conserva:

- `acknowledged_at`
- `acknowledged_by_user_id`
- `resolved_at`
- `resolved_by_user_id`

## Filament

Se agrego:

- `OperationalAlertResource`
- navegacion `Alertas`
- label `Alertas operativas`

Visibilidad:

- `super_admin`: ve todo
- `admin`, `admin_empresa`, `jefe_operaciones`: ven por empresa/contexto permitido
- `coordinator` y variantes: solo alertas dentro de su cobertura vigente

Filtros:

- empresa
- severidad
- estado
- tipo
- fecha
- coordinador
- agente
- sede
- puesto

Acciones:

- `Reconocer`
- `Resolver`

## Riesgos y limites actuales

- `puesto_sin_cobertura` aun depende de compatibilidad legacy con `agent_assignments`
- `salida_anticipada` usa una regla fija de `30 minutos`; todavia no es parametrica por empresa
- no hay `websocket`, `push`, `colas distribuidas` ni infraestructura realtime
- `supervision_vencida`, `coordinador_sin_cobertura` y `gps_fuera_radio` aun estan definidos pero no disparados automaticamente

## Pendiente siguiente

### Reglas adicionales

Falta implementar de forma automatica:

- `gps_fuera_radio`
- `supervision_vencida`
- `coordinador_sin_cobertura`
- `ausencia`

### API movil

Falta exponer:

- consulta de alertas operativas para coordinador
- acciones de reconocer / resolver desde movil
- futura reaccion operacional en app

### Notificaciones futuras

La arquitectura ya queda lista para luego conectar:

- push mobile
- colas
- confirmaciones de entrega
- notificaciones por cobertura
