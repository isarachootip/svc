# SVC Repair — ขึ้น Docker ด้วย IP http://10.77.19.135 (พอร์ต 80)
# รันบนเครื่องที่เป็นเซิร์ฟเวอร์จริง (หรือเครื่องที่มี IP นี้ใน LAN)
# ต้องเปิด Docker Desktop ก่อน

$ErrorActionPreference = "Stop"
Set-Location $PSScriptRoot

$envFile = Join-Path $PSScriptRoot "env.10.77.19.135"
if (-not (Test-Path $envFile)) {
    Write-Error "ไม่พบ $envFile"
    exit 1
}

Write-Host "ใช้ไฟล์: env.10.77.19.135" -ForegroundColor Cyan
Write-Host "หลังขึ้นแล้วเปิด: http://10.77.19.135" -ForegroundColor Green
Write-Host "หมายเหตุ: พอร์ต 80 บน Windows อาจต้องรัน PowerShell แบบ Administrator" -ForegroundColor Yellow
Write-Host ""

docker compose --env-file $envFile build
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

docker compose --env-file $envFile up -d
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

docker compose --env-file $envFile ps
