#!/bin/bash

# Script pour générer les clés JWT

# Vérifier si le répertoire config/jwt existe, sinon le créer
if [ ! -d "config/jwt" ]; then
    mkdir -p config/jwt
    echo "Répertoire config/jwt créé."
else
    echo "Le répertoire config/jwt existe déjà."
fi

# Définir une passphrase par défaut si non fournie
PASSPHRASE=${1:-"omniowl_jwt_secret"}

# Générer la clé privée
echo "Génération de la clé privée..."
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096 -pass pass:$PASSPHRASE

# Générer la clé publique à partir de la clé privée
echo "Génération de la clé publique..."
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout -passin pass:$PASSPHRASE

# Vérifier si les clés ont été générées avec succès
if [ -f "config/jwt/private.pem" ] && [ -f "config/jwt/public.pem" ]; then
    echo "Les clés JWT ont été générées avec succès!"
    echo "Phrase secrète utilisée: $PASSPHRASE"
    echo "N'oubliez pas d'ajouter cette phrase secrète dans votre fichier .env.local sous la forme JWT_PASSPHRASE=$PASSPHRASE"
else
    echo "Erreur lors de la génération des clés JWT."
    exit 1
fi

# Définir les permissions appropriées
chmod 600 config/jwt/private.pem
chmod 644 config/jwt/public.pem
echo "Permissions des clés définies correctement." 