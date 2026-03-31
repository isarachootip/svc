# SVC Repair — ขึ้น Docker stack (รันหลังเปิด Docker Desktop แล้ว)
$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    Write-Host "Created .env from .env.example"
}

docker compose build
docker compose up -d
docker compose ps
Write-Host ""
$port = "8080"
if (Test-Path ".env") {
    $m = Select-String -Path ".env" -Pattern "^HTTP_PORT=(\d+)" | Select-Object -First 1
    if ($m) { $port = $m.Matches.Groups[1].Value }
}
Write-Host "เปิดเบราว์เซอร์: http://localhost:$port  (login test_am / 1234)" -ForegroundColor Green
Write-Host "ถ้าเห็นหน้า Apache Not Found ที่ :8080 = XAMPP แย่งพอร์ต → ตั้ง HTTP_PORT=9080 ใน .env" -ForegroundColor Yellow
