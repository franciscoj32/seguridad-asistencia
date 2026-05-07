# Modelo operativo v3 refinado y normalizado

## Objetivo

Definir una arquitectura operacional limpia, escalable y trazable para una plataforma de seguridad privada, separando de forma explícita:

- identidad técnica
- estructura organizacional
- planificación
- ejecución operativa real
- supervisión
- asistencia
- relevos
- alertas automáticas
- incidencias humanas
- auditoría

Este documento cierra decisiones duras para evitar crecer sobre un modelo ambiguo.

## Decisiones duras cerradas

### 1. Qué tabla representa planificación

La planificación queda en:

- `planned_coverages`

Responsabilidad:

- representar lo programado antes de la operación
- no representa ejecución real
- no representa asistencia

### 2. Qué tabla representa ejecución real

La ejecución real queda en:

- `agent_post_assignments`

Responsabilidad:

- representar quién cubrió realmente qué puesto y en qué franja
- soportar reasignaciones, cobertura efectiva y cambios en campo
- ser histórica

### 3. Qué tabla representa cobertura del coordinador

La cobertura del coordinador queda en:

- `coordinator_scope_assignments`

Responsabilidad:

- definir el alcance operativo vigente del coordinador
- limitar permisos reales sobre sedes, puestos, agentes y eventos

### 4. Qué tabla representa asistencia

La asistencia queda en:

- `attendance_records`

Responsabilidad:

- guardar únicamente eventos de marcación de asistencia del agente
- entrada
- salida
- salida anticipada
- marcación manual validada

No debe absorber:

- rondas
- visitas de supervisión
- relevos
- incidencias

### 5. Qué tabla representa rondas y supervisiones

Las rondas y supervisiones quedan en:

- `supervision_visits`
- `supervision_visit_checklists`
- `supervision_visit_checklist_items`

Responsabilidad:

- registrar actividad de supervisión del coordinador
- conservar hallazgos, checklist, ubicación y evidencia

### 6. Qué tabla representa relevos

Los relevos quedan en:

- `reliefs`

Responsabilidad:

- registrar reemplazos reales entre agentes
- distinguir relevo programado y relevo reactivo

### 7. Qué tabla representa alertas automáticas

Las alertas automáticas quedan en:

- `operational_alerts`

Responsabilidad:

- representar señales generadas por reglas del sistema
- no confundirlas con incidentes reportados manualmente

### 8. Qué tabla representa incidencias o novedades humanas

Las incidencias humanas quedan en:

- `incidents`

Responsabilidad:

- registrar hechos operativos reportados por agente o coordinador
- representar novedad humana, no alarma técnica

### 9. Qué debe quedarse en attendance_records y qué debe separarse

Debe quedarse en `attendance_records`:

- entrada
- salida
- salida anticipada
- geolocalización de la marcación
- validación de geocerca
- dispositivo utilizado
- revisión posterior de la marcación si aplica

Debe salir de `attendance_records`:

- rondas
- supervisiones
- relevos
- incidentes humanos
- checklist
- alertas automáticas

### 10. Cómo quedan permisos por rol y capacidad

Se separan:

- rol
- capacidad
- alcance

El rol define el tipo de actor.
La capacidad define qué puede hacer.
El alcance define dónde puede hacerlo.

## Entidades definitivas

## Núcleo de identidad

### users

Representa identidad técnica.

Uso:

- login web
- login móvil
- autenticación
- estado de acceso

No representa por sí solo comportamiento operativo.

Campos clave:

- id
- name
- email nullable
- username nullable
- phone nullable
- password
- is_active
- last_login_at nullable
- created_at
- updated_at

### roles / permissions

Se mantiene `spatie/laravel-permission`.

Roles objetivo:

- `super_admin`
- `admin_empresa`
- `jefe_operaciones`
- `coordinador_zonal`
- `coordinador_campo`
- `agente`

## Estructura organizacional

### companies

Cliente o institución principal.

### sites

Sede o sub sede funcional.

Campos clave:

- id
- company_id
- parent_site_id nullable
- zone_id nullable
- code
- name
- type
- address nullable
- latitude nullable
- longitude nullable
- contact_name nullable
- contact_phone nullable
- is_active

### posts

Puesto operativo real.

Campos clave:

- id
- site_id
- zone_id nullable
- service_contract_id nullable
- code
- name
- type
- address nullable
- latitude
- longitude
- allowed_radius_meters
- is_active

