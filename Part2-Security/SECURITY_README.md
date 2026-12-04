# Part 2 — Security

This guide covers the two required standalone CMD workflows. For the optional NetScope browser interface, see the [Security GUI guide](GUI_BACKEND.md).

## Task 1 — Certificate and key generation

`gen_cpp.bat` uses OpenSSL to generate an encrypted RSA private key and a self-signed X.509 certificate. It extracts the public key from the certificate and opens all three PEM files in Notepad.

## Prerequisites

- Windows Command Prompt (CMD).
- Git available in CMD. If needed, install Git and open a new CMD window. [Official Git for Windows download](https://git-scm.com/install/windows)
- Portable OpenSSL 3.2.4 in the project layout described below.
- Windows Notepad for viewing the PEM files and Windows `FC.exe` for binary comparisons.

Run `git --version` in CMD to verify Git is available. Part 2 runs independently of PHP, SNMP, and Part 1. The batch scripts use the project-relative OpenSSL executable, so no permanent PATH change is required for OpenSSL.

## Get the project

### Fresh clone

From CMD, run these commands from the folder where you want to keep the project.

```cmd
git clone https://github.com/AbdEng2006/networks2-snmp-security.git
cd networks2-snmp-security
git switch main
```

### Existing clone

Open CMD in the repository root and update local `main` with a fast-forward-only pull.

```cmd
git switch main
git pull --ff-only origin main
```

## Set up portable OpenSSL

Use the 64-bit portable OpenSSL 3.2.4 bundled with PortableGit 2.48.1. The bundle is a local prerequisite because Git ignores `tools/`. Both batch files locate OpenSSL in the repository-level tools directory relative to their own location, so no PATH setup is needed.

If the bundle is missing, download and run the self-extracting archive. Choose `tools\git-openssl-3.2.4` inside the repository root as the extraction destination. Keep the full extracted directory structure so OpenSSL can find its supporting files. [Official PortableGit 2.48.1 download (64-bit)](https://github.com/git-for-windows/git/releases/download/v2.48.1.windows.1/PortableGit-2.48.1-64-bit.7z.exe)

The key paths relative to the repository root are:

```text
Part2-Security\gen_cpp.bat
Part2-Security\encdec.bat
Part2-Security\SECURITY_README.md
tools\git-openssl-3.2.4\usr\bin\openssl.exe
tools\git-openssl-3.2.4\usr\ssl\openssl.cnf
```

Check both files from CMD:

```cmd
tools\git-openssl-3.2.4\usr\bin\openssl.exe version
dir tools\git-openssl-3.2.4\usr\ssl\openssl.cnf
```

The first command should report `OpenSSL 3.2.4`. The second should list `openssl.cnf`.

## Generate the files

From the repository root, replace the quoted placeholder with your actual name. Keep the quotes, especially if the name contains spaces.

```cmd
Part2-Security\gen_cpp.bat "Actual Student Name"
```

Enter your own details directly in the terminal when OpenSSL prompts. Replace sample defaults such as `AU`, `Some-State`, and `Internet Widgits Pty Ltd` with your actual information. To skip an optional field, enter a single dot if it has a default, or press Enter if it has no default.

| Prompt | What to enter |
| --- | --- |
| PEM pass phrase | Choose a private-key passphrase and enter it again when prompted to confirm. |
| Country Name | Your two-letter country code. |
| State or Province Name | Your actual state or province. |
| Locality Name | Your actual city or locality. |
| Organization Name | Your university registration number and father's name, together in this field. |
| Organizational Unit Name | Your surname. |
| Common Name | Your actual student name, matching the command-line argument. |
| Email Address | Optional. Press Enter to leave it blank. |

With the bundled configuration, the script generates an RSA 2048-bit key and a certificate valid for 30 days. The files appear in your current CMD directory and open in Notepad. The example runs from the repository root.

| File | Purpose |
| --- | --- |
| `<YourName>PrivateKey.pem` | Encrypted private key. Keep it and its passphrase private. |
| `<YourName>Certificate.pem` | Self-signed certificate containing your subject details and public key. This is the file to exchange. |
| `<YourName>PublicKey.pem` | Standalone public key extracted from the certificate. |

## Exchange certificates

Each teammate runs the script with their own actual details. Send only your `<YourName>Certificate.pem` to your teammate through your agreed channel, and receive their certificate in return. The certificate contains your student details, so keep the exchange private. Never share or commit private keys or passphrases. Keep generated PEM files out of Git.

## Troubleshooting

| Problem | What to check |
| --- | --- |
| OpenSSL or its configuration is missing | Run both verification commands above. Recheck the extraction directory and make sure it contains `usr\bin` and `usr\ssl` directly beneath the portable bundle directory. |
| An output file already exists | The script stops if any of the three output names already exists. Keep the existing files and review them before trying again. |
| The script prints usage | Supply exactly one non-empty name argument. Put the full name in double quotes. |

## Task 2 — Encryption, decryption, and SHA-256 hashing

Use Windows Command Prompt (CMD) and the same project-relative portable OpenSSL 3.2.4 setup shown above. Open CMD in the repository root and verify that `tools\git-openssl-3.2.4\usr\bin\openssl.exe version` reports `OpenSSL 3.2.4`.

The input must be an existing regular file. The secret file is written in your current CMD directory. The other four outputs are written beside the input file. The first command creates a sample `test.txt` only if that path is absent. If `test.txt` already exists, the second command will use that file, so check it first. Replace `YourName` with your name. Use double quotes if an argument contains spaces.

```cmd
if not exist "test.txt" echo Task 2 encryption and decryption test.>test.txt
Part2-Security\encdec.bat test.txt YourName
```

The script performs these steps in order.

1. Generate 32 random bytes and save them as 64 hexadecimal characters in the secret file.
2. Encrypt the original using AES-256-CBC and PBKDF2, with the secret file supplied through `-pass file:`.
3. Store the original file's SHA-256 hash in binary form.
4. Decrypt the encrypted file using the same secret file.
5. Compare the original and decrypted files byte for byte using `FC.exe /B`.
6. Store the decrypted file's SHA-256 hash in binary form.
7. Compare the two binary hash files using `FC.exe /B`.

| Generated file | Purpose |
| --- | --- |
| `YourNamekey.hex` | Secret used for encryption and decryption. |
| `test.txt.enc` | Encrypted copy of the sample file. |
| `test.txt.sha256` | Binary SHA-256 hash of the original file. |
| `test.txt.dec` | Decrypted copy of the sample file. |
| `test.txt.dec.sha256` | Binary SHA-256 hash of the decrypted file. |

A successful run exits with code `0` and prints:

```text
File and SHA-256 comparisons passed.
```

### Verified test results

The Windows CMD test used `encdec.bat test.txt Hala` with a 40-byte fixture in a temporary directory. **All 10 checks passed.**

| Check | Verified result |
| --- | --- |
| Exit code | `0` |
| Expected files | All five were created. |
| Secret format | 64 hexadecimal characters plus one line-ending byte, for 65 bytes total. |
| Encrypted file | 64 bytes and different from the original. |
| Decrypted file | 40 bytes and identical to the original byte for byte. |
| Hash file sizes | Both were 32 bytes. |
| Hash comparison | The two hash files were identical. |
| Git ignore coverage | All five output names matched the repository's ignore rules. |
| Repository scope | The fixture stayed intact and no unrelated project files changed. |
| Directory input | Rejected with exit code `1` before generating a secret. |

The script stops if any expected output already exists. A failed run may leave partial outputs. Move or remove existing outputs, including any partial files, before retrying. Never share or commit secret key files (`*key.hex`).
