# Multiempresa ready

## Objetivo

Consolidar las reglas de preparacion multiempresa del sistema sin convertirlo aun en SaaS complejo.

Este documento define:

- que tablas deben llevar `company_id` directo
- cuales pueden heredar contexto por relacion
- que entidades deben aislarse obligatoriamente por empresa
- como preparar tenant context futuro
- como manejar branding y configuracion por empresa
- como preparar policies reutilizables
- como evitar fugas de datos entre empresas

## Principio rector

La plataforma no es aun multi-tenant comercial completa, pero si debe ser:

- `company-aware`
- segura por aislamiento
- lista para `super_admin`
- escalable sin reescribir consultas despues

Regla base:

- toda entidad operativa o estructural consultada directamente en panel, API, reportes o movil debe poder aislarse por `company_id` de forma simple

## 1. Tablas que deben llevar `company_id` directo

## Estructura actual y de Fase 1

Estas deben llevar `company_id` directo obligatoriamente:

- `companies`
- `sites`
- `zones`
- `posts`
- `service_contracts`
- `agent_profiles`
- `coordinator_profiles`
- `shifts`
- `work_points` legacy mientras exista

Razon:

- son entidades raiz o cuasi raiz
- se consultan directamente
- se filtran con frecuencia por empresa
- son candidatas a uso en selects, dashboards, APIs y exportaciones

## Tablas operativas futuras

Estas tambien deben nacer con `company_id` directo:

- `planned_coverages`
- `agent_post_assignments`
- `coordinator_scope_assignments`
- `reliefs`
- `attendance_records`
- `attendance_reviews`
- `manual_attendance_logs`
- `operational_alerts`
- `supervision_visits`
- `supervision_visit_checklists`
- `supervision_visit_checklist_items`
- `incidents`
- `devices` si en el futuro se requiere reporte directo por empresa
- `audit_logs` cuando el evento aplique a recursos company-scoped

## Tablas de catalogo global

Estas pueden no llevar `company_id` directo si se mantienen globales:

- `users`
- `roles`
- `permissions`
- `personal_access_tokens`
- `jobs`
- `failed_jobs`
- `sessions`

Notas:

- `users` queda como identidad tecnica global
- la pertenencia operacional a empresa vive en perfiles y asignaciones

## 2. Tablas que pueden heredar `company_id` indirectamente

Pueden heredar contexto por relacion siempre que no se consulten como raiz operativa:

- `checklist_template_items`
  hereda por `checklist_templates.company_id`
- `supervision_visit_checklist_items`
  hereda por `supervision_visit_checklists`
- futuras tablas detalle de evidencias o metadata
  heredan por entidad padre

Regla:

- si una tabla solo existe como detalle de otra y nunca se consulta sola por empresa, puede heredar

No conviene heredar indirectamente cuando:

- la tabla tendra listados propios
- la tabla aparecera en reportes
- la tabla sera objetivo frecuente de filtros
- la tabla sera auditada o exportada de forma independiente

## 3. Entidades que deben quedar aisladas obligatoriamente por empresa

El aislamiento obligatorio aplica a:

- `sites`
- `zones`
- `posts`
- `service_contracts`
- `agent_profiles`
- `coordinator_profiles`
- `shifts`
- `planned_coverages`
- `agent_post_assignments`
- `coordinator_scope_assignments`
- `reliefs`
- `attendance_records`
- `attendance_reviews`
- `manual_attendance_logs`
- `operational_alerts`
- `supervision_visits`
- `incidents`

Reglas obligatorias:

- un `post` no puede pertenecer a una `site` de otra empresa
- una `zone` no puede agrupar `sites` o `posts` de otra empresa
- un `service_contract` no puede apuntar a una `site` de otra empresa
- un `agent_profile` no puede ser asignado a un `post` de otra empresa
- un `coordinator_profile` no puede recibir scope sobre otra empresa
- una asistencia no puede apuntar a `post`, `assignment` o `review` de otra empresa
- una incidencia no puede mezclar agentes, puestos o coordinadores de empresas distintas

## 4. Tenant context futuro

No implementar aun subdominios ni tenancy duro.

Preparacion recomendada:

- `super_admin`
  puede operar con contexto global o elegir empresa activa
- `admin_empresa`
  tiene un `company_id` operativo fijo
- `jefe_operaciones`
  tiene un `company_id` operativo fijo
- `coordinador_*`
  tiene `company_id` fijo mas alcance operativo temporal
- `agente`
  solo opera dentro de su empresa

## Fuente del contexto

Futuro tenant context recomendado:

1. rol del usuario
2. empresa activa seleccionada si es `super_admin`
3. empresa del perfil si es `admin_empresa`, `jefe_operaciones`, `coordinador`, `agente`
4. alcance adicional por cobertura si es coordinador

## Contrato minimo futuro

Preparar desde ahora una abstraccion tipo:

- `ResolvesCurrentCompanyContext`

Responsabilidad:

- devolver `current_company_id`
- saber si el usuario es global o restringido
- fallar si un usuario restringido intenta operar sin empresa valida

## 5. Branding y configuracion visual desde `companies`

La tabla `companies` ya debe ser la fuente canonica de branding ligero.

Campos base recomendados:

- `slug`
- `brand_name`
- `logo_path`
- `primary_color`
- `secondary_color`
- `timezone`
- `locale`
- `settings_json`

## Que guardar aqui

Si:

- nombre visible de marca
- colores base
- logo
- zona horaria
- locale
- parametros operativos ligeros por empresa

No aun:

- assets complejos por tema
- constructor de marca
- custom domains
- layouts enteramente distintos por empresa

## Uso futuro

Estos campos deben alimentar despues:

- login administrativo
- header del panel
- dashboard
- PDF/reportes
- app movil por empresa

## 6. Policies multiempresa sin duplicar logica

No conviene escribir policies separadas copiando filtros.

## Enfoque recomendado

Crear capas reutilizables:

- `CompanyScoped` interface o contrato informal
- `HasCompanyScope` trait para modelos
- `ResolvesCurrentCompanyContext` servicio
- `ChecksCompanyAccess` trait para policies

## Responsabilidades

`HasCompanyScope`

- exponer `company_id`
- proveer scope `forCompany($companyId)`

`ChecksCompanyAccess`

- validar si el usuario puede ver o mutar un record segun `company_id`
- soportar bypass de `super_admin`

`ResolvesCurrentCompanyContext`

- resolver empresa activa
- evitar duplicar logica en controllers, resources y policies

## Regla de autorizacion

Permiso efectivo:

- rol
- capacidad
- `company_id`
- alcance operativo

## 7. Como evitar fugas de datos entre empresas

## Riesgos clasicos

- joins sin filtro por empresa
- selects de recursos relacionados sin `company_id`
- autocomplete o relation managers globales
- exportaciones sin scope
- dashboards agregados sin filtrar
- incidencias o asistencias creadas con FKs cruzadas

## Medidas concretas

### A. Filtrado por empresa desde el origen

Toda query operativa debe empezar con:

- `where('company_id', $currentCompanyId)`

No confiar solo en filtrar al final.

### B. Validacion cruzada de FKs

En requests y actions:

- verificar que `site.company_id === company_id`
- verificar que `post.company_id === company_id`
- verificar que `agent_profile.company_id === company_id`
- verificar que `coordinator_profile.company_id === company_id`

### C. Relation selects company-aware

En Filament:

- los `Select::relationship()` deben filtrar por empresa actual
- ningun coordinador debe ver listas globales

### D. APIs company-aware

Todo endpoint administrativo y operativo debe:

- resolver empresa actual
- aplicar filtro directo
- no exponer ids de otra empresa

### E. Reportes y exportaciones

Toda exportacion debe:

- registrar `company_id`
- ejecutarse bajo scope resuelto

### F. Auditoria

`audit_logs` debe poder guardar:

- `company_id` cuando el evento sea company-scoped
- actor
- entidad
- cambios

## 8. Reglas practicas por entidad

## `users`

- no lleva `company_id`
- puede tener multiples roles tecnicos
- la empresa operativa se resuelve via perfil o contexto

## `agent_profiles` y `coordinator_profiles`

- si llevan `company_id`
- son el ancla operacional del usuario

## `posts`

- debe llevar `company_id` aunque ya tenga `site_id`
- esto evita joins innecesarios en filtros y reduce riesgo de fuga

## `attendance_records`

- debe llevar `company_id` directo en Fase 4
- no depender solo de `assignment -> post -> site -> company`

## `devices`

Hoy puede vivir ligado a `user_id`
- si luego se reporta o audita por empresa, convendra materializar `company_id`

## 9. Recomendacion final

Para seguir creciendo sin deuda:

- usar `company_id` directo en toda tabla estructural y operativa principal
- permitir herencia indirecta solo en tablas detalle
- centralizar branding y configuracion base en `companies`
- preparar policies con traits y servicios reutilizables
- resolver tenant context por servicio, no ad hoc en cada controlador
- asumir desde ya que toda UI, API y reporte debe ser `company-aware`

## Implementado en esta fase

Ya quedaron implementadas estas piezas base:

- trait reusable `BelongsToCompany`
- value object `CompanyContext`
- servicio `CurrentCompanyContextResolver`
- scopes `forCompany`, `forCompanies`, `withinCompanyContext`
- aplicacion inicial en:
  - `Site`
  - `Post`
  - `Zone`
  - `ServiceContract`
- endurecimiento de `/api/v3/sites`
- endurecimiento de `/api/v3/posts`
- pruebas de aislamiento:
  - `CompanyAwareScopeTest`
  - `ApiCompatibilitySmokeTest`