### zones

Capa opcional de agrupación geográfica u operacional.

Campos clave:

- id
- company_id nullable
- code
- name
- description nullable
- is_active

### service_contracts

Servicio contratado.

Campos clave:

- id
- company_id
- site_id nullable
- name
- description nullable
- starts_at
- ends_at nullable
- status
- notes nullable

## Actores operativos

### agent_profiles

Representa personal operativo agente.

Campos clave:

- id
- user_id
- company_id nullable
- base_site_id nullable
- document_type nullable
- document_number nullable
- code nullable
- status
- internal_rank nullable
- emergency_contact_name nullable
- emergency_contact_phone nullable
- hire_date nullable
- discharge_date nullable
- is_active

### coordinator_profiles

Representa personal operativo de supervisión.

Campos clave:

- id
- user_id
- company_id nullable
- base_site_id nullable
- document_type nullable
- document_number nullable
- code nullable
- status
- internal_rank nullable
- command_level nullable
- is_active

## Planificación

### shifts

Catálogo reusable de turnos.

Campos clave:

- id
- company_id nullable
- name
- start_time
- end_time
- tolerance_minutes
- crosses_midnight
- is_active

### planned_coverages

Tabla definitiva de planificación.

Campos clave:

- id
- agent_id
- post_id
- shift_id nullable
- starts_at
- ends_at
- planned_by_user_id
- status
- notes nullable
- created_at
- updated_at

Estados sugeridos:

- borrador
- planificado
- confirmado
- cancelado
- reemplazado

## Ejecución operativa real

### agent_post_assignments

Tabla definitiva de ejecución real.

Campos clave:

- id
- planned_coverage_id nullable
- agent_id
- post_id
- shift_id nullable
- coordinator_id nullable
- starts_at
- ends_at nullable
- assignment_status
- source
- notes nullable
- created_by_user_id nullable
- created_at
- updated_at

Estados sugeridos:

- vigente
- finalizado
- reemplazado
- observado
- cancelado

Fuentes sugeridas:

- planificado
- manual
- relevo
- contingencia

### coordinator_scope_assignments

Tabla definitiva de cobertura del coordinador.

Campos clave:

- id
- coordinator_id
- scope_type
- zone_id nullable
- site_id nullable
- post_id nullable
- starts_at
- ends_at nullable
- assignment_status
- priority nullable
- notes nullable
- created_by_user_id nullable
- created_at
- updated_at

Estados sugeridos:

- vigente
- finalizado
- suspendido
- cancelado

## Asistencia

### attendance_records

Tabla definitiva de asistencia.

Campos clave:

- id
- agent_id
- post_id
- site_id nullable
- assignment_id nullable
- check_type
- marked_at
- latitude
- longitude
- gps_accuracy nullable
- distance_from_post
- device_id nullable
- source
- status
- photo_path nullable
- validation_result_json nullable
- is_early_checkout default false
- early_checkout_minutes nullable
- early_checkout_reason nullable
- early_checkout_note nullable
- requires_coordinator_review default false
- review_status nullable
- reviewed_by_coordinator_id nullable
- reviewed_at nullable
- created_at
- updated_at

Tipos definitivos:

- `check_in`
- `check_out`

Estados definitivos:

- `valid`
- `out_of_radius`
- `manual`
- `observed`
- `late`
- `pending_review`

Decisión:

- no usar esta tabla para `rounds`
- no usar esta tabla para `reliefs`

### attendance_reviews

Nueva tabla recomendada para no sobrecargar `attendance_records`.

Campos clave:

- id
- attendance_record_id
- coordinator_id
- action
- previous_status nullable
- new_status nullable
- reason
- notes nullable
- created_at

Acciones sugeridas:

- aprobar_salida_anticipada
- observar
- validar_manual
- rechazar_revision

### manual_attendance_logs

Se mantiene como bitácora especializada de intervención manual.

## Supervisión y rondas

### supervision_visits

Tabla definitiva de supervisión.

Campos clave:

- id
- coordinator_id
- coordinator_scope_assignment_id nullable
- site_id
- post_id nullable
- visited_at
- latitude nullable
- longitude nullable
- result
- notes nullable
- evidence_count default 0
- created_at
- updated_at

Resultados sugeridos:

- conforme
- observado
- crítico

### checklist_templates

Plantillas reutilizables.

