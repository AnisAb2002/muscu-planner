# Image de base : PHP 8.5.13 avec le serveur web Apache
FROM php:8.5.13-apache

# Version de l'application, fournie au moment du build (v1.0.0, etc.)
ARG APP_VERSION=dev
ENV APP_VERSION=${APP_VERSION}

# Copie du code dans le dossier web d'Apache
COPY src/ /var/www/html/

# Docker teste l'app toutes les 10 s. Sans cela, le rollback automatique ne marche pas.
HEALTHCHECK --interval=10s --timeout=3s --start-period=5s --retries=3 \
  CMD curl -fsS http://localhost/health.php || exit 1