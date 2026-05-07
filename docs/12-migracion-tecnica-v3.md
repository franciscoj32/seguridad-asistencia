# Migracion tecnica v3

## Objetivo

Convertir el modelo operativo v3 aprobado en un plan tecnico real de migracion e implementacion, con:

- fases pequenas y auditables
- compatibilidad temporal controlada
- minima deuda tecnica
- transicion sin downtime relevante
- salida limpia del modelo basado en `work_points`

Este documento ya no discute arquitectura conceptual. Define como pasar del estado actual al modelo v3 sin mezclar nuevamente dominios.

## Estado actual real del proyecto

Hoy el sistema ya tiene en produccion de desarrollo estas tablas base:

- `users`
- `companies`
- `work_points`
- `agent_profiles`
- `coordinator_profiles`
- `shifts`
- `devices`
- `system_settings`
- `agent_assignments`
- `shift_assignments`
- `attendance_records`
- `manual_attendance_logs`
- `audit_logs`
- `roles` y `permissions`

Hoy tambien existe una implementacion funcional en:

- Laravel API
- panel Filament con recursos para `Users`, `Companies`, `WorkPoints`, `Shifts`, `AgentAssignments`, `AttendanceRecords`
- app Flutter enfocada solo en agente

## Principio rector de migracion

La migracion no debe intentar reemplazar todo de golpe.

Regla:

- primero se introduce el modelo nuevo
- luego se redirigen reglas de dominio y APIs
- despues se migra el panel
- al final se retira compatibilidad legacy

No se debe reutilizar `work_points` como si ya fuera `posts`.
Durante un tiempo conviviran ambos modelos, pero con un dueño semantico claro:

- `work_points` = legacy temporal
- `posts` = destino canonico

## Mapa modelo actual -> modelo v3

## Tablas que sobreviven casi intactas

- `users`
- `companies`
- `agent_profiles`
- `coordinator_profiles`
- `shifts`
- `devices`
- `manual_attendance_logs`
- `audit_logs`

Estas sobreviven, pero algunas requieren columnas adicionales o cambios de uso.

## Tablas actuales que cambian de rol

### `attendance_records`

Sobrevive, pero cambia semantica:

- deja de referenciar `work_point_id`
- pasa a referenciar `post_id`
- deja de ser un contenedor ambiguo
- queda limitada a asistencia real `check_in` y `check_out`

### `agent_profiles`

Sobrevive, pero deja de sentirse como extension decorativa de `users`.

Pasa a ser:

- entidad operativa visible en panel
- base del modulo `Agentes`

### `coordinator_profiles`

Sobrevive, pero pasa a ser:

- entidad operativa con alcance dinamico
- base del modulo `Coordinadores`

### `devices`

Sobrevive, pero cambia de registro pasivo a control operativo:

- aprobacion
- bloqueo
- reemplazo
- trazabilidad de enrolamiento

## Tablas actuales que deben reemplazarse

### `work_points` -> `posts`

Decision:

- `work_points` no se renombra en caliente
- se crea `posts` como tabla nueva y canonica
- `work_points` convivira temporalmente como fuente legacy

Razon:

- `work_points` mezcla sede y puesto
- un simple rename heredaria deuda semantica

### `agent_assignments` -> `agent_post_assignments`

Decision:

- `agent_assignments` queda congelada como legado operativo
- `agent_post_assignments` pasa a ser la tabla canonica de ejecucion real

### `shift_assignments`

Decision:

- no migra 1:1 al v3
- se absorbe funcionalmente entre `planned_coverages` y `agent_post_assignments`

Regla:

- si una fila representa planificacion, migra a `planned_coverages`
- si representa ejecucion vigente o historica, migra a `agent_post_assignments`

## Tablas nuevas del modelo v3

- `sites`
- `posts`
- `zones`
- `service_contracts`
- `planned_coverages`
- `agent_post_assignments`
- `coordinator_scope_assignments`
- `reliefs`
- `attendance_reviews`
- `operational_alerts`
- `supervision_visits`
- `checklist_templates`
- `checklist_template_items`
- `supervision_visit_checklists`
- `supervision_visit_checklist_items`
- `incidents`

## Tablas que coexistiran temporalmente