Campos clave:

- id
- company_id nullable
- name
- description nullable
- is_active

### checklist_template_items

Ítems de plantilla.

Campos clave:

- id
- checklist_template_id
- code
- label
- item_type
- is_required
- sort_order

### supervision_visit_checklists

Instancia aplicada de checklist en una visita.

Campos clave:

- id
- supervision_visit_id
- checklist_template_id
- created_at

### supervision_visit_checklist_items

Resultado por ítem.

Campos clave:

- id
- supervision_visit_checklist_id
- checklist_template_item_id
- value
- observation nullable
- evidence_path nullable

## Relevos

### reliefs

Tabla definitiva de relevos.

Campos clave:

- id
- post_id
- outgoing_agent_id nullable
- incoming_agent_id
- coordinator_id nullable
- source_assignment_id nullable
- target_assignment_id nullable
- relief_type
- scheduled_at
- occurred_at nullable
- status
- notes nullable
- created_at
- updated_at

Tipos sugeridos:

- programado
- reactivo
- contingencia
- salida_anticipada

Estados sugeridos:

- pendiente
- realizado
- tardio
- no_realizado
- observado

## Alertas automáticas

### operational_alerts

Tabla definitiva de alertas automáticas.

Campos clave:

- id
- type
- company_id
- site_id nullable
- post_id nullable
- agent_id nullable
- coordinator_id nullable
- attendance_record_id nullable
- incident_id nullable
- severity
- title
- message
- status
- acknowledged_by_user_id nullable
- acknowledged_at nullable
- resolved_by_user_id nullable
- resolved_at nullable
- created_at
- updated_at

Tipos definitivos:

- early_checkout
- late_checkin
- outside_geofence
- missed_checkin
- manual_attendance
- incident_reported
- device_change

## Incidencias humanas

### incidents

Tabla definitiva de incidencias o novedades humanas.

Campos clave:

- id
- reporter_user_id
- company_id
- site_id nullable
- post_id nullable
- agent_id nullable
- coordinator_id nullable
- type
- severity
- occurred_at
- description
- status
- evidence_path nullable
- metadata_json nullable
- reviewed_by_user_id nullable
- reviewed_at nullable
- created_at
- updated_at

Estados sugeridos:

- abierto
- en_revision
- resuelto
- cerrado
- descartado

## Dispositivos y auditoría

### devices

Tabla definitiva de control de dispositivos.

Campos clave:

- id
- user_id
- device_uuid
- platform
- model nullable
- app_version nullable
- is_primary
- status
- approved_by_user_id nullable
- approved_at nullable
- last_seen_at nullable
- created_at
- updated_at

Estados definitivos:

- pendiente
- aprobado
- bloqueado
- reemplazado

### audit_logs

Bitácora general.

Debe seguir capturando:

- actor
- acción
- entidad afectada
- cambios anteriores
- cambios nuevos
- IP
- user agent

## Relaciones definitivas

- `companies` 1:N `sites`
- `sites` 1:N `sites` por `parent_site_id`
- `companies` 1:N `zones`
- `sites` N:1 `zones`
- `posts` N:1 `sites`
- `posts` N:1 `zones`
- `service_contracts` N:1 `companies`
- `service_contracts` N:1 `sites`
- `posts` N:1 `service_contracts`
- `users` 1:1 `agent_profiles`
- `users` 1:1 `coordinator_profiles`
- `users` 1:N `devices`
- `agent_profiles` 1:N `planned_coverages`
- `posts` 1:N `planned_coverages`
- `agent_profiles` 1:N `agent_post_assignments`
- `posts` 1:N `agent_post_assignments`
- `coordinator_profiles` 1:N `coordinator_scope_assignments`
- `zones` 1:N `coordinator_scope_assignments`
- `sites` 1:N `coordinator_scope_assignments`
- `posts` 1:N `coordinator_scope_assignments`
- `agent_post_assignments` 1:N `attendance_records`
- `attendance_records` 1:N `attendance_reviews`
- `attendance_records` 1:0..1 `manual_attendance_logs`
- `coordinator_profiles` 1:N `supervision_visits`
- `supervision_visits` 1:N `supervision_visit_checklists`
- `supervision_visit_checklists` 1:N `supervision_visit_checklist_items`
- `posts` 1:N `reliefs`
- `users` 1:N `incidents` como reportante
- `operational_alerts` N:1 `attendance_records`
- `operational_alerts` N:1 `incidents`

