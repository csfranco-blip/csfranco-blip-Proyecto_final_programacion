@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Iniciar sistema - Incapacidades

for %%I in ("%~dp0.") do set "PROJECT_DIR=%%~fI"

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP no esta instalado o no esta disponible en el PATH.
    echo         Agrega php.exe de XAMPP al PATH y vuelve a intentarlo.
    pause
    exit /b 1
)

for /f "tokens=1 delims=." %%V in ('php -r "echo PHP_VERSION;" 2^>nul') do set "PHP_MAJOR=%%V"
for /f "delims=" %%V in ('php -r "echo PHP_VERSION;" 2^>nul') do set "PHP_FULL=%%V"

if not defined PHP_MAJOR (
    echo [ERROR] No se pudo determinar la version de PHP.
    pause
    exit /b 1
)

if %PHP_MAJOR% LSS 8 (
    echo [ERROR] Se requiere PHP 8.0 o superior. Version detectada: %PHP_FULL%
    pause
    exit /b 1
)

if not exist "%PROJECT_DIR%\front\index.html" (
    echo [ERROR] No se encontro el frontend en:
    echo         %PROJECT_DIR%\front
    pause
    exit /b 1
)

for %%S in (Proyecto_final_programci-n_ms-auth Proyecto_final_programci-n_ms-empleados Proyecto_final_programci-n_ms-incapacidades Proyecto_final_programci-n_ms-seguimiento) do (
    if not exist "%PROJECT_DIR%\micro\%%S\vendor\autoload.php" (
        echo [ERROR] Faltan dependencias en el microservicio %%S.
        echo         Ejecuta primero descargar_y_preparar.bat.
        pause
        exit /b 1
    )
)

echo.
echo Iniciando los cuatro microservicios y el frontend...

start "Autenticacion - puerto 8000" cmd /k "cd /d ""%PROJECT_DIR%\micro\Proyecto_final_programci-n_ms-auth"" && php -S 127.0.0.1:8000 -t public"
start "Empleados - puerto 8001" cmd /k "cd /d ""%PROJECT_DIR%\micro\Proyecto_final_programci-n_ms-empleados"" && php -S 127.0.0.1:8001 -t public"
start "Incapacidades - puerto 8002" cmd /k "cd /d ""%PROJECT_DIR%\micro\Proyecto_final_programci-n_ms-incapacidades"" && php -S 127.0.0.1:8002 -t public"
start "Seguimiento - puerto 8003" cmd /k "cd /d ""%PROJECT_DIR%\micro\Proyecto_final_programci-n_ms-seguimiento"" && php -S 127.0.0.1:8003 -t public"
start "Frontend - puerto 8080" cmd /k "cd /d ""%PROJECT_DIR%\front"" && php -S 127.0.0.1:8080 -t ."

echo.
echo [OK] Se abrieron cinco ventanas de CMD.
echo       Frontend: http://127.0.0.1:8080/
echo       Cierra cada ventana de CMD para detener su servidor.
echo.
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:8080/"
exit /b 0