- `work_points` con `posts`
- `agent_assignments` con `agent_post_assignments`
- `shift_assignments` con `planned_coverages`
- APIs legacy de agente con APIs v3
- recursos Filament actuales con recursos v3 parciales

## Tablas que deben eliminarse despues

No se eliminan al inicio. Se eliminan solo cuando se cumplan estas condiciones:

- Flutter agente ya consume `posts`
- APIs legacy ya no reciben `work_point_id`
- Filament ya no muestra `WorkPoints`
- toda asistencia nueva ya referencia `post_id`
- reportes ya operan sobre tablas v3

Tablas candidatas a retiro:

- `work_points`
- `agent_assignments`
- `shift_assignments`

## Estrategia de compatibilidad temporal

## Regla general

Habra dos capas:

- capa canonica v3
- capa de compatibilidad legacy

La capa de compatibilidad debe ser explicita, corta y desechable.
No debe convertirse en la nueva arquitectura permanente.

## Compatibilidad para `work_points` -> `posts`

### Decision

No hacer rename directo.

Se hara esto:

1. crear `sites` y `posts`
2. migrar cada `work_point` actual a:
   - una `site` sintetica o real
   - un `post` asociado
3. guardar una referencia de trazabilidad

Campos recomendados en `posts` durante transicion:

- `legacy_work_point_id nullable`
- indice unico parcial si aplica

Regla:

- toda nueva logica de dominio usara `post_id`
- la compatibilidad legacy resolvera `work_point_id -> post_id`

### Adaptador temporal recomendado

Crear un servicio:

- `LegacyWorkPointResolver`

Responsabilidad:

- traducir `work_point_id` legacy a `post_id`
- exponer datos compatibles a endpoints viejos

No usar este adaptador dentro del dominio nuevo.
Solo en:

- controladores legacy
- jobs de backfill
- reportes temporales

## Compatibilidad para APIs

Decision:

- mantener endpoints actuales del agente mientras Flutter no migre
- introducir endpoints v3 versionados

Versionado sugerido:

- legacy actual: `/api/...`
- nuevo: `/api/v3/...`

Alternativa valida si prefieres menos ruptura:

- mantener `/api/agent/...`
- agregar version por header

Pero para esta migracion es mas limpia la ruta explicita `/api/v3`.

## Compatibilidad para Filament

Decision:

- no reemplazar todos los recursos en una sola iteracion
- introducir recursos v3 en paralelo
- ocultar recursos legacy gradualmente por rol

Secuencia:

1. agregar `Sites`, `Posts`, `Zones`
2. mantener `WorkPoints` solo para consulta temporal
3. cuando los flujos operativos queden en `posts`, retirar `WorkPoints`

## Compatibilidad para datos historicos

Regla:

- los registros historicos no se reescriben agresivamente si no hace falta
- se preserva trazabilidad original

Estrategia:

- agregar columnas nuevas nullable
- backfill progresivo
- al final endurecer constraints

Ejemplo:

- `attendance_records.post_id nullable` al inicio
- backfill desde `work_point_id`
- despues volver `post_id` obligatorio

## Plan tecnico por fases

## Fase 1. Estructura organizacional nueva

Objetivo:

- introducir la estructura `companies -> sites -> posts`
- dejar lista la salida de `work_points`

### Backend Laravel

Crear migraciones para:

- `sites`
- `zones`
- `service_contracts`
- `posts`

Agregar en `posts`:

- `legacy_work_point_id nullable`
- `site_id`
- `zone_id nullable`
- `service_contract_id nullable`
- `allowed_radius_meters`

Crear modelos Eloquent:

- `Site`
- `Zone`
- `ServiceContract`
- `Post`

Crear seeders y factories basicas.

Crear jobs de backfill:

- `BackfillSitesFromWorkPointsJob`
- `BackfillPostsFromWorkPointsJob`

### Reglas de datos

Mapeo minimo inicial:

- cada `work_point` actual genera un `post`
- si aun no existe criterio real de sedes, cada `company` puede recibir una `site` placeholder como:
  - `Base operativa inicial`

Mejor opcion si el negocio ya conoce sedes:

- cargar `sites` reales primero
- luego asignar `posts`

### Filament

Crear recursos:

- `SiteResource`
- `ZoneResource`
- `ServiceContractResource`
- `PostResource`