## Diagrama ER lógico

```text
users
|- agent_profiles
|- coordinator_profiles
|- devices
|- audit_logs

companies
|- zones
|- sites
   |- sites (sub sedes)
   |- service_contracts
   |- posts

zones
|- sites
|- posts
|- coordinator_scope_assignments

posts
|- planned_coverages
|- agent_post_assignments
|- attendance_records
|- reliefs
|- supervision_visits
|- incidents

shifts
|- planned_coverages
|- agent_post_assignments

planned_coverages
|- agent_post_assignments

agent_post_assignments
|- attendance_records
|- reliefs

coordinator_scope_assignments
|- supervision_visits

attendance_records
|- attendance_reviews
|- manual_attendance_logs
|- operational_alerts

supervision_visits
|- supervision_visit_checklists
   |- supervision_visit_checklist_items

incidents
|- operational_alerts
```

## Permisos por rol y capacidad

## Regla general

Permiso efectivo = rol + capacidad + alcance vigente

### super_admin

Capacidades:

- gestionar plataforma global
- ver todas las empresas
- configurar catálogos globales
- ver auditoría global

### admin_empresa

Capacidades:

- gestionar empresas bajo su alcance
- gestionar sedes, puestos, contratos y turnos
- registrar coordinadores
- registrar agentes
- ver toda la operación de su empresa
- resolver alertas

### jefe_operaciones

Capacidades:

- ver programación
- reasignar cobertura
- validar incidencias críticas
- aprobar cambios operativos mayores

### coordinador_zonal

Capacidades:

- operar sobre cobertura vigente de zona, sede o puesto
- ver agentes dentro de su alcance
- registrar supervisiones
- registrar incidencias
- validar salidas anticipadas
- solicitar o ejecutar relevos autorizados
- realizar marcación manual auditada

### coordinador_campo

Capacidades:

- similares al coordinador zonal pero con alcance más acotado
- sin capacidad de administrar estructura

### agente

Capacidades:

- login móvil
- ver su puesto y turno
- marcar entrada/salida
- justificar salida anticipada
- reportar incidencia

## Cambios necesarios en Laravel

### Backend y dominio

- dejar de tratar `work_points` como entidad final
- introducir nuevas entidades Eloquent:
  - `Site`
  - `Post`
  - `Zone`
  - `ServiceContract`
  - `PlannedCoverage`
  - `AgentPostAssignment`
  - `CoordinatorScopeAssignment`
  - `Relief`
  - `AttendanceReview`
  - `OperationalAlert`
  - `SupervisionVisit`
  - `ChecklistTemplate`
  - `ChecklistTemplateItem`
  - `SupervisionVisitChecklist`
  - `SupervisionVisitChecklistItem`
- mantener `User`, `AgentProfile`, `CoordinatorProfile`, `Device`, `AuditLog`

### Servicios de dominio

Crear servicios o actions específicos:

- `PlanCoverageAction`
- `AssignAgentToPostAction`
- `AssignCoordinatorScopeAction`
- `RegisterAttendanceAction`
- `ReviewAttendanceAction`
- `RegisterReliefAction`
- `RegisterIncidentAction`
- `CreateOperationalAlertAction`
- `RegisterSupervisionVisitAction`

### Políticas

Reforzar políticas por alcance operativo, no solo por rol.

## Cambios necesarios en Filament

### Navegación Admin

- Empresas
- Zonas
- Sedes
- Puestos
- Servicios contratados
- Coordinadores
- Agentes
- Turnos
- Programación
- Cobertura operativa
- Relevos
- Asistencia
- Alertas operativas
- Incidencias
- Supervisiones
- Auditoría
- Configuración

### Navegación Coordinador

- Mi cobertura
- Mis sedes
- Mis puestos
- Mis agentes
- Alertas operativas
- Registrar supervisión
- Registrar relevo
- Registrar incidencia
- Revisar asistencia
- Validar salidas anticipadas
- Marcación manual

### Regla de diseño

- `Usuarios` deja de mezclar agentes con cuentas administrativas
- `Agentes` debe ser módulo propio
- `Coordinadores` debe ser módulo propio

## Cambios necesarios en Flutter

### App Agente

Agregar:

- ver puesto actual
- ver turno actual
- marcar entrada
- marcar salida
- flujo de salida anticipada
- registrar incidencia
- ver estado de revisión de eventos relevantes

