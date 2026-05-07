# Supervision visits bajo cobertura vigente

## Objetivo

Conectar la cobertura real del coordinador con una primera operacion de campo formal:

- registrar supervisiones
- limitar sedes y puestos segun alcance vigente
- mantener aislamiento multiempresa
- dejar lista la base para checklist, incidentes y alertas

## Implementado

### Dominio

- tabla `supervision_visits`
- modelo `SupervisionVisit`
- validador `SupervisionVisitValidator`

Campos base:

- `company_id`
- `coordinator_id`
- `coordinator_scope_assignment_id nullable`
- `site_id`
- `post_id nullable`
- `visited_at`
- `latitude nullable`
- `longitude nullable`
- `result`
- `notes nullable`
- `evidence_count`

### Validaciones aplicadas

- el coordinador debe pertenecer a la misma empresa
- la sede debe pertenecer a la misma empresa
- si hay puesto, debe pertenecer a la misma sede y empresa
- si la supervision es por puesto, el coordinador debe poder operar sobre ese `post`
- si la supervision es por sede, el coordinador debe poder operar sobre esa `site`
- si existe una cobertura vigente coincidente, se enlaza automaticamente a `coordinator_scope_assignment_id`

### Resource Filament

Se agrego:

- `SupervisionVisitResource`
- navegacion `Supervision`
- label `Supervisiones`

Capacidades:

- `super_admin`: vision global
- `admin`, `admin_empresa`, `jefe_operaciones`: vision por contexto permitido
- `coordinator` y variantes:
  - ven solo sus supervisiones dentro de su cobertura
  - solo pueden registrar supervisiones dentro de su alcance vigente

### Formulario

Para coordinadores:

- `coordinator_id` queda fijado a su propio perfil
- `site_id` muestra solo sedes cubiertas
- `post_id` muestra solo puestos cubiertos
- si se elige sede, los puestos se acotan a esa sede

## Relacion con cobertura vigente

`CoordinatorScopeResolver` ahora tambien responde:

- si el coordinador puede operar sobre una `site`
- cual es la asignacion de cobertura activa que mejor coincide con una sede o puesto supervisado

Orden de coincidencia para enlazar `coordinator_scope_assignment_id`:

1. cobertura directa por `post`
2. cobertura directa por `site`
3. cobertura heredada por `zone`

## Pruebas cubiertas

- cobertura por zona permite supervision sobre puesto de esa zona
- cobertura por sede permite supervision sobre sede y puesto de esa sede
- cobertura por puesto solo permite supervision sobre ese puesto
- no se puede registrar supervision fuera de cobertura
- `admin_empresa` ve supervisiones de su empresa
- `super_admin` ve todo

## Pendiente siguiente

### Incidents

Falta crear:

- modelo y tabla `incidents`
- validacion por cobertura vigente
- visibilidad por empresa y coordinador

### Operational alerts

Falta crear:

- tabla `operational_alerts`
- reglas disparadoras
- visibilidad segun cobertura y empresa

### Checklists

Se deja para subfase siguiente:

- `checklist_templates`
- `checklist_template_items`
- `supervision_visit_checklists`
- `supervision_visit_checklist_items`

## Riesgos actuales

- la supervision ya es v3, pero incidentes y alertas aun no comparten este mismo marco
- aun no existe manejo de archivos reales; `evidence_count` solo prepara el terreno
- todavia no hay API movil de coordinador para supervisiones; hoy esta base queda principalmente lista para backend y Filament
