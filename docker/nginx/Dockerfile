FROM nginx:stable-alpine

# Certyfikat samopodpisany dla localhost (tylko do pracy lokalnej, przeglądarka pokaże ostrzeżenie).
# Klucz powstaje podczas budowania obrazu i nie jest przechowywany w repozytorium.
RUN apk add --no-cache openssl \
    && mkdir -p /etc/nginx/certs \
    && openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
        -keyout /etc/nginx/certs/localhost.key \
        -out /etc/nginx/certs/localhost.crt \
        -subj "/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"

# Obraz nginx podstawia zmienne APP_* w szablonie i zapisuje wynik jako conf.d/default.conf.
COPY docker/nginx/nginx.conf /etc/nginx/templates/default.conf.template
ENV NGINX_ENVSUBST_FILTER=^APP_
WORKDIR /app
