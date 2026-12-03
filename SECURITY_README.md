# Part 2 — Security

## Task 1 — Certificate and key generation

`gen_cpp.bat` uses OpenSSL to generate an encrypted RSA private key and a self-signed X.509 certificate. It extracts the public key from the certificate and opens all three PEM files in Notepad.

## Get the branch

Open Windows Command Prompt (CMD) in the repository root. If this is your first checkout of the branch, run:

```cmd
git fetch origin
git switch --track origin/feature/security
```

If you already have a local `feature/security` branch, run:

```cmd
git fetch origin
git switch feature/security
git pull --ff-only
```

## Set up portable OpenSSL

Use the 64-bit portable OpenSSL 3.2.4 bundled with PortableGit 2.48.1. The bundle is a local prerequisite because Git ignores `tools/`. The batch file locates OpenSSL relative to itself, so no PATH setup is needed.

If the bundle is missing, download and run the self-extracting archive. Choose `tools\git-openssl-3.2.4` inside the repository root as the extraction destination. Keep the full extracted directory structure so OpenSSL can find its supporting files. [Official PortableGit 2.48.1 download (64-bit)](https://github.com/git-for-windows/git/releases/download/v2.48.1.windows.1/PortableGit-2.48.1-64-bit.7z.exe)

The key paths relative to the repository root are:

```text
gen_cpp.bat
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
gen_cpp.bat "Actual Student Name"
```

Enter your own details directly in the terminal when OpenSSL prompts.

| Prompt | What to enter |
| --- | --- |
| PEM pass phrase | Choose a private-key passphrase and enter it again when prompted to confirm. |
| Country Name | Your two-letter country code. |
| State or Province Name | Your actual state or province. |
| Locality Name | Your actual city or locality. |
| Organization Name | Your university registration number and father's name, together in this field. |
| Organizational Unit Name | Your surname. |
| Common Name | Your actual student name, matching the command-line argument. |

With the bundled configuration, the script generates an RSA 2048-bit key and a certificate valid for 30 days. If you run it from the repository root, the files appear there and open in Notepad.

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
