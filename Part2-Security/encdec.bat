@echo off
setlocal DisableDelayedExpansion

if "%~1"=="" goto usage
if "%~2"=="" goto usage
if not "%3"=="" goto usage

set "OPENSSL=%~dp0..\tools\git-openssl-3.2.4\usr\bin\openssl.exe"
set "INPUT=%~f1"
set "KEY=%~2key.hex"

if not exist "%OPENSSL%" (
    echo Portable OpenSSL 3.2.4 was not found. 1>&2
    exit /b 1
)
if not exist "%INPUT%" goto bad_input
for %%I in ("%INPUT%") do set "INPUT_ATTRIBUTES=%%~aI"
if /i "%INPUT_ATTRIBUTES:~0,1%"=="d" goto bad_input

for %%F in ("%KEY%" "%INPUT%.enc" "%INPUT%.sha256" "%INPUT%.dec" "%INPUT%.dec.sha256") do (
    if exist "%%~F" (
        echo Output already exists: "%%~F" 1>&2
        exit /b 1
    )
)

rem 1. Generate a 32-byte secret encoded as hex.
"%OPENSSL%" rand -hex -out "%KEY%" 32 || goto failed

rem 2. Encrypt the original file with AES-256-CBC and PBKDF2.
"%OPENSSL%" enc -aes-256-cbc -pbkdf2 -in "%INPUT%" -out "%INPUT%.enc" -pass "file:%KEY%" || goto failed

rem 3. Save the original file's SHA-256 hash in binary form.
"%OPENSSL%" dgst -sha256 -binary -out "%INPUT%.sha256" "%INPUT%" || goto failed

rem 4. Decrypt the ciphertext with the same secret.
"%OPENSSL%" enc -d -aes-256-cbc -pbkdf2 -in "%INPUT%.enc" -out "%INPUT%.dec" -pass "file:%KEY%" || goto failed

rem 5. Compare the original and decrypted files byte for byte.
"%SystemRoot%\System32\FC.exe" /B "%INPUT%" "%INPUT%.dec" >nul
if errorlevel 1 (
    echo Original and decrypted file comparison failed. 1>&2
    exit /b 1
)

rem 6. Save the decrypted file's SHA-256 hash in binary form.
"%OPENSSL%" dgst -sha256 -binary -out "%INPUT%.dec.sha256" "%INPUT%.dec" || goto failed

rem 7. Compare the two binary hash files.
"%SystemRoot%\System32\FC.exe" /B "%INPUT%.sha256" "%INPUT%.dec.sha256" >nul
if errorlevel 1 (
    echo SHA-256 hash comparison failed. 1>&2
    exit /b 1
)

echo File and SHA-256 comparisons passed.
exit /b 0

:usage
echo Usage: encdec.bat "filename" "yourname" 1>&2
exit /b 2

:bad_input
echo Input must be an existing file. 1>&2
exit /b 1

:failed
echo OpenSSL failed. Review any output files created before the failure. 1>&2
exit /b 1
