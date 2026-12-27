$ErrorActionPreference = 'Stop'

$root = $PSScriptRoot
$zipRoot = 'ait-multilingual-translate'
$zipPath = Join-Path $PSScriptRoot ($zipRoot + '.zip')

if (-not (Test-Path (Join-Path $root 'ait-multilingual-translate.php'))) {
    $nestedRoot = Join-Path $PSScriptRoot 'wp-ai-translate'
    if (Test-Path (Join-Path $nestedRoot 'ait-multilingual-translate.php')) {
        $root = $nestedRoot
    }
}

if (-not (Test-Path (Join-Path $root 'ait-multilingual-translate.php'))) {
    throw "Plugin source folder was not found: $root"
}

if (Test-Path $zipPath) {
    Remove-Item -LiteralPath $zipPath -Force
}

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)

try {
    $manifest = Join-Path $root 'runtime-files.txt'
    foreach ($relative in (Get-Content -LiteralPath $manifest)) {
        if ($relative -notmatch '^[a-zA-Z0-9_.-]+(/[a-zA-Z0-9_.-]+)*$' -or $relative.Split('/') -contains '..') {
            throw "Unexpected plugin file name: $relative"
        }
        $sourceFile = Join-Path $root $relative
        if (-not (Test-Path -LiteralPath $sourceFile -PathType Leaf)) {
            throw "Missing plugin file: $relative"
        }
        $entryName = $zipRoot + '/' + ($relative -replace '\\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
            $zip,
            $sourceFile,
            $entryName,
            [System.IO.Compression.CompressionLevel]::Optimal
        ) | Out-Null
    }
}
finally {
    $zip.Dispose()
}

Write-Host "Built $zipPath"
