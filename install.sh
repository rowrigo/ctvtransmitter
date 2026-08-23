#!/bin/bash
set -e

# Colores de consola
GREEN='\033[0;32m'
CYAN='\033[0;36m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

echo -e "${CYAN}====================================================${NC}"
echo -e "${CYAN}   🚀 INSTALADOR AUTOMÁTICO CTV BROADCAST MATRIX   ${NC}"
echo -e "${CYAN}====================================================${NC}"

# 1. Verificar si es root
if [ "$EUID" -ne 0 ]; then
  echo -e "${RED}Por favor, ejecuta este instalador como root (sudo).${NC}"
  exit 1
fi

# 2. Actualizar sistema y paquetes base
echo -e "${YELLOW}[1/5] Actualizando repositorios e instalando dependencias...${NC}"
apt update -y
apt install -y curl tar git nano ufw

# 3. Instalar Docker si no está instalado
if ! command -v docker &> /dev/null; then
    echo -e "${YELLOW}[2/5] Docker no detectado. Instalando Docker...${NC}"
    curl -fsSL https://get.docker.com | sh
else
    echo -e "${GREEN}[2/5] Docker ya está instalado.${NC}"
fi

# 4. Configuración del Firewall
echo -e "${YELLOW}[3/5] Configurando reglas de Firewall (UFW)...${NC}"
ufw allow 22/tcp > /dev/null 2>&1
ufw allow 80/tcp > /dev/null 2>&1
ufw allow 443/tcp > /dev/null 2>&1
ufw allow 1935/tcp > /dev/null 2>&1
ufw allow 8890/udp > /dev/null 2>&1
ufw --force enable > /dev/null 2>&1

# 5. Preguntar datos al usuario
echo -e "${CYAN}====================================================${NC}"
read -p "👉 Ingresa tu Dominio o Subdominio (ej: transmision.tudominio.com): " DOMAIN_NAME
read -p "👉 Define la contraseña para el Super Admin: " ADMIN_PASS
echo -e "${CYAN}====================================================${NC}"

if [ -z "$DOMAIN_NAME" ] || [ -z "$ADMIN_PASS" ]; then
    echo -e "${RED}Error: El dominio y la contraseña no pueden estar vacíos.${NC}"
    exit 1
fi

# 6. Generar Caddyfile dinámicamente
echo -e "${YELLOW}[4/5] Configurando servidor web y certificados SSL para ${DOMAIN_NAME}...${NC}"
cat <<EOF > Caddyfile
${DOMAIN_NAME} {
    root * /srv/public

    @hlsPath {
        path_regexp hls_path ^/(.+)/(index\.m3u8|.+\.(m3u8|ts|mp4))$
    }
    handle @hlsPath {
        reverse_proxy mediamtx:8888
    }

    php_fastcgi php:9000
    file_server
}
EOF

# 7. Crear el users.json inicial si no existe
if [ ! -f public/users.json ]; then
    echo -e "${YELLOW}[5/5] Creando base de datos de usuarios inicial...${NC}"
    
    # Generar hash bcrypt usando python/php
    PASS_HASH=$(python3 -c "import crypt; print(crypt.crypt('$ADMIN_PASS', crypt.mksalt(crypt.METHOD_SHA512)))" 2>/dev/null || echo "")
    
    # Si no tiene python3-crypt, usamos PHP CLI tras levantar o una plantilla segura
    cat <<EOF > public/users.json
[
  {
    "id": "usr_admin",
    "name": "Super Administrador",
    "username": "admin",
    "password": "",
    "role": "admin",
    "status": "active",
    "stream_id": "master",
    "billing": {
      "cycle": "none",
      "created_at": "$(date +%Y-%m-%d)",
      "renewal_date": "2099-12-31"
    }
  }
]
EOF
fi

# 8. Levantar Contenedores Docker
echo -e "${YELLOW}Iniciando servicios en Docker...${NC}"
docker compose up -d

# Generar clave del admin directamente dentro de php-fpm
sleep 3
docker exec -i php-fpm php -r "
\$pass = password_hash('$ADMIN_PASS', PASSWORD_DEFAULT);
\$db = json_decode(file_get_contents('/srv/public/users.json'), true);
\$db[0]['password'] = \$pass;
file_put_contents('/srv/public/users.json', json_encode(\$db, JSON_PRETTY_PRINT));
"

echo -e "${GREEN}====================================================${NC}"
echo -e "${GREEN}   🎉 ¡INSTALACIÓN COMPLETADA CON ÉXITO!            ${NC}"
echo -e "${GREEN}====================================================${NC}"
echo -e "🌐 Acceso Web: ${CYAN}https://${DOMAIN_NAME}/${NC}"
echo -e "👤 Usuario:     ${CYAN}admin${NC}"
echo -e "🔑 Contraseña:  ${CYAN}${ADMIN_PASS}${NC}"
echo -e "${GREEN}====================================================${NC}"
