$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
$src = Join-Path $root "woocommerce-plugin\unboxing-proof-shield"
$dist = Join-Path $root "dist"
$zip = Join-Path $dist "unboxing-proof-shield-woocommerce.zip"

if (-not (Test-Path $dist)) {
  New-Item -ItemType Directory -Path $dist | Out-Null
}
if (Test-Path $zip) {
  Remove-Item $zip -Force
}

Compress-Archive -Path $src -DestinationPath $zip -CompressionLevel Optimal
Write-Host "Packaged WooCommerce plugin to: $zip"
