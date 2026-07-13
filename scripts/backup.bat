@echo off
REM =========================================================
REM  ChoraleConnect — backup.bat
REM  Sauvegarde la base de donnees MySQL vers une cle USB (ou
REM  tout dossier local) apres chaque repetition.
REM
REM  Utilisation :
REM    1. Modifiez les variables ci-dessous selon votre installation
REM       (XAMPP : mysqldump se trouve generalement dans
REM        C:\xampp\mysql\bin\mysqldump.exe)
REM    2. Double-cliquez sur ce fichier apres chaque repetition,
REM       ou planifiez-le avec le Planificateur de taches Windows.
REM =========================================================

setlocal

REM --- A ADAPTER : chemin vers mysqldump.exe ---
set MYSQLDUMP="C:\xampp\mysql\bin\mysqldump.exe"

REM --- A ADAPTER : identifiants de connexion ---
set DB_USER=root
set DB_PASS=
set DB_NAME=chorale_connect

REM --- A ADAPTER : dossier de destination (cle USB, ex: E:\Backups) ---
set BACKUP_DIR=E:\ChoraleConnect_Backups

REM --- Horodatage du fichier ---
for /f "tokens=2 delims==" %%I in ('wmic os get localdatetime /value') do set datetime=%%I
set DATESTAMP=%datetime:~0,8%_%datetime:~8,6%

if not exist "%BACKUP_DIR%" mkdir "%BACKUP_DIR%"

echo Sauvegarde de la base %DB_NAME% en cours...
%MYSQLDUMP% -u%DB_USER% %DB_PASS% %DB_NAME% > "%BACKUP_DIR%\chorale_connect_%DATESTAMP%.sql"

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ✅ Sauvegarde reussie : %BACKUP_DIR%\chorale_connect_%DATESTAMP%.sql
) else (
    echo.
    echo ❌ Echec de la sauvegarde. Verifiez le chemin de mysqldump et vos identifiants.
)

REM --- Sauvegarde egalement les fichiers uploades (partitions/audios) ---
echo Copie des fichiers de la bibliotheque...
xcopy /E /I /Y "%~dp0..\uploads" "%BACKUP_DIR%\uploads_%DATESTAMP%" >nul
echo ✅ Fichiers copies vers %BACKUP_DIR%\uploads_%DATESTAMP%

echo.
echo Sauvegarde terminee. Vous pouvez retirer la cle USB en toute securite.
pause
