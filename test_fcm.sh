#!/bin/bash
TOKEN="aadde3efb824e31a2a29225d00067d77f16dae783f974cb5f705b608acf1f667"
URL="https://intranet.securitydashboard.fr/api/emergency/alert"

# Ecrire le JSON dans un fichier pour eviter les problemes d'echappement
cat > /tmp/alert.json << 'EOF'
{"title":"TEST ALERTE","message":"Test notification FCM","latitude":48.8566,"longitude":2.3522,"severity":"high"}
EOF

echo "=== Contenu JSON ==="
cat /tmp/alert.json
echo ""
echo "=== Envoi ==="
curl -v "$URL" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  --data-binary @/tmp/alert.json
echo ""
