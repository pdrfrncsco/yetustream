# KyandaStream Live — Inicialização do Ambiente Local
$ErrorActionPreference = "Continue"

Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host "  KyandaStream Live — Inicialização do Ambiente Local     " -ForegroundColor Cyan
Write-Host "==========================================================" -ForegroundColor Cyan

# 1. Iniciar Docker Compose
Write-Host "`n🚀 1. A verificar contentores Docker..." -ForegroundColor Yellow
docker compose up -d

Write-Host "⏳ A aguardar prontidão do MariaDB e WordPress..." -ForegroundColor Yellow
$maxAttempts = 30
$attempt = 0
$dbReady = $false

while (-not $dbReady -and $attempt -lt $maxAttempts) {
    Start-Sleep -Seconds 2
    $attempt++
    $check = docker compose exec -T db mariadb-admin ping -h localhost -u root --password=root_dev_pass 2>$null
    if ($LASTEXITCODE -eq 0) {
        $dbReady = $true
    } else {
        Write-Host "." -NoNewline
    }
}

if ($dbReady) {
    Write-Host "`n✅ MariaDB está pronto!" -ForegroundColor Green
} else {
    Write-Host "`n⚠️ O MariaDB demorou a responder, prosseguindo..." -ForegroundColor Yellow
}

# 2. Verificar se o WordPress está instalado
Write-Host "`n🔍 2. A verificar instalação do WordPress..." -ForegroundColor Yellow
docker compose exec -T wpcli wp core is-installed 2>$null
$installed = ($LASTEXITCODE -eq 0)

if (-not $installed) {
    Write-Host "⚙️ A instalar WordPress inicial..." -ForegroundColor Yellow
    docker compose exec -T wpcli wp core install --url="http://localhost:8000" --title="KyandaStream Live Dev" --admin_user="admin" --admin_password="admin" --admin_email="admin@kyandastream.local" --skip-email
    Write-Host "✅ WordPress instalado com sucesso!" -ForegroundColor Green
} else {
    Write-Host "ℹ️ WordPress já se encontra instalado." -ForegroundColor Cyan
}

# 3. Configurar Permalinks
Write-Host "`n🔗 3. A configurar Permalinks para a REST API..." -ForegroundColor Yellow
docker compose exec -T wpcli wp rewrite structure '/%postname%/' --hard

# 4. Ativar o Plugin SportStream Live
Write-Host "`n🔌 4. A ativar o plugin KyandaStream Live..." -ForegroundColor Yellow
docker compose exec -T wpcli wp plugin activate sport-stream-live

# 5. Configurar URLs do Media Engine
Write-Host "`n📡 5. A sincronizar configurações do Media Engine..." -ForegroundColor Yellow
docker compose exec -T wpcli wp option update ssl_rtmp_url "rtmp://localhost:1935"
docker compose exec -T wpcli wp option update ssl_hls_url "http://localhost:8888"
docker compose exec -T wpcli wp option update ssl_webrtc_url "http://localhost:8889"

# 6. Criar Jogo de Exemplo se não existir
Write-Host "`n⚽ 6. A preparar jogo desportivo de demonstração..." -ForegroundColor Yellow
$matchCount = docker compose exec -T wpcli wp post list --post_type=sport_event --format=count 2>$null
$count = [int]($matchCount -replace '\D','')

if ($count -eq 0) {
    $postId = docker compose exec -T wpcli wp post create --post_type=sport_event --post_title="Petro de Luanda vs 1º de Agosto" --post_status=publish --porcelain
    $postId = ($postId -replace '\D','').Trim()

    if ($postId) {
        docker compose exec -T wpcli wp post meta update $postId _ssl_channel_slug "petro_vs_agosto"
        docker compose exec -T wpcli wp post meta update $postId _ssl_stream_key "kyanda_secreta_teste_123"
        docker compose exec -T wpcli wp post meta update $postId _ssl_team_home "Petro de Luanda"
        docker compose exec -T wpcli wp post meta update $postId _ssl_team_away "1º de Agosto"
        docker compose exec -T wpcli wp post meta update $postId _ssl_score_home 0
        docker compose exec -T wpcli wp post meta update $postId _ssl_score_away 0
        docker compose exec -T wpcli wp post meta update $postId _ssl_match_period "1ª Parte"
        docker compose exec -T wpcli wp post meta update $postId _ssl_event_status "scheduled"
        docker compose exec -T wpcli wp post meta update $postId _ssl_access_type "public"
        Write-Host "✅ Jogo de demonstração criado com ID: $postId!" -ForegroundColor Green
    }
} else {
    Write-Host "ℹ️ Jogo de demonstração já existente." -ForegroundColor Cyan
}

Write-Host "`n==========================================================" -ForegroundColor Green
Write-Host "  ✨ AMBIENTE LOCAL PRONTO A USAR! ✨                     " -ForegroundColor Green
Write-Host "==========================================================" -ForegroundColor Green
Write-Host "🌐 WordPress Painel: http://localhost:8000/wp-admin" -ForegroundColor White
Write-Host "   Utilizador:       admin" -ForegroundColor Gray
Write-Host "   Palavra-passe:    admin" -ForegroundColor Gray
Write-Host "----------------------------------------------------------" -ForegroundColor DarkGray
Write-Host "🎥 Jogo de Exemplo:  http://localhost:8000/live/petro-de-luanda-vs-1o-de-agosto/" -ForegroundColor White
Write-Host "----------------------------------------------------------" -ForegroundColor DarkGray
Write-Host "📡 Credenciais para o OBS Studio:" -ForegroundColor White
Write-Host "   Servidor:         rtmp://localhost:1935" -ForegroundColor Yellow
Write-Host "   Chave Stream:     petro_vs_agosto?key=kyanda_secreta_teste_123" -ForegroundColor Yellow
Write-Host "==========================================================" -ForegroundColor Green
