@echo off
REM ERP V2 Test Suite Runner
REM Run all automated tests

echo ========================================
echo ERP V2 Automated Test Suite
echo ========================================
echo.

set PHP=C:\xampp\php\php.exe
set TESTS_DIR=tests
set FAILED=0

echo [1/3] Running Infrastructure Tests...
%PHP% %TESTS_DIR%\simple_test.php
if %ERRORLEVEL% NEQ 0 set FAILED=1
echo.

echo [2/3] Running Controller DI Tests...
%PHP% %TESTS_DIR%\test_controllers.php
if %ERRORLEVEL% NEQ 0 set FAILED=1
echo.

echo [3/3] Running Route Definition Tests...
%PHP% %TESTS_DIR%\test_routes.php
if %ERRORLEVEL% NEQ 0 set FAILED=1
echo.

echo ========================================
if %FAILED% EQU 0 (
    echo ALL TESTS PASSED!
    echo ========================================
    exit /b 0
) else (
    echo SOME TESTS FAILED!
    echo ========================================
    exit /b 1
)
