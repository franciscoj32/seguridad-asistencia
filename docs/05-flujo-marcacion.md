# Flujo de marcacion

## Flujo principal de check-in o check-out

1. El agente inicia sesion en la app.
2. La app valida sesion activa y solicita permiso de ubicacion.
3. La app obtiene GPS de alta precision.
4. La app consulta o conoce la asignacion activa del agente.
5. El agente presiona marcar ingreso o marcar salida.
6. La app envia coordenadas y contexto del dispositivo al backend.
7. El backend valida autenticacion, asignacion activa y reglas operativas.
8. El backend calcula la distancia al punto de trabajo.
9. El backend decide si la marcacion es valida, observada, manual o rechazada.
10. El backend registra el intento en `attendance_records`.
11. La app muestra la respuesta oficial del servidor.

## Validaciones de backend

- el agente existe y esta activo
- el agente tiene asignacion activa
- el tipo de marcacion respeta la secuencia check-in/check-out
- la ubicacion recibida es procesable
- la distancia esta dentro del radio permitido o se registra fuera de rango
- la validacion actual ya se apoya en un `GeoFenceService` inicial

## Casos especiales

### Fuera de zona

- no se considera valida
- el intento debe registrarse
- se responde con estado `out_of_range` o `rejected` segun politica final

### Marcacion manual

- solo coordinador autorizado
- motivo obligatorio
- debe generar fila en `manual_attendance_logs`
- debe generar auditoria

### Sin conectividad

- la app informa error
- la asistencia no se considera valida hasta confirmacion del backend
