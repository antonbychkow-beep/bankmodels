#!/usr/bin/env bash
# Prime Encounters: one-paste installer for a cPanel account (run it in cPanel > Terminal).
#
#   curl -fsSL https://raw.githubusercontent.com/antonbychkow-beep/bankmodels/main/scripts/cpanel-install.sh -o pe-install.sh
#   bash pe-install.sh primeencounters.com you@example.com
#
# What it does (it never deletes or overwrites anything):
#   1. checks that the web folder is empty and that WordPress is not installed yet, otherwise it stops
#   2. creates a database and a database user (cPanel "uapi")
#   3. downloads WordPress (English) and installs it with wp-cli
#   4. copies the theme from GitHub, activates it
#   5. adds one cron line that pulls theme updates from GitHub every 5 minutes
# The generated passwords are printed once at the end and saved to ~/.pe-install-secrets (readable only by you).
set -euo pipefail
trap 'echo "STOPPED: a command failed near line $LINENO of the installer. Send this screen to the developer." >&2' ERR

DOMAIN="${1:-}"; EMAIL="${2:-}"; SCHEME="${PE_SCHEME:-https}"; DOCROOT="${PE_DOCROOT:-$HOME/public_html}"
[ -n "$DOMAIN" ] && [ -n "$EMAIL" ] || { echo "Usage: bash pe-install.sh DOMAIN ADMIN_EMAIL   (example: bash pe-install.sh primeencounters.com me@mail.com)"; exit 1; }
REPO_URL="https://github.com/antonbychkow-beep/bankmodels.git"
REPO_DIR="$HOME/repositories/bankmodels"
THEME_SRC="wp-theme/prime-encounters"
THEME_DST="$DOCROOT/wp-content/themes/prime-encounters"
say() { printf '\n\033[1m== %s\033[0m\n' "$*"; }
die() { printf '\n\033[31mSTOPPED: %s\033[0m\n' "$*" >&2; exit 1; }

say "1/6 Checks"
command -v php >/dev/null || die "php is not available in this terminal"
php -r 'exit(version_compare(PHP_VERSION,"8.0.0")>=0?0:1);' || die "PHP 8.0 or newer is needed (now: $(php -r 'echo PHP_VERSION;')). Change it in cPanel > MultiPHP Manager."
command -v git >/dev/null || die "git is not available"
command -v uapi >/dev/null || die "cPanel command 'uapi' is not available in this terminal"
command -v curl >/dev/null || die "curl is not available"
[ -d "$DOCROOT" ] || die "Web folder $DOCROOT does not exist"
[ ! -e "$DOCROOT/wp-config.php" ] || die "WordPress is already installed in $DOCROOT (wp-config.php found). Nothing was changed."
OTHER="$(ls -A "$DOCROOT" | grep -v -x -E 'cgi-bin|\.well-known|\.htaccess|index\.html|index\.php|default\.html|favicon\.ico|\.ftpquota|error_log|php\.ini|\.user\.ini' || true)"
[ -z "$OTHER" ] || die "The web folder is not empty, so I did not touch it. Found: $(echo $OTHER | tr '\n' ' ')"
[ ! -e "$THEME_DST" ] || die "$THEME_DST already exists"
echo "OK: PHP $(php -r 'echo PHP_VERSION;'), empty web folder $DOCROOT"

say "2/6 wp-cli"
mkdir -p "$HOME/bin"
if [ ! -x "$HOME/bin/wp" ]; then
  curl -fsSL https://github.com/wp-cli/wp-cli/releases/download/v2.11.0/wp-cli-2.11.0.phar -o "$HOME/bin/wp"
  chmod +x "$HOME/bin/wp"
fi
WP="php $HOME/bin/wp --path=$DOCROOT"
php "$HOME/bin/wp" --info >/dev/null || die "wp-cli does not run"

say "3/6 Database"
rand() { local s; s="$(head -c 120 /dev/urandom | base64 | tr -dc 'A-Za-z0-9')"; printf '%s' "${s:0:$1}"; }
DB_NAME="${USER}_wp"; DB_USER="${USER}_wp"; DB_PASS="$(rand 24)"
[ "${#DB_PASS}" -ge 20 ] || die "Could not generate a password"
OUT="$(uapi Mysql create_database name="$DB_NAME" 2>&1 || true)"
case "$OUT" in *"status: 1"*) ;; *) echo "$OUT" | tail -n 8; die "Could not create database $DB_NAME (it may already exist). Nothing else was changed." ;; esac
OUT="$(uapi Mysql create_user name="$DB_USER" password="$DB_PASS" 2>&1 || true)"
case "$OUT" in *"status: 1"*) ;; *) echo "$OUT" | tail -n 8 | sed "s/$DB_PASS/***/g"; die "Could not create database user $DB_USER" ;; esac
OUT="$(uapi Mysql set_privileges_on_database user="$DB_USER" database="$DB_NAME" privileges=ALL%20PRIVILEGES 2>&1 || true)"
case "$OUT" in *"status: 1"*) ;; *) echo "$OUT" | tail -n 8; die "Could not give the user access to the database" ;; esac
echo "OK: database $DB_NAME"

say "4/6 WordPress"
ADMIN_USER="pe_$(rand 6)"; ADMIN_PASS="$(rand 20)"
$WP core download --locale=en_US
$WP config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" --dbhost=localhost --skip-check --extra-php <<'PHP'
define('DISALLOW_FILE_EDIT', true);
define('WP_POST_REVISIONS', 10);
PHP
$WP core install --url="$SCHEME://$DOMAIN" --title="Prime Encounters" --admin_user="$ADMIN_USER" --admin_password="$ADMIN_PASS" --admin_email="$EMAIL" --skip-email

say "5/6 Theme"
mkdir -p "$HOME/repositories"
if [ -d "$REPO_DIR/.git" ]; then git -C "$REPO_DIR" pull -q origin main; else git clone -q --depth 1 "$REPO_URL" "$REPO_DIR"; fi
mkdir -p "$THEME_DST"
cp -R "$REPO_DIR/$THEME_SRC/." "$THEME_DST/"
$WP theme activate prime-encounters
$WP rewrite flush --hard >/dev/null 2>&1 || true

say "6/6 Automatic theme updates (cron, every 5 minutes)"
CRON="*/5 * * * * cd $REPO_DIR && git pull -q origin main && cp -R $THEME_SRC/. $THEME_DST/ >/dev/null 2>&1 # prime-encounters"
( crontab -l 2>/dev/null | grep -v '# prime-encounters' || true; echo "$CRON" ) | crontab -
echo "OK: cron line added"

umask 077
cat > "$HOME/.pe-install-secrets" <<SECRETS
Site: $SCHEME://$DOMAIN/wp-admin/
Admin user: $ADMIN_USER
Admin password: $ADMIN_PASS
Database: $DB_NAME / $DB_USER / $DB_PASS
SECRETS

say "DONE"
cat "$HOME/.pe-install-secrets"
echo
echo "Save these in a password manager, then delete the file:  rm ~/.pe-install-secrets"
echo "Do NOT send the passwords in chat."
