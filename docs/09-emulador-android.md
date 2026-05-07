# Emulador Android

## Abrir el emulador

```powershell
Start-Process -FilePath "$env:LOCALAPPDATA\Android\Sdk\emulator\emulator.exe" -ArgumentList '-avd seguridad_atd -gpu host -no-snapshot -no-boot-anim'
```

Ruta del ejecutable:

```text
C:\Users\franc\AppData\Local\Android\Sdk\emulator\emulator.exe
```

## Ver emuladores disponibles

```powershell
& "$env:LOCALAPPDATA\Android\Sdk\emulator\emulator.exe" -list-avds
```

## Verificar que el emulador quedo conectado

```powershell
& "$env:LOCALAPPDATA\Android\Sdk\platform-tools\adb.exe" devices
```

## Abrir la app si no se lanza sola

```powershell
& "$env:LOCALAPPDATA\Android\Sdk\platform-tools\adb.exe" -s emulator-5554 shell monkey -p com.seguridadasistencia.seguridad_asistencia_mobile -v 1
```

## Reiniciar la app en limpio

```powershell
& "$env:LOCALAPPDATA\Android\Sdk\platform-tools\adb.exe" -s emulator-5554 shell am force-stop com.seguridadasistencia.seguridad_asistencia_mobile
& "$env:LOCALAPPDATA\Android\Sdk\platform-tools\adb.exe" -s emulator-5554 shell monkey -p com.seguridadasistencia.seguridad_asistencia_mobile -v 1
```

## Verificar backend local

```powershell
curl.exe -s -o NUL -w "backend:%{http_code} %{time_total}s\n" http://localhost:8088/up
```

## Credenciales demo

```text
Usuario: agente1@seguridad.test
Clave: password
```

## Coordenadas demo para probar ubicacion

- Hospital Almenara: `-12.0681200, -77.0337700`
- Edificio Corporativo Demo: `-12.0995400, -77.0276500`
- Clinica Demo: `-12.0912100, -77.0029400`
