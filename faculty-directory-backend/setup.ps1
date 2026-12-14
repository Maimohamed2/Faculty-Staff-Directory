param(
    [string]$AppName = "faculty-directory"
)

$ErrorActionPreference = "Stop"
$Source = $PSScriptRoot
$Target = Join-Path (Get-Location) $AppName

Write-Host "`n=== Faculty Staff Directory - Laravel setup ===" -ForegroundColor Cyan

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    throw "PHP was not found in PATH. Add C:\xampp\php to PATH, then reopen PowerShell."
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    throw "Composer was not found. Install Composer and reopen PowerShell."
}
if (Test-Path $Target) {
    throw "The folder '$Target' already exists. Rename it or run this script from another folder."
}

Write-Host "Creating a fresh Laravel application..."
composer create-project laravel/laravel $Target --no-interaction
if ($LASTEXITCODE -ne 0) { throw "Laravel installation failed. Review the Composer error above." }

Write-Host "Copying the Faculty Directory application files..."
Get-ChildItem -LiteralPath $Source -Force |
    Where-Object { $_.Name -notin @("setup.sh", "setup.ps1", "README.md") } |
    ForEach-Object {
        Copy-Item -LiteralPath $_.FullName -Destination $Target -Recurse -Force
    }

Push-Location $Target
try {
    function Set-EnvValue([string]$Key, [string]$Value) {
        $envFile = Join-Path (Get-Location) ".env"
        $content = Get-Content $envFile -Raw
        $escapedKey = [regex]::Escape($Key)
        if ($content -match "(?m)^$escapedKey=") {
            $content = [regex]::Replace($content, "(?m)^$escapedKey=.*$", "$Key=$Value")
        } else {
            $content += "`r`n$Key=$Value`r`n"
        }
        [System.IO.File]::WriteAllText($envFile, $content, [System.Text.UTF8Encoding]::new($false))
    }

    Set-EnvValue "APP_URL" "http://127.0.0.1:8000"
    Set-EnvValue "AUTH_MODEL" "App\Models\Admin"
    Set-EnvValue "SESSION_LIFETIME" "30"
    Set-EnvValue "SESSION_DRIVER" "file"
    Set-EnvValue "DB_CONNECTION" "mysql"
    Set-EnvValue "DB_HOST" "127.0.0.1"
    Set-EnvValue "DB_PORT" "3306"
    Set-EnvValue "DB_DATABASE" "faculty_directory"
    Set-EnvValue "DB_USERNAME" "root"
    Set-EnvValue "DB_PASSWORD" ""

    Write-Host "`nCreate a MySQL database named faculty_directory in phpMyAdmin." -ForegroundColor Yellow
    Write-Host "If your MySQL root account has a password, edit DB_PASSWORD in this project's .env file."
    Read-Host "Press Enter after the database has been created"

    php artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw "Could not generate the Laravel application key." }

    php artisan migrate --seed
    if ($LASTEXITCODE -ne 0) { throw "Database migration or seeding failed. Check MySQL and .env." }

    php artisan storage:link
    if ($LASTEXITCODE -ne 0) { Write-Warning "Storage link was not created automatically. Photos may not display until it is fixed." }

    Write-Host "`nSetup completed." -ForegroundColor Green
    Write-Host "Start the app with: php artisan serve"
    Write-Host "Then open: http://127.0.0.1:8000"
    Write-Host "Demo admin login: admin / admin123"
}
finally {
    Pop-Location
}
