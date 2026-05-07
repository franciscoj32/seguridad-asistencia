# Modelo operativo v2

## Objetivo

Aterrizar un modelo de negocio mas fiel a la operacion real de seguridad privada:

- el agente participa del flujo operativo, pero no administra el sistema
- el coordinador supervisa cobertura variable sobre grupos de sedes o puestos
- el administrador configura estructura, personal, reglas y alcance
- la organizacion territorial necesita distinguir empresa, sede y puesto operativo

Esta propuesta no reemplaza aun el modelo actual en codigo. Sirve como base para un refactor limpio antes de seguir creciendo el panel.

## Problemas del modelo actual

El modelo actual resolvio una primera version funcional, pero mezcla conceptos que en operacion deberian estar separados:

- `users` se usa como contenedor comun para panel y agentes
- `work_points` concentra al mismo tiempo sede, subsede y punto operativo
- el coordinador parece ligado de forma mas fija al punto de lo que ocurre en la practica
- el recurso `Usuarios` del panel mezcla cuentas administrativas con personal operativo
- el lenguaje del panel todavia suena generico y no refleja una operacion mas rigida

## Principios de rediseño

- separar identidad tecnica de funcion operativa
- separar estructura permanente de cobertura temporal
- separar entidades administrativas de entidades operativas
- mantener trazabilidad historica de quien supervisaba, cubria o marcaba en cada fecha
- preparar el modelo para crecimiento multiempresa y multisede desde el inicio

## Modelo conceptual

### 1. Identidad tecnica

`users` sigue existiendo como tabla base de autenticacion.

Su rol cambia:

- representa identidad tecnica
- soporta login web y movil
- no define por si sola como debe verse el panel

Esto permite mantener:

- `admin`
- `coordinator`
- `agent`

Pero evita seguir tratando a todos como si fueran el mismo tipo de actor dentro del admin.

### 2. Actores operativos

Se recomienda separar conceptualmente estos modulos:

- `Usuarios del sistema`
  - administradores
  - coordinadores
- `Agentes`
  - personal operativo que alimenta el flujo marcando ingresos y salidas
  - no administran el panel

En implementacion pueden seguir referenciando `users.id`, pero en UX y en recursos del panel deben vivir separados.

### 3. Estructura organizacional

La relacion `company -> work_point` es insuficiente para una operacion con multiples sedes y sub sedes.

Se propone esta jerarquia:

- `companies`
  - cliente o institucion principal
- `sites`
  - sede, campus, clinica, base, sucursal, complejo
- `posts`
  - puesto operativo concreto donde se presta el servicio y se valida asistencia

Ejemplos:

- empresa: `Clinica Central`
- sede: `Sede San Borja`
- puesto: `Emergencia`, `Acceso principal`, `Torre B`, `Farmacia`

## Entidades propuestas

### companies

Se mantiene.

Responsabilidad:

- representar cliente o institucion principal

### sites

Nueva entidad.

Responsabilidad:

- representar sedes y sub sedes funcionales

Campos sugeridos:

- id
- company_id
- parent_site_id nullable
- code
- name
- type
- address nullable
- latitude nullable
- longitude nullable
- contact_name nullable
- contact_phone nullable
- is_active
- created_at
- updated_at

Notas:

- `parent_site_id` permite sub sedes sin inventar otra tabla adicional
- una sede puede tener georreferencia general, aunque la asistencia real se valide contra puestos

### posts

Nueva entidad.

Responsabilidad:

- representar el puesto operativo real de cobertura y asistencia

Campos sugeridos:

- id
- site_id
- code
- name
- type
- address nullable
- latitude
- longitude
- allowed_radius_meters
- is_active
- created_at
- updated_at

Notas:

- reemplaza funcionalmente a `work_points`
- concentra la geocerca real de marcacion

### agent_profiles

Se mantiene, pero cambia su lectura de negocio.

Responsabilidad:

- representar al agente como personal operativo

Campos adicionales sugeridos:

- status
- discharge_date nullable
- internal_rank nullable
- base_site_id nullable

Notas:

- `company_id` puede mantenerse como pertenencia administrativa
- `base_site_id` ayuda a saber desde que sede parte o a que base pertenece

### coordinator_profiles

Se mantiene, pero con mas foco operativo.

Campos adicionales sugeridos:

- status
- internal_rank nullable
- base_site_id nullable

### shifts

Se mantiene, pero conviene verlo como catalogo de turnos o patrones.

Responsabilidad:

- definir estructura horaria reusable

### agent_post_assignments

Evolucion de `agent_assignments`.

Responsabilidad:

- asignar agentes a puestos operativos en una franja temporal

Campos sugeridos:

- id
- agent_id
- post_id
- shift_id nullable
- coordinator_id nullable
- starts_at
- ends_at nullable
- assignment_status
- notes nullable
- created_by_user_id nullable
- created_at
- updated_at

Notas:

- historica por naturaleza
- permite cambios frecuentes sin perder trazabilidad

### coordinator_scope_assignments

Nueva entidad critica.

Responsabilidad:

- asignar cobertura operativa temporal a coordinadores

Campos sugeridos:

- id
- coordinator_id
- scope_type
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

Notas:

- `scope_type` puede ser `site` o `post`
- permite mover coordinadores por semana, quincena o contingencia
- resuelve el caso de “hoy cubre este grupo de visitas y la proxima semana otro”

### attendance_records

Se mantiene como tabla canonica.

Cambio principal:

- debe referenciar `post_id` en lugar de `work_point_id`

Campos extra sugeridos:

