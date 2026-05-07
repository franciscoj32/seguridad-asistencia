# Cobertura real de coordinadores

## Objetivo

Introducir `coordinator_scope_assignments` como capa canonica de alcance operativo del coordinador para dejar atras el alcance amplio por empresa y preparar:

- cobertura por zona
- cobertura por sede
- cobertura por puesto
- vigencia temporal real
- aislamiento multiempresa

## Implementado

### Dominio

- migracion `coordinator_scope_assignments`
- modelo `CoordinatorScopeAssignment`
- servicio `CoordinatorScopeAssignmentValidator`
- servicio `CoordinatorScopeResolver`

### Reglas cerradas

- `company_id` directo y obligatorio
- `coordinator_id` referencia a `coordinator_profiles`
- `scope_type` canonico:
  - `zone`
  - `site`
  - `post`
- estados canonicos:
  - `vigente`
  - `finalizado`
  - `suspendido`
  - `cancelado`

### Validaciones de dominio

- si `scope_type = zone`, `zone_id` es obligatorio y `site_id`/`post_id` deben quedar vacios
- si `scope_type = site`, `site_id` es obligatorio y `zone_id`/`post_id` deben quedar vacios
- si `scope_type = post`, `post_id` es obligatorio y `zone_id`/`site_id` deben quedar vacios
- el coordinador debe pertenecer a la misma empresa de la cobertura
- la zona, sede o puesto deben pertenecer a la misma empresa
- no se permiten solapamientos conflictivos para el mismo coordinador y mismo alcance

### Resolver de alcance

`CoordinatorScopeResolver` ya responde:

- que zonas cubre un coordinador
- que sedes cubre un coordinador
- que puestos cubre un coordinador
- si puede operar sobre un puesto especifico
- que `work_points` legacy quedan cubiertos por los `posts` visibles
- que agentes quedan visibles segun asignaciones legacy vigentes sobre esos `work_points`

Reglas de expansion:

- cobertura por zona incluye sus sedes y puestos
- cobertura por sede incluye sus puestos
- cobertura por puesto solo incluye ese puesto

## Visibilidad operativa conectada

Ya se conecto la cobertura vigente del coordinador con:

- `PostResource`
- `AgentProfileResource`
- `AttendanceRecordResource`
- endpoints legacy del `CoordinatorController`

### Regla aplicada

- `super_admin` mantiene visibilidad global
- `admin` mantiene visibilidad global
- `admin_empresa` mantiene visibilidad por empresa
- `coordinator` y variantes solo ven registros dentro de su cobertura vigente

### Puente legacy usado

Mientras sigan activos `agent_assignments` y `attendance_records` legacy:

- los puestos visibles salen de `CoordinatorScopeResolver`
- esos `posts` se traducen a `legacy_work_point_id`
- los agentes visibles se derivan de `agent_assignments` vigentes en esos `work_points`
- las asistencias visibles se filtran por `work_point_id` dentro de esa cobertura

## Limitacion actual explicitada

La visibilidad de agentes aun depende de que exista:

- `post.legacy_work_point_id`
- `agent_assignments` vigentes sobre ese `work_point`

Si un `post` nuevo aun no esta enlazado a un `work_point` legacy, no aportara visibilidad sobre agentes ni asistencias antiguas hasta completar esa compatibilidad temporal.

## Filament

Se agrego:

- recurso `CoordinatorScopeAssignmentResource`
- navegacion en `Cobertura`
- label `Cobertura de coordinadores`

Filtros disponibles:

- empresa
- coordinador
- tipo
- estado
- vigencia

La tabla diferencia:

- estado de negocio
- vigencia temporal

## Que NO se conecto todavia

Para no mezclar fases, esta cobertura aun no reemplaza:

- asignaciones legacy
- consultas de asistencia legacy
- vistas legacy de coordinador
- revisiones manuales legacy

## Siguiente conexion natural

Usar `CoordinatorScopeResolver` para controlar:

- puestos visibles por coordinador
- agentes visibles por coordinador
- asistencias revisables por coordinador
- alertas atendibles por coordinador
- supervisiones registrables por coordinador
- incidencias visibles bajo alcance

## Riesgos pendientes

- coexistencia temporal con flujos legacy basados en `AgentAssignment.coordinator_id`
- necesidad futura de definir si ciertos solapamientos redundantes entre zona y sede deben permitirse o advertirse
- futuras reglas de precedencia si un coordinador tiene multiples coberturas activas con distinta prioridad
