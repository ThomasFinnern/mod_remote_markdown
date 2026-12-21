@ECHO OFF
REM composer_install.bat
REM Installs the bundled libraries (league/commonmark ...) into src\vendor
REM as locked in composer.lock. Call before building the package.
REM --no-dev: no developer packages, -o: optimized autoloader

REM composer needs php in path
Call "%~dp0phpPath.bat"

pushd "%~dp0.."
ECHO Path: %cd%

ECHO --- composer install --no-dev -o
Call composer install --no-dev -o

REM Remove leftover files of the libraries (IDE and git helpers), the
REM JED checker reports them as "Leftover file detected"
ECHO --- remove leftover files in src\vendor
for /r "src\vendor" %%F in (.phpstorm.meta.php .editorconfig .gitignore) do (
    if exist "%%F" (
        ECHO del "%%F"
        del /q "%%F"
    )
)
popd
