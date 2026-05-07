# Estabilizacion y UX operacional

## Objetivo

Antes de seguir agregando modulos:

- medir lentitud real del panel
- estabilizar pantallas pesadas
- proponer una capa UX mas humana sobre la arquitectura actual

Sin romper:

- multiempresa
- company-aware
- cobertura operativa
- separation v3

## Diagnostico de performance Filament

Se agrego un perfilador reproducible:

- comando `php artisan app:profile-filament-screens`
- servicio `FilamentScreenProfiler`

Pantallas medidas:

- Empresas
- Sedes
- Puestos
- Supervisiones
- Incidencias
- Alertas operativas
- Asistencia

## Medicion actual

Resultado estable del perfilador:

| Pantalla | Time ms | SQL ms | Queries | KB |
|---|---:|---:|---:|---:|
| Empresas | 3948.81 | 15.51 | 8 | 193.97 |
| Sedes | 561.75 | 11.96 | 8 | 182.77 |
| Puestos | 499.46 | 15.88 | 9 | 229.47 |
| Supervisiones | 478.64 | 14.88 | 8 | 170.59 |
| Incidencias | 729.64 | 13.79 | 6 | 203.26 |
| Alertas operativas | 580.67 | 16.94 | 8 | 201.54 |
| Asistencia | 803.71 | 19.13 | 12 | 343.50 |

## Lectura correcta de los datos

### 1. Empresas

`Empresas` aparece como la mas lenta en tiempo total, pero NO por SQL.

Señales:

- solo `8` queries
- solo `15.51 ms` de SQL
- payload moderado

Interpretacion:

- esta pantalla esta absorbiendo el costo del bootstrap de la primera carga del panel
- no parece ser un CRUD estructuralmente pesado

Conclusión:

- `Empresas` es outlier de arranque
- no es la principal pantalla a optimizar a nivel de datos

### 2. Pantallas mas lentas de forma estructural

Tomando tiempos consistentes y costo real por payload/queries:

1. `Asistencia`
2. `Incidencias`
3. `Alertas operativas`

## Causa probable por pantalla

### Asistencia

Factores:

- mayor payload de respuesta: `343.50 KB`
- mas relaciones visibles en tabla
- mas columnas que otras pantallas
- filtro de punto legacy y multiples campos de trazabilidad

Conclusión:

- el cuello no es N+1 grave
- el costo esta mas en render + payload + cantidad de celdas/relaciones

### Incidencias

Factores:

- varias columnas badge/estado/tipo
- varios filtros de negocio
- estructura operacional mas rica que un CRUD basico

Conclusión:

- no esta explotando por queries
- el costo viene de UI compuesta, filtros y render Livewire

### Alertas operativas

Factores:

- tabla con varias dimensiones operativas
- acciones por fila
- multiples filtros
- badges y estados de trazabilidad

Conclusión:

- la pantalla ya es operacionalmente densa
- necesita UX mas enfocada, no solo optimizacion tecnica

## Optimizaciones ya aplicadas

Se hicieron ajustes de bajo riesgo:

- se recortaron eager loads no usados en:
  - `AttendanceRecordResource`
  - `IncidentResource`
  - `OperationalAlertResource`
- se quitaron `preload()` pesados en filtros de:
  - `Asistencia`
  - `Incidencias`
  - `Alertas operativas`

Resultado:

- menos queries y menos trabajo inicial en filtros
- sin romper company-aware ni cobertura

## Propuesta de optimizacion concreta

### Optimizaciones inmediatas seguras

1. Reducir columnas visibles por defecto en `Asistencia`
   - dejar como toggle por defecto:
     - IP
     - dispositivo
     - latitud
     - longitud
     - marcado por

2. Evitar `preload()` en filtros grandes por defecto
   - mantener solo `searchable()`
   - usar carga bajo demanda

3. Revisar payload HTML inicial
   - `Asistencia`, `Incidencias` y `Alertas` ya no tienen problema grave de SQL
   - su siguiente cuello es render/payload

4. Separar tablas “operativas” de tablas “forenses”
   - una vista lista para operar
   - otra vista detalle/auditoria

### Optimizaciones siguientes

1. Paginacion mas agresiva en tablas pesadas
   - especialmente `Asistencia`

2. Paginas de detalle en lugar de exceso de columnas en index
   - `Incident`
   - `OperationalAlert`
   - `AttendanceRecord`

3. Cachear opciones simples por request
   - empresas
   - coordinadores activos

4. Revisar si Livewire esta renderizando filtros y acciones mas de la cuenta
   - ya con profiling por request listo

## Que implementar ahora sin romper arquitectura

### 1. UX operacional encima de CRUDs

No cambiar entidades.
No borrar CRUDs.

Agregar una capa de proceso:

- `Clientes operativos`
- `Operacion diaria`
- `Cobertura`
- `Supervision`
- `Alertas`
- `Legacy`

### 2. Alta operativa de cliente

Implementable ahora como:

- pagina Filament dedicada
- o `CreateAction` tipo wizard

Sin cambiar modelo de datos.

## Diseño: Alta operativa de cliente

Flujo guiado sugerido:

### Paso 1. Cliente

- empresa
- datos de contacto
- branding basico
- configuracion base

### Paso 2. Estructura

- crear una o varias sedes
- asignar zona si aplica
- direccion base

### Paso 3. Puestos

- crear puestos por sede
- radio permitido
- tipo de puesto
- georreferencia

### Paso 4. Servicio contratado

- nombre del servicio
- sede asociada
- fecha de inicio
- estado

### Paso 5. Responsable operativo

- coordinador responsable inicial si aplica
- cobertura inicial si aplica

### Paso 6. Confirmacion

- resumen de lo creado
- validaciones visibles
- boton final de registro

Objetivo UX:

- no obligar al usuario a saltar entre `Empresa -> Sede -> Puesto -> Servicio`
- reducir errores y clicks

## Diseño: Ficha operativa de empresa

Implementable ahora como pagina contextual desde `Company`.

Contenido en tabs o bloques:

- resumen de empresa
- sedes
- puestos
- servicios contratados
- coordinadores
- agentes
- supervisiones
- incidencias
- alertas operativas

Regla:

- el usuario entra a una empresa y trabaja en contexto
- no necesita volver a la navegación global para cada cosa

## CRUDs que se mantienen

Los CRUD independientes siguen siendo utiles para:

- soporte
- administracion tecnica
- depuracion
- edicion avanzada
- operaciones masivas futuras

Pero ya no deben ser la experiencia principal del usuario operativo.

## Navegacion humana sugerida

### Clientes operativos

- Empresas
- Alta operativa de cliente
- Ficha operativa de empresa

### Operacion diaria

- Agentes
- Coordinadores
- Asistencia
- Incidencias

### Cobertura

- Cobertura de coordinadores
- Turnos
- Asignaciones legacy

### Supervision

- Supervisiones

### Alertas

- Alertas operativas

### Legacy

- Puntos legacy

## Que dejar para despues

Todavia no conviene meter:

- dashboards complejos
- notificaciones push
- realtime
- assignments v3
- attendance v3
- checklists complejos
- SLA o automatizacion avanzada

Porque primero hay que:

- consolidar la capa de proceso
- simplificar la experiencia humana
- estabilizar navegacion y tablas

## Recomendacion final

Siguiente paso recomendado:

1. implementar `Ficha operativa de empresa`
2. implementar `Alta operativa de cliente`
3. adelgazar visualmente `Asistencia`, `Incidencias` y `Alertas`

Eso mejora UX real sin tocar el corazon del modelo v3.
