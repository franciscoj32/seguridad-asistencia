# MEMORY

## Decisiones tomadas

- El proyecto vivira en `C:\dev\seguridad-asistencia`.
- Se trabajara con un solo repositorio para `backend`, `mobile` y `docs`.
- El backend se ejecutara en Docker Desktop con motor Linux sobre WSL2.
- La app Flutter se desarrollara en Windows host.
- La copia Windows queda como respaldo y referencia, pero el backend de trabajo principal pasa a ejecutarse desde la copia WSL en `/home/franc/seguridad-asistencia-backend-wsl`.
- El repositorio Git de trabajo principal se activara en la copia WSL para versionar el estado real del proyecto sobre filesystem Linux.
- No se usara Laragon como entorno principal.
- La validacion de geocerca sera responsabilidad del backend.
- PostgreSQL con PostGIS sera la opcion principal para calculo geoespacial.
- Laravel se creo en `backend/` usando Composer dentro de Docker.
- El entorno de desarrollo backend usara `PHP 8.4`, `Nginx`, `PostgreSQL 16` y `PostGIS 3.5`.
- Los puertos locales iniciales son `8088` para web y `5438` para PostgreSQL.
- La seguridad base arrancara con `Laravel Sanctum` y `spatie/laravel-permission`.
- `agent_id` y `coordinator_id` en tablas operativas apuntan a `users.id`.
- `agent_profiles` y `coordinator_profiles` quedan como tablas 1:1 de extension.
- `shift_assignments` se mantiene como tabla propia en esta version.
- La API usa grupos protegidos por `auth:sanctum` y middleware `role`.
- Se introdujo una primera version funcional de `GeoFenceService` para la marcacion de agente.
- La marcacion del agente ahora se ejecuta dentro de transaccion con bloqueo por usuario para evitar dobles `check_in` concurrentes.
- El panel web se montara con `Filament 5` sobre autenticacion web propia de Laravel, separado de Sanctum.
- El acceso al panel queda habilitado para usuarios activos con rol `admin` o `coordinator`.
- El recurso de asistencias en Filament queda inicialmente de solo lectura para no romper la trazabilidad historica.
- El SDK de Flutter se administrara con `Puro` y se descargo el canal `stable`.
- Android Studio se instalo en Windows host; el SDK Android queda pendiente de finalizar desde su asistente inicial.

## Estructura del proyecto

```text
C:\dev\seguridad-asistencia
|- backend
|- mobile
|- docs
|- docker
|- MEMORY.md
|- README.md
```

## Tareas completadas

- Revisado el entorno de Windows, WSL2 y Docker.
- Confirmado que Docker Desktop responde con motor Linux.
- Definida la estrategia de trabajo hibrida: backend virtualizado y mobile en Windows.
- Creada la estructura inicial del proyecto.
- Creada la documentacion base de negocio, roles, reglas y arquitectura.
- Propuesto el modelo inicial de base de datos antes de migraciones.
- Inicializado el repositorio Git del proyecto nuevo.
- Creado el backend Laravel 12 en `backend/`.
- Creado `compose.yaml` con servicios `app`, `web` y `db`.
- Configurado PostgreSQL con imagen PostGIS y extension habilitada.
- Ajustado Laravel para PostgreSQL desde `.env.example`.
- Instalado `Laravel Sanctum`.
- Instalado `spatie/laravel-permission`.
- Publicadas migraciones de tokens y permisos.
- Creado seeder inicial de roles: `admin`, `coordinator`, `agent`.
- Verificado que `http://localhost:8088/up` responde correctamente.
- Creadas las migraciones del dominio principal.
- Ajustado `users` para soportar `username`, `phone`, `is_active` y `last_login_at`.
- Creados los modelos de dominio con relaciones base.
- Validado el esquema completo con `php artisan migrate:fresh --seed`.
- Implementados endpoints API de autenticacion, agente, coordinador y admin.
- Implementados controladores CRUD base para `companies`, `work_points`, `users` y `shifts`.
- Implementada una primera validacion backend de asistencia para `check-in` y `check-out`.
- Verificadas 34 rutas API con `php artisan route:list --path=api`.
- Creados seeders demo de empresa, puntos, turnos, usuarios, dispositivos, asignaciones y asistencias.
- Probado login real con usuarios demo de admin, coordinador y agente.
- Probado `check-in` valido, `check-out` valido, intento fuera de rango y marcacion manual.
- Verificada la creacion de `manual_attendance_logs`.
- Instalado Filament 5 y creado el panel web en la ruta `/admin`.
- Habilitado acceso al panel para `admin` y `coordinator` mediante `canAccessPanel()`.
- Creados recursos Filament base para `companies`, `work_points`, `users`, `shifts`, `agent_assignments` y `attendance_records`.
- Agregado widget de dashboard con metricas iniciales de asistencia.
- Validado que `GET /admin/login` responde `200` y `GET /admin` redirige correctamente al login.
- Instalados `Microsoft OpenJDK 17`, `Puro` y `Android Studio` en Windows host.
- Descargado Flutter `stable 3.41.9` en `C:\Users\franc\.puro\envs\stable\flutter`.
- Creado el proyecto Flutter base en `mobile/` con identificador `com.seguridadasistencia`.
- Ejecutado `flutter doctor -v` y confirmado que la unica brecha critica para Android es la ausencia del SDK.
- Reemplazada la app demo de Flutter por una base real con login, sesion persistente, dashboard del agente e historial reciente.
- Agregado flujo movil de ubicacion, estimacion local de distancia, `check-in`, `check-out` y pantalla de resultado.
- Validado `flutter analyze --no-pub` sin errores.
- Validado `flutter build web --dart-define=API_BASE_URL=http://localhost:8088/api`.
- Validado `flutter build apk --debug --dart-define=API_BASE_URL=http://10.0.2.2:8088/api`.
- Validada migracion controlada del backend a WSL con mejora real de runtime en Filament y Laravel.
- Dejando como stack principal `seguridad_asistencia_wslruntime` en `http://localhost:8098`.
- Repositorio Git inicializado como base de trabajo en la carpeta WSL principal.

