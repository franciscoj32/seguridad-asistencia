# Pendientes

## Fase 1

- aprobado el modelo operativo v3 refinado
- aprobada la migracion tecnica v3
- estructura nueva implementada y validada: `sites`, `posts`, `zones`, `service_contracts`
- backfill de `work_points` validado e idempotente
- base `company-aware` implementada en backend y Filament
- separacion operacional base implementada: `Usuarios administrativos`, `Agentes`, `Coordinadores`
- cobertura real de coordinadores implementada en base de dominio y Filament
- pendiente para cerrar mejor esta etapa:
  - conectar `CoordinatorScopeResolver` con asignaciones, asistencia, alertas y supervisiones
  - endurecer reglas de consistencia cruzada en servicios de dominio adicionales
  - seguir degradando `WorkPoints` hacia solo compatibilidad legacy

## Fase 2

- revisar si se agregara Redis desde esta fase o en una posterior
- decidir estrategia de contenedores para workers y scheduler

## Fase 3

- implementar planificacion y ejecucion v3: `planned_coverages`, `agent_post_assignments`, `reliefs`
- conectar alcance real del coordinador con operacion diaria
- reforzar asistencia v3 y revisiones
- agregar marcacion manual formal desde Filament con auditoria completa
- agregar filtros avanzados y exportaciones de asistencia

## Fase 4 en adelante

- crear pruebas unitarias y de integracion
- probar login, GPS y marcacion en emulador o dispositivo Android real
- registrar `device_uuid` desde la app y enviarlo al backend
- completar historial de asistencia paginado y perfil basico del agente
- preparar datos demo y salida a produccion
- endurecer reglas de asistencia y validacion de dispositivo
