# Roles y permisos

## Administrador

Permisos principales:

- gestionar empresas o clientes
- gestionar puntos de trabajo
- registrar y administrar coordinadores
- registrar y administrar agentes
- asignar coordinadores a puntos de trabajo
- gestionar turnos y asignaciones
- ver todos los reportes
- exportar asistencia
- consultar marcaciones validas, manuales, observadas y rechazadas
- ajustar radios permitidos por punto
- revisar bitacoras y auditoria

## Coordinador

Permisos principales:

- registrar agentes
- editar datos de agentes asignados
- asignar agentes a puntos de trabajo
- cambiar agentes de punto o turno
- ver asistencia de sus agentes
- realizar marcacion manual con motivo obligatorio
- ver alertas por intentos fuera de zona

Restricciones:

- solo opera sobre agentes y puntos bajo su alcance
- toda marcacion manual debe quedar auditada

## Agente

Permisos principales:

- iniciar sesion desde la app movil
- ver su punto de trabajo actual
- ver su turno asignado
- marcar ingreso
- marcar salida
- consultar historial basico de marcaciones

Restricciones:

- no puede marcar sin GPS disponible
- no puede marcar sin asignacion activa
- no puede validar su propia asistencia localmente

## Enfoque tecnico sugerido

- usar un paquete de roles y permisos compatible con Laravel 12
- separar permisos por modulo: empresas, puntos, usuarios, asignaciones, asistencia, reportes, auditoria
- mantener reglas criticas tambien en politicas, requests y servicios de dominio