Mantener `WorkPointResource` visible solo para administracion y con etiqueta:

- `Puntos legacy`

### APIs

Agregar lectura v3:

- `GET /api/v3/posts`
- `GET /api/v3/sites`

Sin romper aun la app.

### Riesgos

- generar `sites` placeholder de mala calidad y luego tener que corregirlas
- perder claridad entre sede real y sede sintetica

### Mitigacion

- marcar `sites.origin = real|legacy_placeholder` si se desea
- no exponer sedes placeholder como estructura final sin validacion operacional

## Fase 2. Perfiles operativos, permisos y alcance

Objetivo:

- separar formalmente cuentas administrativas, agentes y coordinadores
- preparar permisos por capacidad y alcance

### Backend Laravel

Ampliar `agent_profiles`:

- `status`
- `internal_rank nullable`
- `base_site_id nullable`
- `discharge_date nullable`

Ampliar `coordinator_profiles`:

- `status`
- `internal_rank nullable`
- `base_site_id nullable`
- `command_level nullable`

Crear:

- `coordinator_scope_assignments`

Modelos nuevos:

- `CoordinatorScopeAssignment`

Definir policies por alcance:

- `ScopeAwarePolicy` base o trait comun

Capacidades recomendadas con Spatie:

- `manage.companies`
- `manage.sites`
- `manage.posts`
- `manage.agents`
- `manage.coordinators`
- `plan.coverages`
- `assign.agents`
- `assign.coordinator.scope`
- `attendance.review`
- `attendance.manual`
- `incident.create`
- `incident.review`
- `supervision.create`
- `relief.manage`
- `alert.resolve`

### Filament

Separar recursos:

- `Users` = solo cuentas administrativas y de acceso
- `Agents` = modulo propio
- `Coordinators` = modulo propio

Aplicar filtros por alcance en consultas de coordinador.

### APIs

Preparar `GET /api/me` enriquecido con:

- roles
- capacidades
- alcance resumido
- modo de app disponible

### Riesgos

- coordinadores viendo datos fuera de su cobertura
- agentes apareciendo mezclados en `Users`

### Mitigacion

- toda query operativa del coordinador debe filtrar por `coordinator_scope_assignments` vigente
- separar navegacion y policies al mismo tiempo

## Fase 3. Planificacion y ejecucion real

Objetivo:

- separar definitivamente lo planificado de lo ejecutado

### Backend Laravel

Crear:

- `planned_coverages`
- `agent_post_assignments`
- `reliefs`

Modelos nuevos:

- `PlannedCoverage`
- `AgentPostAssignment`
- `Relief`

Servicios de dominio:

- `PlanCoverageAction`
- `AssignAgentToPostAction`
- `RegisterReliefAction`

Observers o eventos:

- `AgentAssignedToPost`
- `ReliefRegistered`

Jobs futuros compatibles:

- deteccion de cobertura sin relevo
- alertas por asignacion sin check-in

### Mapeo desde tablas actuales

`agent_assignments` -> `agent_post_assignments`

Mapeo inicial:

- `agent_id` -> `agent_id`
- `work_point_id` -> resolver a `post_id`
- `coordinator_id` -> `coordinator_id`
- `shift_id` -> `shift_id`
- `assigned_from` -> `starts_at`
- `assigned_until` -> `ends_at`
- `is_active` -> `assignment_status`
- `notes` -> `notes`
- `created_by_user_id` -> `created_by_user_id`

`shift_assignments` -> `planned_coverages`

Mapeo inicial:

- `agent_id` -> `agent_id`
- `shift_id` -> `shift_id`
- `work_point_id` -> resolver a `post_id`
- `starts_on` -> `starts_at`
- `ends_on` -> `ends_at`
- `is_active` -> `status`
- `created_by_user_id` -> `planned_by_user_id`

### Regla critica

`planned_coverages` nunca debe alimentar asistencia de forma directa.
La asistencia debe colgar de:

- `agent_post_assignments`

### Filament

Recursos nuevos:

- `PlannedCoverageResource`
- `AgentPostAssignmentResource`
- `CoordinatorScopeAssignmentResource`
- `ReliefResource`

### APIs v3

