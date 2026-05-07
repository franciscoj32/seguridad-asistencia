# Fase 1 backlog v3

## Objetivo de la fase

Implementar la estructura organizacional nueva del modelo v3 sin romper la operacion actual:

- `sites`
- `posts`
- `zones`
- `service_contracts`

Esta fase no migra aun asistencia, cobertura real ni flujos moviles.
Su objetivo es dejar lista la base canonica para abandonar `work_points` en fases siguientes.

## Resultado esperado

Al cerrar la fase 1 el sistema debe poder:

- registrar `sites`, `posts`, `zones` y `service_contracts`
- relacionar cada `post` con una `site`
- mantener `work_points` solo como legacy temporal
- backfillear `posts` desde `work_points`
- exponer lectura administrativa de la estructura nueva en Filament
- dejar APIs de lectura v3 listas para consumo progresivo

## Fuera de alcance

No entra en esta fase:

- migrar `attendance_records` a `post_id`
- reemplazar `agent_assignments`
- crear `planned_coverages`
- crear `coordinator_scope_assignments`
- cambiar Flutter a v3
- retirar `work_points`

## Decision de implementacion

La Fase 1 se implementa con migraciones aditivas.

Reglas:

- no se toca destructivamente `work_points`
- no se renombra tabla legacy
- no se redirigen aun flujos de negocio criticos
- se prepara el modelo nuevo y se carga la equivalencia inicial

## Backlog tecnico

## Bloque A. Migraciones base

### Tarea A1. Crear migracion `sites`

Campos minimos:

- `id`
- `company_id`
- `parent_site_id nullable`
- `zone_id nullable`
- `code`
- `name`
- `type`
- `address nullable`
- `latitude nullable`
- `longitude nullable`
- `contact_name nullable`
- `contact_phone nullable`
- `is_active`
- timestamps

Indices recomendados:

- `company_id`
- `parent_site_id`
- `zone_id`
- `is_active`
- `unique(company_id, code)`

Criterio de aceptacion:

- la tabla existe
- soporta sedes y sub sedes
- permite sedes placeholder legacy sin romper consistencia

### Tarea A2. Crear migracion `zones`

Campos minimos:

- `id`
- `company_id nullable`
- `code`
- `name`
- `description nullable`
- `is_active`
- timestamps

Indices recomendados:

- `company_id`
- `is_active`

Criterio de aceptacion:

- la tabla existe
- puede representar zonas globales o por empresa

### Tarea A3. Crear migracion `service_contracts`

Campos minimos:

- `id`
- `company_id`
- `site_id nullable`
- `name`
- `description nullable`
- `starts_at`
- `ends_at nullable`
- `status`
- `notes nullable`
- timestamps

Indices recomendados:

- `company_id`
- `site_id`
- `status`

Criterio de aceptacion:

- la tabla existe
- soporta servicio por empresa o por sede

### Tarea A4. Crear migracion `posts`

Campos minimos:

- `id`
- `site_id`
- `zone_id nullable`
- `service_contract_id nullable`
- `legacy_work_point_id nullable`
- `code`
- `name`
- `type`
- `address nullable`
- `latitude`
- `longitude`
- `allowed_radius_meters`
- `is_active`
- timestamps

Indices recomendados:

- `site_id`
- `zone_id`
- `service_contract_id`
- `legacy_work_point_id`
- `is_active`
- `unique(site_id, code)`

Constraint recomendada:

- `legacy_work_point_id` unique nullable mientras dure el backfill 1:1

Criterio de aceptacion:

- `posts` existe como tabla canonica nueva
- permite rastrear origen legacy

## Bloque B. Modelos y relaciones Eloquent

### Tarea B1. Crear modelos

- `Site`
- `Zone`
- `ServiceContract`
- `Post`

### Tarea B2. Actualizar relaciones existentes

Actualizar:

- `Company`
- `WorkPoint`

Relaciones nuevas esperadas:

- `Company` -> `sites`
- `Company` -> `zones`
- `Site` -> `company`
- `Site` -> `parent`
- `Site` -> `children`
- `Site` -> `posts`
- `Post` -> `site`
- `Post` -> `zone`
- `Post` -> `serviceContract`
- `Post` -> `legacyWorkPoint`
- `WorkPoint` -> `legacyPost`

Criterio de aceptacion:

- los modelos resuelven correctamente relaciones de lectura y backfill

## Bloque C. Backfill y compatibilidad

### Tarea C1. Diseñar criterio de creacion de `sites`

Decision de implementacion inicial:

- por cada `company` crear una `site` placeholder inicial si aun no existe sede real validada

Nombre sugerido:

- `BASE-{company_id}`
- `Base operativa inicial`

Tipo sugerido:

- `legacy_placeholder`

Importante:

- esto es transitorio
- no debe asumirse como estructura operacional final

### Tarea C2. Crear comando idempotente de backfill

Comando sugerido:

