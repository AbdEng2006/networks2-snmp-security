$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
$projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$outputDirectory = Join-Path $projectRoot 'output/part1'
New-Item -ItemType Directory -Force -Path $outputDirectory | Out-Null
$archivePath = Join-Path $outputDirectory 'NetScope-Part1.zip'

# Explicit source roots; never copy the local configuration, runtime, or Git state.
$sourceFiles = @('README.md', '.gitignore', '.gitattributes', 'config/example.php') |
    ForEach-Object { Get-Item -LiteralPath (Join-Path $projectRoot $_) }
foreach ($directory in @('public', 'src', 'scripts', 'tests', 'docs', '.run')) {
    $sourceFiles += @(Get-ChildItem -LiteralPath (Join-Path $projectRoot $directory) -Recurse -File)
}

$stream = [IO.File]::Open($archivePath, [IO.FileMode]::Create)
$archive = New-Object IO.Compression.ZipArchive($stream, [IO.Compression.ZipArchiveMode]::Create)
try {
    foreach ($source in $sourceFiles) {
        $relative = $source.FullName.Substring($projectRoot.Length + 1).Replace('\', '/')
        if ($relative -match '^config/(?!example\.php$)' -or $relative -match '\.(pem|hex|key)$') {
            throw 'Unexpected sensitive file in package selection.'
        }
        $entry = $archive.CreateEntry($relative, [IO.Compression.CompressionLevel]::Optimal)
        $inputStream = [IO.File]::OpenRead($source.FullName)
        $entryStream = $entry.Open()
        try { $inputStream.CopyTo($entryStream) } finally { $entryStream.Dispose(); $inputStream.Dispose() }
    }
} finally {
    $archive.Dispose()
    $stream.Dispose()
}
Write-Output ('Created source archive: ' + $archivePath)
Write-Output ('Source files: ' + $sourceFiles.Count)
Write-Output ('SHA256: ' + (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash)