## Tareas pendientes

- Endurecer la logica de asistencia con reglas mas finas y pruebas unitarias.
- Crear pruebas para autenticacion, asignaciones y marcacion.
- Implementar exportaciones y reportes avanzados.
- Completar el panel Filament con recursos separados para agentes y coordinadores, marcacion manual y filtros avanzados.
- Probar login y marcacion en emulador o dispositivo Android real apuntando a `http://10.0.2.2:8098/api`.
- Registrar `device_uuid` desde la app para endurecer la validacion de dispositivo.
- Completar historial de asistencia paginado y perfil basico del agente.

## Errores encontrados

- La carpeta original desde donde se consulto al inicio contenia otra aplicacion Laravel y no era apta para reutilizarse como proyecto nuevo.
- Docker Desktop estaba instalado pero su motor Linux no estaba iniciado al momento de la revision.
- Flutter, Android Studio, `adb` y `java` no estaban disponibles en `PATH`.
- El primer contenedor PHP se construyo con `PHP 8.3` y las dependencias requerian `PHP 8.4`; se corrigio el Dockerfile.
- La capa web devolvia `500` por permisos de escritura sobre `storage/` y `bootstrap/cache/` en montaje Windows; se resolvio aplicando `chmod` al arranque del contenedor `app`.
- Un seeding inicial fallo por ejecutarse en paralelo con la migracion de permisos; se relanzo en secuencia y quedo correcto.
- Se detecto un caso de doble `check_in` bajo concurrencia; se corrigio usando transaccion y `lockForUpdate`.
- Filament 5 no reconocio `SubNavigationPosition` en esta instalacion; se removio ese ajuste para mantener compatibilidad real del panel.
- Algunas propiedades estaticas del scaffold Filament requirieron ajuste de tipos para alinearse con las firmas internas de la version instalada.
- Las nuevas rutas de `java`, `puro` y `flutter` quedaron en variables de entorno de usuario, pero la shell actual puede requerir reinicio para reconocerlas de forma directa.
- `flutter doctor` ya reconoce Android SDK y licencias aceptadas; el unico warning funcional restante es no tener `flutter` en PATH de esta sesion y no contar con Visual Studio para desktop.
- `Puro` intenta elevar privilegios para crear symlinks si Windows Developer Mode no esta activo, pero los builds Android ya completan.
- El runtime backend sobre bind mount de `C:\` degrada demasiado el panel Filament; la comparacion real favorecio trabajar desde filesystem WSL/Linux.

## Comandos importantes

```powershell
docker version
docker info
wsl --status
wsl -l -v
docker compose version
docker compose up -d --build
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --force
docker compose exec -T app composer require filament/filament:"^5.0" -W
docker compose exec -T app php artisan filament:install --panels
docker compose exec -T app php artisan route:list --path=admin
flutter doctor -v
flutter create --project-name seguridad_asistencia_mobile --org com.seguridadasistencia .
flutter analyze --no-pub
flutter build web --dart-define=API_BASE_URL=http://localhost:8088/api
flutter build apk --debug --dart-define=API_BASE_URL=http://10.0.2.2:8088/api
docker compose exec -T db psql -U seguridad_user -d seguridad_asistencia -c "CREATE EXTENSION IF NOT EXISTS postgis;"
wsl.exe ~ -e sh -lc 'cd /home/franc/seguridad-asistencia-backend-wsl && docker compose up -d'
wsl.exe ~ -e sh -lc 'cd /home/franc/seguridad-asistencia-backend-wsl && docker compose down'
cd /home/franc/seguridad-asistencia-backend-wsl && git status
cd /home/franc/seguridad-asistencia-backend-wsl && git log --oneline --decorate --graph -n 10
code --folder-uri "vscode-remote://wsl+Ubuntu-24.04/home/franc/seguridad-asistencia-backend-wsl"
```

## Notas para continuar

- Antes de iniciar una nueva fase, revisar este archivo y actualizarlo.
- No avanzar a migraciones sin mantener alineado `docs/03-modelo-base-datos.md`.
- No mezclar este proyecto con otras carpetas Laravel existentes.
- Definir puertos Docker propios para no chocar con otros proyectos del equipo.
- Cuando se cree el backend, documentar inmediatamente los archivos nuevos y la razon de cada servicio.
- La ruta `GET /api/me` ya existe protegida con `auth:sanctum`.
- Los roles base ya existen en la base de datos.
- El panel Filament principal ahora responde en `http://localhost:8098/admin/login`.
- Antes de tocar Flutter conviene cerrar marcacion manual desde panel y separar mejor recursos de agente/coordinador.
- Si una nueva terminal no reconoce `flutter`, reiniciarla para recargar el `PATH` de usuario actualizado.
- La app movil debe usar `http://10.0.2.2:8098/api` en Android Emulator y `http://localhost:8098/api` si se prueba contra el stack WSL desde host.
- El APK debug generado queda en `mobile/build/app/outputs/flutter-apk/app-debug.apk`.
- Ruta principal de trabajo remoto en WSL: `/home/franc/seguridad-asistencia-backend-wsl`.
