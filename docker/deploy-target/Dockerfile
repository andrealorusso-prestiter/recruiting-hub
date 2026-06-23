FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y \
    openssh-server \
    nginx \
    software-properties-common \
    && add-apt-repository ppa:ondrej/php \
    && apt-get update && apt-get install -y \
    php8.2-cli \
    php8.2-fpm \
    php8.2-mbstring \
    php8.2-xml \
    php8.2-mysql \
    php8.2-zip \
    php8.2-curl \
    php8.2-bcmath \
    php8.2-intl \
    rsync \
    git \
    unzip \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Installa Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Utente "sail" (stesso dell'immagine Sail, coerente con deploy.php)
RUN useradd -m -s /bin/bash sail \
    && mkdir -p /home/sail/.ssh \
    && chmod 700 /home/sail/.ssh \
    && chown -R sail:sail /home/sail \
    && mkdir -p /var/www/deployed \
    && chown sail:sail /var/www/deployed

# Configurazione SSH: solo chiave pubblica, no password
RUN mkdir /run/sshd && \
    sed -i 's/#PermitRootLogin prohibit-password/PermitRootLogin no/' /etc/ssh/sshd_config && \
    sed -i 's/#PasswordAuthentication yes/PasswordAuthentication no/' /etc/ssh/sshd_config && \
    echo "PubkeyAuthentication yes" >> /etc/ssh/sshd_config

COPY entrypoint.sh /entrypoint.sh
COPY nginx-laravel.conf /etc/nginx/sites-available/laravel
RUN chmod +x /entrypoint.sh \
    && ln -sf /etc/nginx/sites-available/laravel /etc/nginx/sites-enabled/laravel \
    && rm -f /etc/nginx/sites-enabled/default \
    # php-fpm e nginx girano come sail per leggere i file deployati
    && sed -i 's/^user = www-data/user = sail/' /etc/php/8.2/fpm/pool.d/www.conf \
    && sed -i 's/^group = www-data/group = sail/' /etc/php/8.2/fpm/pool.d/www.conf \
    && sed -i 's/^listen.owner = www-data/listen.owner = sail/' /etc/php/8.2/fpm/pool.d/www.conf \
    && sed -i 's/^listen.group = www-data/listen.group = sail/' /etc/php/8.2/fpm/pool.d/www.conf \
    && sed -i 's/^user www-data;/user sail;/' /etc/nginx/nginx.conf

EXPOSE 22 80

ENTRYPOINT ["/entrypoint.sh"]
