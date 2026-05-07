# Modelo base de datos

## Enfoque general

La base de datos sera relacional sobre PostgreSQL con soporte PostGIS para calculos de distancia. La primera version del modelo prioriza:

- trazabilidad completa
- relaciones explicitas
- soporte para asistencia movil y manual
- control de asignaciones por punto y turno

## Entidades principales

### users

Tabla base de autenticacion.

Campos iniciales propuestos:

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

Notas:

- un usuario tendra uno o mas roles
- agentes y coordinadores extenderan informacion en tablas perfil

### companies

- id
- name
- document_type nullable
- document_number nullable
- contact_name nullable
- contact_phone nullable
- contact_email nullable
- address nullable
- is_active
- created_at
- updated_at

Relacion:

- una empresa tiene muchos puntos de trabajo

### work_points

- id
- company_id
- name
- type
- address
- latitude
- longitude
- allowed_radius_meters
- is_active
- created_at
- updated_at

Relacion:

- un punto pertenece a una empresa
- un punto puede tener muchas asignaciones y asistencias

Sugerencia tecnica:

- agregar mas adelante un campo geografico `location` con PostGIS para acelerar consultas geoespaciales

### agent_profiles

- id
- user_id
- company_id nullable
- document_type nullable
- document_number nullable
- code nullable
- emergency_contact_name nullable
- emergency_contact_phone nullable
- hire_date nullable
- is_active
- created_at
- updated_at

Relacion:

- un perfil de agente pertenece a un usuario

### coordinator_profiles

- id
- user_id
- company_id nullable
- document_type nullable
- document_number nullable
- code nullable
- is_active
- created_at
- updated_at

Relacion:

- un perfil de coordinador pertenece a un usuario

### shifts

- id
- company_id nullable
- name
- start_time
- end_time
- tolerance_minutes default 0
- crosses_midnight default false
- is_active
- created_at
- updated_at

Relacion:

- un turno puede tener muchas asignaciones

### agent_assignments

Define la relacion operativa entre agente y punto de trabajo, con vigencia y responsable.

Campos propuestos:

- id
- agent_id
- work_point_id
- coordinator_id nullable
- shift_id nullable
- assigned_from
- assigned_until nullable
- is_active
- notes nullable
- created_by_user_id nullable
- created_at
- updated_at

Relacion:

- un agente puede tener muchas asignaciones
- un punto puede tener muchos agentes asignados

Regla:

- un agente puede tener varias asignaciones historicas, pero solo una activa por turno y franja aplicable

### shift_assignments

Permite asignar turnos de forma mas flexible si luego se requiere separar turno y punto.

Campos propuestos:

- id
- agent_id
- shift_id
- work_point_id nullable
- starts_on
- ends_on nullable
- is_active
- created_by_user_id nullable
- created_at
- updated_at

Nota:

- si durante la implementacion el modelo se simplifica, `agent_assignments` podria absorber parte de esta logica

### attendance_records

- id
- agent_id
- work_point_id
- shift_id nullable
- type
- marked_at
- latitude
- longitude
- distance_meters
- status
- source
- marked_by_user_id nullable
- reason nullable
- device_id nullable
- ip_address nullable
- user_agent nullable
- created_at
- updated_at

Uso:

- guarda marcaciones validas, manuales, observadas, rechazadas y fuera de rango
- tambien guarda intentos que no deben perderse

### manual_attendance_logs

Bitacora especifica de intervenciones manuales.

- id
- attendance_record_id
- coordinator_id
- agent_id
- action_type
- reason
- metadata_json nullable
- created_at
- updated_at

Relacion:

- toda marcacion manual debe generar una fila aqui

### devices

Registro de dispositivos conocidos o autorizados.

- id
- user_id
- device_uuid
- device_name nullable
- platform
- app_version nullable
- last_seen_at nullable
- is_trusted default false
- is_active default true
- created_at
- updated_at

Relacion:

- un usuario puede registrar varios dispositivos

### audit_logs

Registro de acciones sensibles del sistema.

- id
- user_id nullable
- auditable_type nullable
- auditable_id nullable
- action
- description nullable
- old_values_json nullable
- new_values_json nullable
- ip_address nullable
- user_agent nullable
- created_at
- updated_at

### system_settings

Configuraciones globales editables por administracion.

- id
- key unique
- value_text nullable
- value_json nullable
- description nullable
- created_at
- updated_at

## Relaciones clave resumidas

- `users` 1:1 `agent_profiles`
- `users` 1:1 `coordinator_profiles`
- `companies` 1:N `work_points`
- `users` 1:N `devices`
- `users` 1:N `audit_logs`
- `agent_profiles` 1:N `agent_assignments`
- `work_points` 1:N `agent_assignments`
- `shifts` 1:N `agent_assignments`
- `agent_profiles` 1:N `attendance_records`
- `work_points` 1:N `attendance_records`
- `shifts` 1:N `attendance_records`
- `attendance_records` 1:0..1 `manual_attendance_logs`

## Decisiones iniciales

- Usar `attendance_records` como tabla canonica de marcacion e intento.
- Mantener latitud y longitud explicitas aunque exista luego un campo geografico.
- Guardar `distance_meters` siempre que el backend pueda calcularla.
- Separar bitacora manual y bitacora general de auditoria.
- Usar `users.id` como identidad operativa para `agent_id`, `coordinator_id` y `marked_by_user_id`.
- Mantener `agent_profiles` y `coordinator_profiles` como extensiones 1:1 para informacion especifica de cada rol.
- Mantener `shift_assignments` como tabla propia en esta primera iteracion.
- Dejar el campo geometrico PostGIS para una iteracion posterior; en esta fase quedan latitud y longitud explicitas.

## Estado actual de implementacion

- Ya existen migraciones para:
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
- La base corre en PostgreSQL con PostGIS habilitado.
- Los roles base `admin`, `coordinator` y `agent` ya se siembran correctamente.

## Puntos pendientes de evolucion

- agregar campo geografico `location` con PostGIS y su estrategia de sincronizacion con `latitude` y `longitude`
- definir constraints adicionales de negocio, por ejemplo secuencia estricta `check_in/check_out`
- crear seeders demo de empresas, puntos, turnos, usuarios y asistencias
