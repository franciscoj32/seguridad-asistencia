# Incidents bajo cobertura vigente

## Objetivo

Introducir `incidents` como novedad humana reportada por una persona, separada de las alertas automaticas del sistema.

Principio clave:

- `Incident` = hecho operativo reportado por una persona
- `OperationalAlert` = alerta automatica generada por reglas del sistema

## Implementado

### Dominio

- tabla `incidents`
- modelo `Incident`
- validador `IncidentValidator`

Campos base:

- `company_id`
- `reporter_user_id`
- `site_id nullable`
- `post_id nullable`
- `agent_id nullable`
- `coordinator_id nullable`
- `type`
- `severity`
- `occurred_at`
- `description`
- `status`
- `evidence_path nullable`
- `metadata_json nullable`
- `reviewed_by_user_id nullable`
- `reviewed_at nullable`

### Catálogos cerrados

Estados:

- `abierto`
- `en_revision`
- `resuelto`
- `cerrado`
- `descartado`

Severidad:

- `baja`
- `media`
- `alta`
- `critica`

Tipos iniciales:

- `ausencia`
- `tardanza`
- `abandono_puesto`
- `salud`
- `emergencia`
- `conducta`
- `seguridad`
- `equipo`
- `cliente`
- `otro`

## Validaciones aplicadas

- `reporter_user_id` obligatorio
- `company_id` obligatorio
- si hay `site_id`, la sede debe pertenecer a la misma empresa
- si hay `post_id`, el puesto debe pertenecer a la misma empresa
- si hay `post_id` y `site_id`, el puesto debe pertenecer a esa sede

### Reportante coordinador

- se autocompleta `coordinator_id`
- solo puede registrar dentro de su cobertura vigente
- si usa `post_id`, se valida cobertura sobre ese puesto
- si usa solo `site_id`, se valida cobertura sobre esa sede

### Reportante agente

- se autocompleta `agent_id`
- por compatibilidad legacy, la incidencia debe poder vincularse a una asignacion vigente en `agent_assignments`
- esa asignacion debe tener `work_point -> legacy_post`
- el agente solo puede reportar sobre la sede o puesto de su asignacion legacy vigente

## Filament

Se agrego:

- `IncidentResource`
- navegacion `Incidencias`

Visibilidad:

- `super_admin`: vision global
- `admin`, `admin_empresa`, `jefe_operaciones`: vision por contexto permitido
- `coordinator` y variantes:
  - ven solo incidencias dentro de su cobertura vigente
  - solo editan incidencias reportadas por ellos mismos

Formulario:

- el reportante queda fijado al usuario autenticado
- para coordinadores, `site_id` y `post_id` muestran solo alcance cubierto
- `metadata_json` queda simple por ahora

## Riesgos y limites actuales

- la validacion de agente depende todavia de `agent_assignments` legacy y `legacy_work_point_id`
- no existe aun almacenamiento real de evidencias; `evidence_path` es preparatorio
- aun no existe API movil para crear incidencias desde agente o coordinador
- todavia no hay alertas automaticas derivadas de incidencias criticas

## Pendiente siguiente

### Operational alerts

Falta crear:

- tabla `operational_alerts`
- reglas de disparo
- visibilidad por empresa y cobertura
- posible generacion por incidentes criticos

### API movil

Falta exponer endpoints para:

- agente reportando incidencia
- coordinador reportando incidencia
- consulta de incidencias por alcance

### Evidencias

Falta definir:

- almacenamiento centralizado
- paths consistentes
- futura relacion con fotos, pdfs o audios
