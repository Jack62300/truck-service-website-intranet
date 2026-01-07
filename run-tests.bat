@echo off
REM Script pour executer les tests TWV

echo ========================================
echo    Tests TWV Platform
echo ========================================
echo.

if "%1"=="unit" (
    echo Execution des tests unitaires...
    php bin/phpunit --testsuite Unit
    goto end
)

if "%1"=="integration" (
    echo Execution des tests d'integration...
    php bin/phpunit --testsuite Integration
    goto end
)

if "%1"=="functional" (
    echo Execution des tests fonctionnels...
    php bin/phpunit --testsuite Functional
    goto end
)

if "%1"=="security" (
    echo Execution des tests de securite...
    php bin/phpunit --testsuite Security
    goto end
)

if "%1"=="coverage" (
    echo Generation de la couverture de code...
    php bin/phpunit --coverage-html coverage/
    echo Couverture generee dans coverage/index.html
    goto end
)

if "%1"=="help" (
    echo Usage: run-tests.bat [type]
    echo.
    echo Types disponibles:
    echo   unit         - Tests unitaires
    echo   integration  - Tests d'integration
    echo   functional   - Tests fonctionnels
    echo   security     - Tests de securite
    echo   coverage     - Generer la couverture de code
    echo   (vide)       - Executer tous les tests
    echo.
    goto end
)

echo Execution de TOUS les tests...
php bin/phpunit

:end
echo.
echo Termine!