- site_id redundante opcional para consulta rapida
- assignment_id nullable
- coordinator_scope_assignment_id nullable

Notas:

- guardar snapshot de estructura puede ser util para auditoria futura

### manual_attendance_logs

Se mantiene.

### devices

Se mantiene.

### audit_logs

Se mantiene.

### incidents

Nueva entidad sugerida.

Responsabilidad:

- registrar novedades operativas detectadas por coordinacion

Campos sugeridos:

- id
- company_id
- site_id nullable
- post_id nullable
- agent_id nullable
- coordinator_id
- type
- severity
- occurred_at
- description
- status
- metadata_json nullable
- created_at
- updated_at

Notas:

- esto probablemente se iba a necesitar de todos modos
- ayuda a que el coordinador no sea solo un “editor de asignaciones”

## Relaciones objetivo

- `companies` 1:N `sites`
- `sites` 1:N `sites` mediante `parent_site_id`
- `sites` 1:N `posts`
- `users` 1:1 `agent_profiles`
- `users` 1:1 `coordinator_profiles`
- `users` 1:N `devices`
- `users` 1:N `audit_logs`
- `agent_profiles` 1:N `agent_post_assignments`
- `posts` 1:N `agent_post_assignments`
- `coordinator_profiles` 1:N `coordinator_scope_assignments`
- `sites` 1:N `coordinator_scope_assignments`
- `posts` 1:N `coordinator_scope_assignments`
- `agent_profiles` 1:N `attendance_records`
- `posts` 1:N `attendance_records`
- `attendance_records` 1:0..1 `manual_attendance_logs`
- `coordinator_profiles` 1:N `incidents`

## Reglas operativas v2

- el agente no administra el panel web
- el agente siempre marca contra un `post`
- una sede puede contener multiples puestos
- un coordinador solo ve agentes, puestos y asistencia dentro de su cobertura vigente
- la cobertura del coordinador puede cambiar por periodo sin alterar la estructura base
- toda reasignacion debe quedar historica
- toda marcacion manual debe indicar motivo y quedar auditada
- la geocerca real se valida a nivel de puesto, no de empresa ni de sede general

## Navegacion sugerida del panel

### Admin

- Empresas
- Sedes
- Puestos
- Coordinadores
- Agentes
- Turnos
- Asignaciones de agentes
- Cobertura de coordinadores
- Asistencia
- Novedades
- Auditoria
- Configuracion

### Coordinador

- Mi cobertura
- Mis sedes
- Mis puestos
- Mis agentes
- Registrar novedad
- Asignar cobertura de agentes dentro de su alcance
- Revisar asistencia
- Marcacion manual

### Agente

- no entra al panel web
- solo app movil

## Lenguaje operativo sugerido

- `Registrar agente`
- `Registrar coordinador`
- `Registrar sede`
- `Registrar puesto`
- `Asignar cobertura`
- `Asignar agente`
- `Relevo`
- `Dotacion`
- `Novedades`
- `Supervision`
- `Puestos bajo cobertura`

## Cosas que podrian haberse pasado por alto

Estos puntos conviene decidirlos ahora, no despues:

### 1. Relevo y reemplazo

Cuando un agente cubre temporalmente el puesto de otro, hace falta distinguir:

- asignacion regular
- reemplazo temporal
- cobertura extraordinaria

### 2. Programacion versus ejecucion

No es lo mismo:

- lo planificado
- lo efectivamente cubierto

Puede que mas adelante necesitemos separar:

- programacion semanal
- asignacion operativa vigente

### 3. Jerarquia de coordinacion

Puede haber:

- coordinador de campo
- coordinador zonal
- supervisor general

Si eso existe, conviene modelarlo como `grade`, `rank` o `command_level`, no solo como un rol plano.

### 4. Relacion contractual

Si una empresa tiene varias sedes con condiciones distintas, puede hacer falta distinguir:

- cliente
- sede
- servicio contratado

No siempre una sede comparte exactamente la misma operacion que otra dentro de la misma empresa.

### 5. Dispositivo obligatorio o tolerado

Hay que decidir si:

- un agente puede marcar desde cualquier dispositivo autenticado
- solo desde dispositivos previamente enrolados
- o desde un unico dispositivo principal

### 6. Supervisiones sin marcacion

Un coordinador puede visitar una sede aunque no haga marcacion manual. Eso sugiere futuras entidades como:

- visitas de supervision
- checklist operativo
- novedades por visita

### 7. Rotacion geografica

Un coordinador puede tener cobertura por:

- sede
- conjunto de puestos
- zona

Si la operacion por zona es frecuente, quiza en el futuro convenga una entidad `zones`.

## Estrategia de migracion recomendada

No hacer un refactor cosmetico del panel sobre el modelo actual.

Secuencia sugerida:

1. aprobar este modelo operativo v2
2. definir nombres canonicos finales: `sites`, `posts`, `agent_post_assignments`, `coordinator_scope_assignments`
3. decidir si `work_points` se migra a `posts` o se renombra logicamente
4. decidir si se agregara `parent_site_id` para sub sedes
5. preparar migraciones nuevas o refactor controlado
6. despues recien separar recursos Filament y navegacion

## Recomendacion final

Para no construir deuda:

- no tratar `Agentes` como simple filtro de `Usuarios`
- no usar `work_points` para representar al mismo tiempo sede y puesto
- no dejar al coordinador como responsable fijo si el negocio es de cobertura variable

La siguiente fase deberia ser convertir esta propuesta en:

- diagrama de entidades
- plan de migracion
- mapa de impacto en backend, panel y mobile