- `php artisan app:backfill-legacy-work-points`

Responsabilidad:

- crear `sites` placeholder faltantes
- crear `posts` desde `work_points`
- enlazar `legacy_work_point_id`
- no duplicar filas si se ejecuta varias veces

Salida esperada:

- total de empresas procesadas
- total de sedes creadas
- total de posts creados
- total de posts ya existentes
- total de incidencias

### Tarea C3. Crear servicio de resolucion legacy

Servicio:

- `LegacyWorkPointResolver`

Responsabilidad:

- resolver `work_point_id -> post_id`
- resolver `work_point -> post`
- facilitar transicion de APIs y migraciones posteriores

Criterio de aceptacion:

- el servicio encuentra el `post` correcto a partir de cualquier `work_point` backfilleado

## Bloque D. Filament administrativo

### Tarea D1. Crear recursos nuevos

- `SiteResource`
- `ZoneResource`
- `ServiceContractResource`
- `PostResource`

### Tarea D2. Reorganizar navegacion

Agregar grupo nuevo o categorias que ya anticipen el v3:

- Empresas
- Zonas
- Sedes
- Puestos
- Servicios contratados

### Tarea D3. Degradar visualmente `WorkPoints`

No retirarlo todavia.

Cambios sugeridos:

- renombrar en navegacion a `Puntos legacy`
- agregar ayuda visual indicando que el modelo nuevo usa `Posts`

Criterio de aceptacion:

- el admin puede gestionar estructura nueva sin romper la vieja

## Bloque E. APIs de lectura v3

### Tarea E1. Exponer endpoints de lectura

Endpoints iniciales:

- `GET /api/v3/sites`
- `GET /api/v3/posts`
- `GET /api/v3/posts/{post}`

Uso inicial:

- QA
- validacion funcional
- futura adopcion por Flutter y panel

### Tarea E2. Serializers o resources API

Crear resources JSON para:

- `SiteResource`
- `PostResource`

Campos minimos de `post`:

- `id`
- `site_id`
- `site_name`
- `company_id`
- `company_name`
- `code`
- `name`
- `type`
- `address`
- `latitude`
- `longitude`
- `allowed_radius_meters`
- `is_active`

## Bloque F. Calidad, auditoria y validacion

### Tarea F1. Pruebas automatizadas

Cubrir como minimo:

- migraciones nuevas
- creacion de `posts`
- integridad `legacy_work_point_id`
- comando de backfill idempotente
- permisos de lectura de recursos nuevos

### Tarea F2. Reporte de conciliacion

Crear comando o consulta para validar:

- total de `work_points`
- total de `posts` con `legacy_work_point_id`
- work points sin post enlazado
- posts duplicados por legacy id

Comando sugerido:

- `php artisan app:report-legacy-work-point-mapping`

## Orden sugerido de commits

1. migraciones `sites`, `zones`, `service_contracts`, `posts`
2. modelos y relaciones Eloquent
3. comando de backfill + resolver legacy
4. pruebas del backfill
5. recursos Filament nuevos
6. ajustes visuales en `WorkPoints`
7. endpoints v3 de lectura
8. reporte de conciliacion y documentacion operativa

## Secuencia de despliegue

1. desplegar migraciones nuevas
2. desplegar modelos y recursos compatibles
3. ejecutar backfill en entorno controlado
4. revisar reporte de conciliacion
5. habilitar lectura v3
6. validar panel y datos

## Criterios de salida de la Fase 1

La fase se considera cerrada solo si:

- todas las empresas tienen al menos una `site`
- todos los `work_points` tienen un `post` asociado por `legacy_work_point_id`
- Filament ya permite administrar `sites`, `posts`, `zones` y `service_contracts`
- existe reporte de conciliacion sin huercanos
- no se rompio el flujo actual de asistencia ni de panel

## Riesgos puntuales de la Fase 1

### Riesgo 1. Sedes placeholder mal asumidas como definitivas

Mitigacion:

- marcar semantica `legacy_placeholder`
- documentar que luego deberan depurarse

### Riesgo 2. Duplicar `posts` en reejecuciones

Mitigacion:

- comando idempotente
- constraint sobre `legacy_work_point_id`

### Riesgo 3. Confusion en el panel entre `WorkPoints` y `Posts`

Mitigacion:

- etiquetas claras
- ayuda contextual
- separacion visual

### Riesgo 4. Falta de criterios para codigos `site` y `post`

Mitigacion:

- definir generador temporal consistente
- permitir ajuste manual posterior

## Recomendacion final

Antes de escribir codigo de Fase 1, conviene aprobar dos microdecisiones:

1. si las `sites` placeholder se crean automaticamente por empresa
2. si `code` de `posts` se genera desde `work_points.id` o desde una convencion mas humana

Si no quieres pausar por eso, la opcion mas segura para arrancar es:

- `sites` placeholder automaticas
- `posts.code = LEGACY-WP-{id}`
