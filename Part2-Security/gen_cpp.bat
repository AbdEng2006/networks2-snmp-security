@echo off
setlocal DisableDelayedExpansion

if "%~1"=="" goto usage
if not "%~2"=="" goto usage

set "SSL=%~dp0..\tools\git-openssl-3.2.4\usr"
set "NAME=%~1"

rem Protect any existing outputs.
if exist "%NAME%PrivateKey.pem" goto exists
if exist "%NAME%Certificate.pem" goto exists
if exist "%NAME%PublicKey.pem" goto exists

rem Enter your actual details when OpenSSL prompts.
echo Common Name: enter the same actual name as the argument.
echo Organization Name: enter your university registration number and father's name.
echo Organizational Unit Name: enter your surname.
echo Use actual values for other fields, or enter a dot to leave optional fields blank.
"%SSL%\bin\openssl.exe" req -config "%SSL%\ssl\openssl.cnf" -new -x509 -keyout "%NAME%PrivateKey.pem" -out "%NAME%Certificate.pem"
if errorlevel 1 exit /b 1

rem Extract the public key from the certificate.
"%SSL%\bin\openssl.exe" x509 -in "%NAME%Certificate.pem" -pubkey -noout -out "%NAME%PublicKey.pem"
if errorlevel 1 exit /b 1

start "" notepad.exe "%NAME%PrivateKey.pem"
start "" notepad.exe "%NAME%Certificate.pem"
start "" notepad.exe "%NAME%PublicKey.pem"
exit /b

:usage
echo Usage: gen_cpp.bat "Actual Student Name" 1>&2
exit /b 2

:exists
echo An output file already exists. 1>&2
exit /b 1