- `GET /api/v3/agent/current-assignment`
- `GET /api/v3/coordinator/scope`
- `POST /api/v3/coordinator/reliefs`

### Riesgos

- que operadores usen `planned_coverages` como cobertura real
- duplicidad con `agent_post_assignments`

### Mitigacion

- UI y labels distintos:
  - `Programacion`
  - `Cobertura efectiva`
- constraints de dominio y validaciones de workflow

## Fase 4. Asistencia reforzada

Objetivo:

- modernizar asistencia sin volver a mezclar dominios

### Backend Laravel

Modificar `attendance_records` por etapas:

1. agregar columnas nuevas nullable:
   - `post_id`
   - `site_id`
   - `assignment_id`
   - `gps_accuracy nullable`
   - `distance_from_post nullable`
   - `photo_path nullable`
   - `validation_result_json nullable`
   - `is_early_checkout`
   - `early_checkout_minutes nullable`
   - `early_checkout_reason nullable`
   - `early_checkout_note nullable`
   - `requires_coordinator_review`
   - `review_status nullable`
   - `reviewed_by_coordinator_id nullable`
   - `reviewed_at nullable`
2. backfill de `post_id`
3. adaptar codigo
4. volver `post_id` obligatorio
5. retirar `work_point_id`

Crear:

- `attendance_reviews`
- `operational_alerts`

Servicios:

- `RegisterAttendanceAction`
- `ReviewAttendanceAction`
- `CreateOperationalAlertAction`

Eventos:

- `AttendanceRecorded`
- `EarlyCheckoutRecorded`
- `AttendanceMarkedOutOfRadius`
- `AttendanceReviewRequested`

Jobs:

- `GenerateMissedCheckinAlertsJob`
- `DispatchOperationalAlertJob`

### Decision de integridad

`attendance_records` conserva solo:

- `check_in`
- `check_out`

No se admiten:

- rondas
- relevos
- incidencias

### Salida anticipada

No se bloquea.

Flujo:

1. marcar salida antes de fin de turno
2. registrar motivo
3. marcar `requires_coordinator_review = true`
4. crear `operational_alerts`
5. exponer a coordinador para revision

### Filament

Agregar:

- vista de revisiones de asistencia
- cola de salidas anticipadas
- alertas operativas

### Flutter

Agente:

- `check_in`
- `check_out`
- flujo de salida anticipada
- historial con estado de revision

### APIs v3

- `POST /api/v3/agent/check-in`
- `POST /api/v3/agent/check-out`
- `POST /api/v3/agent/early-checkout`
- `GET /api/v3/agent/attendance-history`
- `POST /api/v3/coordinator/attendance/{attendance}/review`

### Riesgos

- convivencia entre `work_point_id` y `post_id`
- sobrecarga de `attendance_records`

### Mitigacion

- feature flags por endpoint
- tabla `attendance_reviews` separada

## Fase 5. Supervision, checklists e incidencias

Objetivo:

- completar la capa operativa de coordinacion

### Backend Laravel

Crear:

- `supervision_visits`
- `checklist_templates`
- `checklist_template_items`
- `supervision_visit_checklists`
- `supervision_visit_checklist_items`
- `incidents`

Servicios:

- `RegisterSupervisionVisitAction`
- `RegisterIncidentAction`

Eventos:

- `SupervisionVisitRegistered`
- `IncidentReported`

Compatibilidad futura:

- evidencia compartida
- timeline operativo

### Diseno recomendado para evidencias futuras

No implementarlo aun, pero dejar un camino limpio:

- campos `*_path` hoy
- futuro modulo `evidences`

Entidades que luego podran compartir evidencias:

- asistencia
- incidencias
- supervisiones
- relevos

### Flutter

Modo coordinador:

- registrar supervision
- completar checklist
- adjuntar evidencia
- registrar incidencia

Modo agente:

- reportar incidencia

### APIs v3

- `POST /api/v3/coordinator/supervision-visits`
- `POST /api/v3/coordinator/incidents`
- `POST /api/v3/agent/incidents`

### Riesgos

- duplicidad entre `incidents` y `operational_alerts`

### Mitigacion

- `incident` = novedad humana
- `operational_alert` = senal automatica del sistema

## Fase 6. Separacion completa en Filament

Objetivo:

