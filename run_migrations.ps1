# PowerShell script to run SQL migrations for the simulador project
Param(
    [string]$MySqlUser = 'root',
    [string]$Database = 'law'
)

Write-Host "This script will run SQL files in db_migrations against database '$Database' as user '$MySqlUser'."
$pwd = Read-Host -Prompt "Enter MySQL password (hidden)" -AsSecureString
$BSTR = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($pwd)
$UnsecurePassword = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($BSTR)

$migrations = Get-ChildItem -Path (Join-Path $PSScriptRoot 'db_migrations') -Filter '*.sql' | Sort-Object Name
foreach ($m in $migrations) {
    Write-Host "Running migration: $($m.Name)"
    $cmd = "mysql -u $MySqlUser -p`"$UnsecurePassword`" $Database < `"$($m.FullName)`""
    cmd.exe /c $cmd
    if ($LASTEXITCODE -ne 0) { Write-Host "Migration failed: $($m.Name)" -ForegroundColor Red; break }
}

Write-Host "Done."
