FROM docker.io/library/php:8.3-apache

# Enable Apache rewrite module for clean URLs
RUN a2enmod rewrite

# Install the image extensions the gallery needs:
#   gd   — resizing thumbnails
#   exif — reading the orientation flag so photos shot sideways display upright
RUN apt-get update && apt-get install -y \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd exif \
    && rm -rf /var/lib/apt/lists/*

# Configure Apache directory settings and suppress ServerName warnings
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/sites-available/000-default.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# Podman usage (rootless is the default; these commands work rootful too)
#
#   Build:
#     podman build -t autogallery-php .
#
#   Run, serving the current directory (live-editable), on http://localhost:8080
#     podman run --rm -p 8080:80 \
#       -v "$(pwd):/var/www/html:z" \
#       autogallery-php
#
# Notes:
#   -p 8080:80 replaces --network=host. Rootless Podman can't bind port 80, so
#   map a high host port (8080) to the container's 80. Use --network=host only
#   if you run rootful (sudo) and really want it; see below.
#
#   :z on the volume relabels it for SELinux (Fedora/RHEL/CentOS). Harmless on
#   distros without SELinux. Use :Z instead for a private (unshared) label.
#
#   Rootless file ownership: files created in the mount by the container's
#   www-data appear on the host owned by a high subuid, not you. That's normal.
#   If the container can't write cache/, either run set-permissions.sh so the
#   dir is group-writable, or add:  --userns=keep-id
#   which maps your host UID straight through so ownership just matches.
# ---------------------------------------------------------------------------
