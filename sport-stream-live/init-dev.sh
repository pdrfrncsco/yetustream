#!/bin/bash
set -e

echo "=========================================================="
echo "  KyandaStream Live — Inicialização do Ambiente Local     "
echo "=========================================================="

echo -e "\n🚀 1. A iniciar contentores Docker..."
docker compose up -d

echo -e "\n⏳ A aguardar prontidão do MariaDB..."
until docker compose exec -T db mariadb-admin ping -h localhost -u root --password=root_dev_pass --silent 2>/dev/null; do
    echo -n "."
    sleep 2
done
echo -e "\n✅ MariaDB está pronto!"

echo -e "\n🔍 2. A verificar instalação do WordPress..."
if ! docker compose exec -T wpcli wp core is-installed 2>/dev/null; then
    echo "⚙️ A instalar WordPress inicial..."
    docker compose exec -T wpcli wp core install \
        --url="http://localhost:8000" \
        --title="KyandaStream Live Dev" \
        --admin_user="admin" \
        --admin_password="admin" \
        --admin_email="admin@kyandastream.local" \
        --skip-email
    echo "✅ WordPress instalado com sucesso!"
else
    echo "ℹ️ WordPress já estava instalado."
fi

echo -e "\n🔗 3. A configurar Permalinks para a REST API..."
docker compose exec -T wpcli wp rewrite structure '/%postname%/' --hard

echo -e "\n🔌 4. A ativar o plugin KyandaStream Live..."
docker compose exec -T wpcli wp plugin activate sport-stream-live

echo -e "\n📡 5. A sincronizar configurações do Media Engine..."
docker compose exec -T wpcli wp option update ssl_rtmp_url "rtmp://localhost:1935"
docker compose exec -T wpcli wp option update ssl_hls_url "http://localhost:8888"
docker compose exec -T wpcli wp option update ssl_webrtc_url "http://localhost:8889"

echo -e "\n⚽ 6. A preparar jogo desportivo de demonstração..."
MATCH_COUNT=$(docker compose exec -T wpcli wp post list --post_type=sport_event --format=count 2>/dev/null || echo "0")

if [ "$MATCH_COUNT" -eq "0" ]; then
    POST_ID=$(docker compose exec -T wpcli wp post create \
        --post_type=sport_event \
        --post_title="Petro de Luanda vs 1º de Agosto" \
        --post_status=publish \
        --porcelain)

    POST_ID=$(echo "$POST_ID" | tr -d '\r\n ')

    if [ -n "$POST_ID" ]; then
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_channel_slug "petro_vs_agosto"
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_stream_key "kyanda_secreta_teste_123"
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_team_home "Petro de Luanda"
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_team_away "1º de Agosto"
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_score_home 0
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_score_away 0
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_match_period "1ª Parte"
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_event_status "scheduled"
        docker compose exec -T wpcli wp post meta update "$POST_ID" _ssl_access_type "public"
        echo "✅ Jogo de demonstração criado (ID: $POST_ID)!"
    fi
fi

echo -e "\n=========================================================="
echo "  ✨ AMBIENTE LOCAL PRONTO A USAR! ✨                     "
echo "=========================================================="
echo "🌐 WordPress Painel: http://localhost:8000/wp-admin"
echo "   Utilizador:       admin"
echo "   Palavra-passe:    admin"
echo "----------------------------------------------------------"
echo "🎥 Jogo de Exemplo:  http://localhost:8000/live/petro-de-luanda-vs-1o-de-agosto/"
echo "----------------------------------------------------------"
echo "📡 Credenciais para o OBS Studio:"
echo "   Servidor:         rtmp://localhost:1935"
echo "   Chave Stream:     petro_vs_agosto?key=kyanda_secreta_teste_123"
echo "=========================================================="