### App Coordinador

Agregar modo coordinador con:

- ver cobertura vigente
- ver alertas operativas
- ver sedes y puestos bajo cobertura
- registrar supervisión
- completar checklist
- adjuntar evidencia
- registrar incidencia
- validar salida anticipada
- gestionar relevo
- marcación manual autorizada

### Arquitectura cliente

Separar en app:

- módulo agente
- módulo coordinador
- sesión y capacidades según rol

## APIs necesarias

## Auth

- `POST /api/login`
- `POST /api/logout`
- `GET /api/me`

## Agente móvil

- `GET /api/agent/dashboard`
- `GET /api/agent/current-assignment`
- `POST /api/agent/check-in`
- `POST /api/agent/check-out`
- `POST /api/agent/early-checkout`
- `POST /api/agent/incidents`
- `GET /api/agent/attendance-history`

## Coordinador móvil/web

- `GET /api/coordinator/dashboard`
- `GET /api/coordinator/scope`
- `GET /api/coordinator/posts`
- `GET /api/coordinator/agents`
- `POST /api/coordinator/attendance/manual`
- `POST /api/coordinator/attendance/{attendance}/review`
- `POST /api/coordinator/supervision-visits`
- `POST /api/coordinator/incidents`
- `POST /api/coordinator/reliefs`
- `GET /api/coordinator/operational-alerts`
- `POST /api/coordinator/operational-alerts/{alert}/acknowledge`

## Admin / operaciones

- CRUD `companies`
- CRUD `zones`
- CRUD `sites`
- CRUD `posts`
- CRUD `service-contracts`
- CRUD `coordinators`
- CRUD `agents`
- CRUD `shifts`
- CRUD `planned-coverages`
- CRUD `coordinator-scope-assignments`
- reportes y auditoría

## Orden de implementación

### Fase 1. Congelar semántica

- aprobar este modelo v3
- aprobar nombres canónicos
- aprobar límites entre planificación, ejecución, asistencia y supervisión

### Fase 2. Estructura base nueva

- crear `sites`
- crear `posts`
- crear `zones`
- crear `service_contracts`
- mantener `work_points` temporalmente solo por compatibilidad

### Fase 3. Cobertura operativa

- crear `planned_coverages`
- crear `agent_post_assignments`
- crear `coordinator_scope_assignments`
- crear `reliefs`

### Fase 4. Asistencia reforzada

- adaptar `attendance_records` a `post_id`
- crear `attendance_reviews`
- mantener `manual_attendance_logs`
- crear `operational_alerts`

### Fase 5. Supervisión e incidencias

- crear `supervision_visits`
- crear estructura de checklist
- crear `incidents`

### Fase 6. Panel Filament

- separar `Agentes`, `Coordinadores`, `Usuarios`
- reordenar navegación por rol
- introducir dashboards operativos

### Fase 7. App móvil

- reforzar modo agente
- introducir modo coordinador
- incorporar incidentes, revisiones y supervisión

## Riesgos de migración

### 1. Mezcla temporal de modelo viejo y nuevo

Riesgo:

- convivir con `work_points` y `posts`

Mitigación:

- usar migración por fases con compatibilidad temporal
- no borrar `work_points` hasta cerrar APIs y panel

### 2. Duplicidad entre planificación y ejecución

Riesgo:

- que equipos sigan usando `planned_coverages` como si fuera ejecución real

Mitigación:

- nombres claros
- reglas de dominio estrictas
- UI diferenciada

### 3. Permisos mal acotados

Riesgo:

- coordinadores viendo o modificando recursos fuera de su cobertura

Mitigación:

- políticas por alcance vigente
- filtros obligatorios por `coordinator_scope_assignments`

### 4. Sobrecarga de attendance_records

Riesgo:

- volver a meter rondas, relevos e incidentes allí

Mitigación:

- mantener frontera semántica estricta

### 5. Impacto móvil

Riesgo:

- asumir que la app actual de agente soporta coordinador sin rediseño

Mitigación:

- introducir capacidades por módulo
- no reciclar pantallas sin separar flujos

## Recomendación final

No implementar migraciones masivas todavía.

La siguiente acción correcta es:

1. aprobar este v3 refinado
2. convertirlo en plan de migración técnico
3. mapear tablas actuales contra nuevas entidades
4. recién después comenzar la implementación por fases