- cerrar definitivamente la UX legacy del panel

### Acciones

- retirar `WorkPointResource`
- retirar uso operativo de `UserResource` para agentes
- introducir dashboards por rol
- mover filtros por alcance a tablas criticas

### Navegacion final Admin

- Empresas
- Zonas
- Sedes
- Puestos
- Servicios contratados
- Coordinadores
- Agentes
- Turnos
- Programacion
- Cobertura operativa
- Relevos
- Asistencia
- Alertas operativas
- Incidencias
- Supervisiones
- Auditoria
- Configuracion

### Navegacion final Coordinador

- Mi cobertura
- Mis sedes
- Mis puestos
- Mis agentes
- Alertas operativas
- Revisiones pendientes
- Registrar supervision
- Registrar relevo
- Registrar incidencia
- Marcacion manual

### Widgets criticos

- agentes sin check-in
- salidas anticipadas pendientes
- alertas por geocerca
- relevos pendientes
- incidencias abiertas

### Performance esperado

- indices por `company_id`, `site_id`, `post_id`, `agent_id`, `coordinator_id`, `marked_at`, `starts_at`, `status`
- tablas de Filament siempre con filtros de alcance
- evitar tablas globales sin filtro para coordinador

## Fase 7. Flutter v3

Objetivo:

- cerrar la transicion movil hacia una plataforma dual agente/coordinador

### Arquitectura Flutter

Separar modulos:

- `auth`
- `agent_attendance`
- `agent_incidents`
- `coordinator_scope`
- `coordinator_alerts`
- `coordinator_supervision`
- `coordinator_reliefs`
- `coordinator_attendance_reviews`

No crecer sobre `home` unico como modulo ambiguo.

### Modo Agente

- ver asignacion actual
- ver turno
- marcar entrada
- marcar salida
- salida anticipada
- registrar incidencia
- ver historial

### Modo Coordinador

- ver cobertura vigente
- ver agentes bajo cobertura
- ver alertas
- revisar asistencia
- registrar supervision
- completar checklist
- registrar relevo
- registrar incidencia

### Compatibilidad temporal

Primero migrar app agente a endpoints v3.
Luego introducir modo coordinador.

No hacer ambos saltos el mismo dia.

### Notificaciones futuras

No implementarlas aun, pero dejar lista la arquitectura:

- eventos de dominio
- jobs desacoplados
- tabla `operational_alerts` como fuente
- futuro canal push

## APIs y versionado

## Estrategia

Se recomienda version explicita:

- legacy: `/api/...`
- nuevo: `/api/v3/...`

## Endpoints legacy que deben mantenerse temporalmente

- `POST /api/login`
- `POST /api/logout`
- `GET /api/agent/dashboard`
- `POST /api/agent/check-in`
- `POST /api/agent/check-out`
- `GET /api/agent/attendance-history`

## Endpoints v3 prioritarios

### Auth

- `POST /api/v3/login`
- `POST /api/v3/logout`
- `GET /api/v3/me`

### Agente

- `GET /api/v3/agent/dashboard`
- `GET /api/v3/agent/current-assignment`
- `POST /api/v3/agent/check-in`
- `POST /api/v3/agent/check-out`
- `POST /api/v3/agent/early-checkout`
- `POST /api/v3/agent/incidents`
- `GET /api/v3/agent/attendance-history`

### Coordinador

- `GET /api/v3/coordinator/dashboard`
- `GET /api/v3/coordinator/scope`
- `GET /api/v3/coordinator/agents`
- `GET /api/v3/coordinator/posts`
- `POST /api/v3/coordinator/attendance/manual`
- `POST /api/v3/coordinator/attendance/{attendance}/review`
- `POST /api/v3/coordinator/supervision-visits`
- `POST /api/v3/coordinator/incidents`
- `POST /api/v3/coordinator/reliefs`
- `GET /api/v3/coordinator/operational-alerts`
- `POST /api/v3/coordinator/operational-alerts/{alert}/acknowledge`

## Politica de retiro de legacy

Se retira un endpoint legacy solo cuando:

- existe equivalente v3
- Flutter ya fue migrado
- no hay consumidores internos activos
- hay telemetria o log de uso que confirme cero consumo residual

## Timeline operativo futuro

No implementarlo ahora.

