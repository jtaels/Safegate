# Voer dit script uit op de eigen Windows-computer, niet op de bastion.
$ErrorActionPreference = 'Stop'

if (-not (Get-Command ssh -ErrorAction SilentlyContinue)) {
    throw 'OpenSSH ontbreekt. Installeer de optionele Windows-functie OpenSSH Client en probeer opnieuw.'
}

Write-Host 'Safegate SSH instellen: gebruik de actuele adressen en een lokaal bewaarde sleutel.'
Write-Host 'Vraag de hostsleutelvingerafdrukken vooraf via een vertrouwd kanaal op.'
$bastion = (Read-Host 'Publiek IPv4-adres van de bastion').Trim()
$app = (Read-Host 'Privaat IPv4-adres van de appserver (Enter voor 10.42.2.10)').Trim()
if (-not $app) { $app = '10.42.2.10' }
$user = (Read-Host 'SSH-gebruikersnaam voor beide servers (Enter voor ec2-user)').Trim()
if (-not $user) { $user = 'ec2-user' }
$key = (Read-Host 'Volledig pad naar het lokale prive-sleutelbestand').Trim().Trim('"')

foreach ($address in @($bastion, $app)) {
    $parsed = $null
    if (-not [System.Net.IPAddress]::TryParse($address, [ref]$parsed) -or
        $parsed.AddressFamily -ne [System.Net.Sockets.AddressFamily]::InterNetwork) {
        throw "Ongeldig IPv4-adres: $address"
    }
}
if ($user -notmatch '^[a-z_][a-z0-9_-]*[$]?$') { throw 'Ongeldige SSH-gebruikersnaam.' }
if (-not [System.IO.Path]::IsPathRooted($key) -or -not (Test-Path -LiteralPath $key -PathType Leaf)) {
    throw 'Geef het volledige pad naar een bestaand sleutelbestand op.'
}
if ($key -match '["\r\n]') { throw 'Het sleutelpad bevat ongeldige tekens.' }
$key = $key.Replace('\', '/')

$sshDir = Join-Path $env:USERPROFILE '.ssh'
$config = Join-Path $sshDir 'config'
New-Item -ItemType Directory -Force -Path $sshDir | Out-Null
$existing = ''
if (Test-Path -LiteralPath $config) {
    $existing = [System.IO.File]::ReadAllText($config)
    if ($existing -match '(?im)^\s*Host\s+[^\r\n]*(safegate-bastion|safegate-app)') {
        throw 'Een Safegate-alias bestaat mogelijk al in je SSH-configuratie. Controleer en wijzig deze handmatig.'
    }
    $backup = "$config.safegate-backup-$(Get-Date -Format 'yyyyMMdd-HHmmss-fffffff')"
    Copy-Item -LiteralPath $config -Destination $backup
    Write-Host "Reservekopie gemaakt: $backup"
}

$entries = @"
Host safegate-bastion
    HostName $bastion
    User $user
    IdentityFile "$key"

Host safegate-app
    HostName $app
    User $user
    IdentityFile "$key"
    ProxyJump safegate-bastion

"@
[System.IO.File]::WriteAllText($config, ($entries + "`r`n" + $existing), (New-Object System.Text.UTF8Encoding($false)))
Write-Host 'Configuratie opgeslagen. Beperk de Windows-bestandsrechten van de sleutel tot je eigen account.'
Write-Host 'Controleer bij de eerste verbinding de vingerafdrukken van beide hosts via een vertrouwd kanaal.'
$connect = Read-Host 'Nu verbinden met safegate-app? (j/N)'
if ($connect -match '^[jJ]$') {
    & ssh safegate-app
    exit $LASTEXITCODE
}
Write-Host 'Verbind later met: ssh safegate-app'
