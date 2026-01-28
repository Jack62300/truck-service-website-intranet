#!/bin/bash
# Script pour installer et configurer le worker Messenger sur le serveur local

set -e

echo "==> Configuration du worker Messenger pour TWV Intranet"

# Créer le répertoire de logs
sudo mkdir -p /var/log/twvparkintranet
sudo chown www-data:www-data /var/log/twvparkintranet

# Copier le fichier de service systemd
sudo cp /var/www/app/twv/twvparkintranet/deploy/messenger-worker.service /etc/systemd/system/twv-messenger.service

# Recharger systemd
sudo systemctl daemon-reload

# Activer le service au démarrage
sudo systemctl enable twv-messenger.service

# Démarrer/Redémarrer le service
sudo systemctl restart twv-messenger.service

# Afficher le statut
sudo systemctl status twv-messenger.service

echo "==> Worker Messenger configuré avec succès!"
echo "==> Commandes utiles:"
echo "    - Voir les logs: sudo journalctl -u twv-messenger -f"
echo "    - Redémarrer: sudo systemctl restart twv-messenger"
echo "    - Arrêter: sudo systemctl stop twv-messenger"
