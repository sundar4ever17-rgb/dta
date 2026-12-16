param([switch]$Build)
$ErrorActionPreference = 'Stop'
$navigatorRoot = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
Push-Location $navigatorRoot
try {
    if (!(Test-Path -LiteralPath '.navigator.env')) {
        throw 'Create .navigator.env using scripts/navigator/bootstrap-token.php or an existing platform token. See docs/navigator-integration.md.'
    }
    $navigatorCompose = @('-f', 'docker-compose.yml', '-f', 'docker-compose.override.yml')
    if (Test-Path -LiteralPath 'docker-compose.pallet.yml') {
        $navigatorCompose += @('-f', 'docker-compose.pallet.yml')
    }
    $navigatorCompose += @('-f', 'docker-compose.navigator.yml')
    if ($Build) {
        & docker compose @navigatorCompose build application navigator
        if ($LASTEXITCODE -ne 0) { throw 'Navigator build failed.' }
    }
    & docker compose @navigatorCompose up -d --no-deps application queue scheduler navigator
    if ($LASTEXITCODE -ne 0) { throw 'Navigator startup failed.' }
    # The existing HTTP proxy resolves application once at startup. Refresh
    # its upstream after Compose replaces the application container.
    & docker compose @navigatorCompose exec -T httpd nginx -s reload
    if ($LASTEXITCODE -ne 0) { throw 'HTTP proxy reload failed.' }
} finally {
    Pop-Location
}
