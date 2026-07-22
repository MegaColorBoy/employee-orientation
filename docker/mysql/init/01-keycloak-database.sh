#!/bin/bash
set -e

: "${KEYCLOAK_DB_DATABASE:?KEYCLOAK_DB_DATABASE is required}"
: "${KEYCLOAK_DB_USERNAME:?KEYCLOAK_DB_USERNAME is required}"
: "${KEYCLOAK_DB_PASSWORD:?KEYCLOAK_DB_PASSWORD is required}"

if [[ ! "$KEYCLOAK_DB_DATABASE" =~ ^[A-Za-z0-9_]+$ ]]; then
    echo "KEYCLOAK_DB_DATABASE may contain only letters, numbers, and underscores" >&2
    exit 1
fi

if [[ ! "$KEYCLOAK_DB_USERNAME" =~ ^[A-Za-z0-9_]+$ ]]; then
    echo "KEYCLOAK_DB_USERNAME may contain only letters, numbers, and underscores" >&2
    exit 1
fi

escaped_password=${KEYCLOAK_DB_PASSWORD//\\/\\\\}
escaped_password=${escaped_password//\'/\'\'}

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql --protocol=socket -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`$KEYCLOAK_DB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$KEYCLOAK_DB_USERNAME'@'%' IDENTIFIED BY '$escaped_password';
GRANT ALL PRIVILEGES ON \`$KEYCLOAK_DB_DATABASE\`.* TO '$KEYCLOAK_DB_USERNAME'@'%';
FLUSH PRIVILEGES;
SQL
