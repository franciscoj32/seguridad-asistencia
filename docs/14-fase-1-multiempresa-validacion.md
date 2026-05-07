# Fase 1 multiempresa y validacion

## Objetivo

Dejar constancia tecnica de dos cosas antes de seguir con nuevas pantallas:

- que la Fase 1 queda preparada para aislamiento multiempresa futuro
- que la base estructural nueva fue validada realmente

Esto no convierte aun la plataforma en SaaS ni introduce subdominios, facturacion o bases separadas.

## Decisiones multiempresa-ready de Fase 1

## 1. Entidades nuevas que deben llevar `company_id` obligatorio

Desde Fase 1 deben quedar obligatoriamente ligadas a empresa:

- `sites`
- `posts`
- `service_contracts`
- `zones`

Razon:

- son entidades estructurales raiz o cuasi raiz
- se consultaran de forma directa en panel, API y reportes
- el aislamiento por joins indirectos complica permisos, filtros y performance

En especial:

- `posts.company_id` queda obligatorio aunque `site_id` ya apunte a una sede
- esto es una desnormalizacion controlada para aislamiento, filtros y future tenant context

## 2. Entidades futuras que tambien deben llevar `company_id`

Aunque no se implementan aun, deben nacer ya con esa regla:

- `planned_coverages`
- `agent_post_assignments`
- `coordinator_scope_assignments`
- `reliefs`
- `attendance_records`
- `attendance_reviews`
- `operational_alerts`
- `supervision_visits`
- `incidents`

Regla:

- si una tabla operativa se consulta directamente por empresa, debe tener `company_id`
- no depender solo de joins profundos para aislamiento

## 3. Relaciones que deben quedar aisladas por empresa

No deben existir cruces interempresa en:

- `site -> company`
- `post -> company`
- `post -> site`
- `zone -> company`
- `service_contract -> company`
- `service_contract -> site`
- `agent_profile -> company`
- `coordinator_profile -> company`

Y en fases siguientes:

- una asignacion no debe unir agente de empresa A con puesto de empresa B
- una asistencia no debe apuntar a puesto de otra empresa
- una cobertura de coordinador no debe tocar sedes o puestos de otra empresa

## 4. Tenant context futuro

No implementar aun multi-tenant complejo.

Pero dejar listo este modelo mental:

- `super_admin` puede cambiar de contexto de empresa
- `admin_empresa` opera dentro de una sola empresa
- `coordinador_*` opera dentro de su empresa y ademas dentro de su alcance vigente

Tenant context futuro recomendado:

- `current_company_id`
- resolucion desde usuario + rol + seleccion explicita si es `super_admin`
- filtros de datos siempre por `company_id`

No depender del nombre de empresa ni de slug para seguridad.
El slug solo ayuda para UX y futura resolucion amigable.

## 5. Branding y configuracion por empresa

Se dejo preparado en `companies`:

- `slug`
- `brand_name`
- `logo_path`
- `primary_color`
- `secondary_color`
- `timezone`
- `locale`
- `settings_json`

Esto alcanza para:

- branding del panel por empresa
- datos visuales basicos del login y dashboard
- configuracion operacional ligera por empresa

Sin crear aun:

- panel de branding
- assets manager
- subdominios dinamicos

## 6. Entidades que necesitaran configuracion visual por empresa

Las que ya deben poder heredar branding o configuracion contextual en el futuro son:

- panel Filament
- login administrativo
- dashboards
- app movil agente
- app movil coordinador
- reportes PDF futuros
- evidencias exportables

No todas necesitan tabla propia.
En esta fase basta con que `companies` sea la fuente canonica.

## 7. Politicas que deben prepararse desde ahora

Politicas base recomendadas:

- `CompanyScopedPolicy`
- `ResolvesCurrentCompanyContext`
- `AppliesCompanyScope`

Reglas de autorizacion futuras:

- `super_admin`: acceso global con contexto explicito
- `admin_empresa`: solo su `company_id`
- `jefe_operaciones`: solo su `company_id`
- `coordinador_*`: su `company_id` mas su alcance vigente
- `agente`: solo sus propios eventos y su empresa

Regla critica:

- rol no basta
- permiso efectivo = rol + capacidad + company scope + operational scope

## 8. Riesgos si esto no se deja listo desde Fase 1

- filtros inseguros por joins indirectos
- panel imposible de separar limpiamente por empresa
- reportes cruzando datos de clientes distintos
- coordinadores viendo activos de otra empresa
- deuda tecnica al migrar luego a `super_admin`
- branding mezclado o hardcodeado
- reescritura dolorosa de consultas cuando entre multiempresa real

## Validacion ejecutada de Fase 1

## Migraciones reales

Se ejecutaron en PostgreSQL real del entorno Docker:

- `2026_05_07_095900_add_multicompany_fields_to_companies_table`
- `2026_05_07_100000_create_zones_table`
- `2026_05_07_100100_create_sites_table`
- `2026_05_07_100200_create_service_contracts_table`
- `2026_05_07_100300_create_posts_table`

Estado confirmado:

- `companies` contiene branding/config base
- `posts` existe con `company_id`
- `sites`, `zones` y `service_contracts` existen

## Backfill real

Se ejecuto:

- `php artisan db:seed --class=DemoDataSeeder --force`
- `php artisan app:backfill-legacy-work-points`
- `php artisan app:report-legacy-work-point-mapping`

Resultado validado:

- `work_points_total = 3`
- `posts_mapped_total = 3`
- `work_points_without_post = 0`
- `duplicate_legacy_mappings = 0`

Ademas, en una segunda ejecucion del backfill:

- `posts_created = 0`
- `posts_existing = 3`

Eso confirma comportamiento idempotente sobre la data demo actual.

## Pruebas automatizadas

Se valido en contenedor:

- `LegacyWorkPointBackfillCommandTest`

Resultado:

- 2 pruebas ok
- backfill funcional
- backfill idempotente

Tambien se dejo una prueba de humo para compatibilidad:

- `ApiCompatibilitySmokeTest`

Resultado validado en contenedor:

- 2 pruebas ok
- login API legacy funcional
- `api/me` funcional
- dashboard agente legacy funcional
- `api/admin/work-points` funcional
- `api/v3/sites` funcional
- `api/v3/posts` funcional
- `/admin/login` funcional

## Estado de APIs y panel

Validaciones confirmadas:

- `route:list --path=v3` detecta rutas nuevas
- `/up` responde `200`
- `/admin/login` responde `200`

Incidencia encontrada y corregida:

- el stack web estaba devolviendo `500` por permisos incorrectos en `storage` y `bootstrap/cache`
- causa real: directorios en `755 root:root`
- correccion aplicada: `chmod -R 0777 storage bootstrap/cache`

Conclusión:

- el modelo nuevo de Fase 1 esta funcional en backend
- el stack actual no se rompio por la estructura nueva
- hay que conservar la verificacion de permisos del contenedor como check operativo

## Recomendacion final

Antes de seguir a nuevos recursos Filament, ya quedaron cerradas estas condiciones:

1. estructura nueva valida
2. aislamiento multiempresa encaminado
3. branding/config basica por empresa preparado
4. backfill real funcionando
5. compatibilidad legacy controlada

El siguiente paso correcto es:

- ejecutar y dejar verde la prueba de humo de compatibilidad
- luego continuar con recursos Filament v3 para `Sites` y `Posts`
