# Reglas de negocio

## Reglas operativas

- un agente puede tener uno o varios puntos asignados, pero solo uno activo por turno
- el agente no puede marcar si no tiene punto asignado
- el agente no puede marcar ingreso dos veces seguidas sin marcar salida
- el agente no puede marcar salida si no tiene ingreso abierto
- el coordinador puede hacer marcacion manual, pero debe colocar motivo
- toda marcacion manual debe quedar auditada
- todo intento fuera de zona debe registrarse
- el administrador puede modificar el radio permitido por punto
- el sistema debe guardar distancia en metros
- el backend debe validar la ubicacion, no solo la app movil
- la app movil nunca debe decidir sola si una asistencia es valida

## Reglas de seguridad

- login mediante Laravel Sanctum
- roles y permisos obligatorios
- registro de IP y user agent
- validacion de dispositivo
- proteccion contra duplicidad de marcaciones
- validacion estricta de datos en backend

## Reglas de trazabilidad

- registrar el origen de la marcacion: app movil o panel de coordinador
- guardar coordenadas reportadas y distancia calculada
- conservar motivo en marcaciones manuales
- auditar acciones importantes de usuarios operativos y administrativos