Pero desde hoy el diseno debe dejar llaves de correlacion suficientes para construir luego una vista cronologica por:

- `post`
- `site`
- `agent`
- `coordinator`

Eventos fuente previstos:

- `attendance_records`
- `operational_alerts`
- `supervision_visits`
- `incidents`
- `reliefs`
- futuro `notifications_deliveries`

Recomendacion:

- toda tabla operativa nueva debe guardar `created_at`
- toda tabla evento debe tener actor y alcance resolubles

## Auditoria historica

## Regla

No destruir historia para “limpiar” modelo.

Preservar:

- ids legacy cuando sirvan como referencia cruzada
- `legacy_work_point_id`
- `planned_coverage_id` en ejecucion real
- `source_assignment_id` y `target_assignment_id` en relevos

Mantener `audit_logs` y ampliar eventos auditables en:

- revisiones de asistencia
- relevos
- incidencias
- supervisiones
- cambios de cobertura de coordinador

## Estrategia de despliegue

## Sin downtime relevante

Usar secuencia:

1. deploy de migraciones aditivas
2. deploy de codigo compatible con ambos modelos
3. backfill en jobs o comandos idempotentes
4. activacion gradual por feature flag
5. endurecimiento de constraints
6. retiro de legacy

No hacer:

- migraciones destructivas en el mismo despliegue que cambios de API

## Feature flags recomendados

- `v3_posts_enabled`
- `v3_assignments_enabled`
- `v3_attendance_enabled`
- `v3_coordinator_mobile_enabled`

## Orden correcto de desarrollo

1. estructura nueva `sites/posts/zones/service_contracts`
2. perfiles y permisos por alcance
3. planificacion y ejecucion real
4. asistencia reforzada y alertas
5. supervision e incidencias
6. panel Filament v3
7. Flutter agente sobre v3
8. Flutter coordinador
9. retiro controlado de legacy

## Riesgos principales y mitigaciones

### Riesgos de datos

- mapeo incorrecto de `work_points` a `sites/posts`
- backfill parcial de `post_id`

Mitigacion:

- scripts idempotentes
- reportes de conciliacion antes y despues

### Riesgos de integridad

- filas huerfanas entre asignaciones y asistencia

Mitigacion:

- constraints diferidos al final de cada fase
- validadores de consistencia

### Riesgos de permisos

- coordinadores con lectura global accidental

Mitigacion:

- policies por alcance vigente
- pruebas automatizadas de autorizacion

### Riesgos de duplicidad

- doble uso de `planned_coverages` y `agent_post_assignments`

Mitigacion:

- nombres operativos claros
- formularios separados
- reportes separados

### Riesgos de APIs

- clientes consumiendo legacy y v3 de forma mezclada

Mitigacion:

- versionado explicito
- logs de consumo
- retiro progresivo

### Riesgos moviles

- intentar meter modo coordinador sobre la UI actual del agente

Mitigacion:

- modulos separados
- navegacion por capacidad

### Riesgos de convivencia temporal

- que la compatibilidad se vuelva permanente

Mitigacion:

- fecha objetivo de retiro
- lista de deuda de salida
- owner tecnico por fase

## Recomendaciones de performance y escalabilidad

- indexar toda FK operativa y toda columna de filtro temporal
- paginar por defecto en Filament y APIs
- no cargar dashboards coordinador sin alcance acotado
- preparar lectura eficiente por `post_id`, `site_id`, `company_id` y fecha
- dejar espacio para PostGIS posterior sin bloquear la migracion actual
- mantener jobs asincronos para alertas, conciliaciones y backfills

## Recomendaciones para evitar deuda tecnica futura

- no reutilizar tablas legacy como si fueran equivalentes semanticos del v3
- no meter nuevos tipos operativos dentro de `attendance_records`
- no acoplar permisos solo a rol; siempre combinar con alcance
- no introducir modo coordinador en Flutter sin separar modulos
- no retirar legacy sin telemetria y conciliacion de datos

## Recomendacion final

La siguiente accion correcta es:

1. aprobar este documento de migracion tecnica v3
2. convertir cada fase en backlog tecnico
3. definir owners por backend, panel y mobile
4. ejecutar Fase 1 con migraciones aditivas y backfill controlado
