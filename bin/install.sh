#!/usr/bin/env bash
#
# Pulsar installer – sets up a new site in the release layout (docs/deployment.md) with one command:
#
#   bash <(curl -fsSL https://github.com/ESNcz/pulsar/releases/latest/download/install.sh)
#
# Options (all optional; anything not given is asked):
#   --dir=PATH            site folder to create (default: ./pulsar)
#   --version=vX.Y.Z      release to install (default: the latest)
#   --php=PATH            PHP 8.5 CLI binary (default: php8.5, php85 or php, whichever is 8.5+)
#   --public-html=PATH    document root to point at the site (moved aside, replaced by a symlink)
#   --cron=yes|no         add the scheduler to this user's crontab
#   --url=https://…       site address for the final link (default: guessed from the document root, else asked)
#   --cli-setup           answer the setup questions in the terminal instead of finishing in the browser
#
# The script prepares everything; the setup (database, organisation, admin account) is finished in the browser at
# the link it prints at the end.
#
# Run it as the user PHP runs the site as. Run as root, it hands the files and the cron entry to the owner of the
# folder the site is created in. Needs: bash, curl, PHP 8.5 CLI with the extensions listed below.
set -euo pipefail

REPOSITORY="${PULSAR_REPOSITORY:-ESNcz/pulsar}"
API_URL="${PULSAR_UPDATE_API_URL:-https://api.github.com}"
REQUIRED_EXTENSIONS=(ctype curl dom fileinfo filter gd hash intl mbstring openssl pdo session tokenizer xml zip zlib)

DIR="pulsar"
VERSION="latest"
PHP=""
DOCROOT=""
DOCROOT_GIVEN=0
CRON=""
SITE_URL=""
CLI_SETUP=0

for argument in "$@"; do
  case "$argument" in
    --dir=*) DIR="${argument#*=}" ;;
    --version=*) VERSION="${argument#*=}" ;;
    --php=*) PHP="${argument#*=}" ;;
    --public-html=*) DOCROOT="${argument#*=}"; DOCROOT_GIVEN=1 ;;
    --cron=*) CRON="${argument#*=}" ;;
    --url=*) SITE_URL="${argument#*=}" ;;
    --cli-setup) CLI_SETUP=1 ;;
    -h|--help) sed -n '2,22p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *) echo "Unknown option: $argument (see --help)" >&2; exit 2 ;;
  esac
done

step() { printf '\n\033[1m▶ %s\033[0m\n' "$1"; }
fail() { printf '\033[31m✖ %s\033[0m\n' "$1" >&2; exit 1; }
has_tty() { [ -r /dev/tty ] && [ -w /dev/tty ] && { : </dev/tty; } 2>/dev/null; }

# ask "Question" "default" → $REPLY (the default when there is no terminal)
ask() {
  REPLY="$2"
  if has_tty; then
    read -r -p "$1" REPLY </dev/tty || true
    REPLY="${REPLY:-$2}"
  fi
}

# ---------------------------------------------------------------------------------------------------------------------
step "Checking PHP"

if [ -z "$PHP" ]; then
  for candidate in php8.5 php85 php; do
    if command -v "$candidate" >/dev/null 2>&1 \
      && "$candidate" -r 'exit(PHP_VERSION_ID >= 80500 ? 0 : 1);' 2>/dev/null; then
      PHP="$(command -v "$candidate")"
      break
    fi
  done
fi

[ -n "$PHP" ] || fail "PHP 8.5 CLI not found (tried php8.5, php85, php). Pass it with --php=/path/to/php8.5"
"$PHP" -r 'exit(PHP_VERSION_ID >= 80500 ? 0 : 1);' || fail "$PHP is not PHP 8.5 or newer."
command -v curl >/dev/null 2>&1 || fail "curl is missing."

missing="$("$PHP" -r '
  $missing = array_filter(array_slice($argv, 1), fn ($extension) => ! extension_loaded($extension));
  if (! extension_loaded("pdo_mysql") && ! extension_loaded("pdo_pgsql")) { $missing[] = "pdo_mysql or pdo_pgsql"; }
  echo implode(", ", $missing);
' "${REQUIRED_EXTENSIONS[@]}")"
[ -z "$missing" ] || fail "PHP extensions missing in $PHP: $missing"
echo "$PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

# ---------------------------------------------------------------------------------------------------------------------
step "Finding the release"

if [ "$VERSION" = "latest" ]; then
  release_url="$API_URL/repos/$REPOSITORY/releases/latest"
else
  release_url="$API_URL/repos/$REPOSITORY/releases/tags/v${VERSION#v}"
fi

release_json="$(curl -fsSL -H 'Accept: application/json' -A 'Pulsar-Installer' "$release_url")" \
  || fail "Release  not found in  (or GitHub not reachable): "

read -r TAG PACKAGE_URL CHECKSUM_URL < <(printf '%s' "$release_json" | "$PHP" -r '
  $release = json_decode(stream_get_contents(STDIN), true) ?: [];
  $tag = $release["tag_name"] ?? "";
  $assets = array_column($release["assets"] ?? [], "browser_download_url", "name");
  echo $tag ?: "-", " ", $assets["pulsar-$tag.zip"] ?? "-", " ", $assets["pulsar-$tag.zip.sha256"] ?? "-", PHP_EOL;
')

[[ "$TAG" =~ ^v([0-9]+\.[0-9]+\.[0-9]+)$ ]] || fail "Unexpected release tag \"$TAG\"."
NUMBER="${BASH_REMATCH[1]}"
[ "$PACKAGE_URL" != "-" ] && [ "$CHECKSUM_URL" != "-" ] || fail "Release $TAG has no release package yet."
echo "Pulsar $TAG"

# ---------------------------------------------------------------------------------------------------------------------
step "Preparing $DIR"

mkdir -p "$DIR" 2>/dev/null \
  || fail "Cannot create $DIR here: this folder is not writable for $(id -un) (hosting panels often lock the domain folder). Run the installer as root – it gives the files to the site's user."
SITE="$(cd "$DIR" && pwd -P)"

# Who the site's files belong to: the current user, or – when run as root – the owner of the parent folder
# (e.g. /home/test/web/example.org belongs to "test", the user PHP runs the site as).
OWNER=""
if [ "$(id -u)" = 0 ]; then
  OWNER="$(stat -c %U "$(dirname "$SITE")" 2>/dev/null || stat -f %Su "$(dirname "$SITE")")"

  if [ "$OWNER" = root ]; then
    echo "Running as root, and $(dirname "$SITE") belongs to root: the site's files will belong to root."
    echo "PHP usually runs the site as another user and then cannot write them – better run this as that user."
    ask "Continue as root anyway? [y/N] " "n"
    case "$REPLY" in y|Y|yes) OWNER="" ;; *) rmdir "$SITE" 2>/dev/null || true; exit 1 ;; esac
  else
    echo "Running as root: the files and the cron entry will belong to \"$OWNER\" (owner of $(dirname "$SITE"))."
    ask "Continue? [Y/n] " "y"
    case "$REPLY" in y|Y|yes) ;; *) rmdir "$SITE" 2>/dev/null || true; exit 1 ;; esac
  fi
fi
[ ! -e "$SITE/current" ] && [ ! -e "$SITE/releases" ] \
  || fail "$SITE already contains a Pulsar site. Update it in Settings → Updates or with: php current/artisan pulsar:update"

RELEASE="$SITE/releases/$NUMBER"
TEMP="$SITE/.install"
mkdir -p "$TEMP"
trap 'rm -rf "$TEMP"' EXIT

step "Downloading and verifying $TAG"
curl -fSL --progress-bar -A 'Pulsar-Installer' -o "$TEMP/pulsar-$TAG.zip" "$PACKAGE_URL"
expected="$(curl -fsSL -A 'Pulsar-Installer' "$CHECKSUM_URL" | awk '{print $1}')"
actual="$("$PHP" -r 'echo hash_file("sha256", $argv[1]);' "$TEMP/pulsar-$TAG.zip")"
[ -n "$expected" ] && [ "$expected" = "$actual" ] || fail "Checksum mismatch – the download is damaged or not the published package."
echo "SHA-256 verified: $actual"

step "Unpacking into $RELEASE"
mkdir -p "$SITE/releases"
"$PHP" -r '
  $zip = new ZipArchive;
  if ($zip->open($argv[1]) !== true || ! $zip->extractTo($argv[2])) { fwrite(STDERR, "Cannot unpack\n"); exit(1); }
' "$TEMP/pulsar-$TAG.zip" "$RELEASE"
[ "$(cat "$RELEASE/version.txt" 2>/dev/null)" = "$NUMBER" ] || fail "The package does not contain Pulsar $NUMBER."
ln -s "releases/$NUMBER" "$SITE/current"

# Creates site/shared (storage) – Pulsar does that on its first start in the release layout.
"$PHP" "$SITE/current/artisan" --version >/dev/null

# ---------------------------------------------------------------------------------------------------------------------
step "Document root"

if [ "$DOCROOT_GIVEN" = 0 ]; then
  ask "Web document root to point at Pulsar (e.g. /home/user/web/example.org/public_html), empty to skip: " ""
  DOCROOT="$REPLY"
fi

if [ -n "$DOCROOT" ] && [ ! -w "$(dirname "${DOCROOT%/}")" ]; then
  echo "Cannot replace $DOCROOT: its folder is not writable for $(id -un). Skipped – as root, run:"
  echo "    mv $DOCROOT $DOCROOT.old-\$(date +%Y%m%d%H%M%S) && ln -s $SITE/current/public $DOCROOT && chown -h $(id -un): $DOCROOT"
  DOCROOT=""
fi

if [ -n "$DOCROOT" ]; then
  DOCROOT="${DOCROOT%/}"
  # Relative paths (./public_html) are taken from the current folder.
  mkdir -p "$(dirname "$DOCROOT")"
  DOCROOT="$(cd "$(dirname "$DOCROOT")" && pwd -P)/$(basename "$DOCROOT")"

  if [ -L "$DOCROOT" ]; then
    rm "$DOCROOT"
  elif [ -e "$DOCROOT" ]; then
    backup="$DOCROOT.old-$(date +%Y%m%d%H%M%S)"
    mv "$DOCROOT" "$backup"
    echo "Moved the old $DOCROOT to $backup"
  fi

  mkdir -p "$(dirname "$DOCROOT")"
  ln -s "$SITE/current/public" "$DOCROOT"
  [ -z "$OWNER" ] || chown -h "$OWNER": "$DOCROOT"
  echo "$DOCROOT → $SITE/current/public"
else
  echo "Skipped. Point the document root at $SITE/current/public (or: ln -s $SITE/current/public <public_html>)."
fi

# Run as root: everything created above belongs to the site's user, so PHP can write .env and storage.
if [ -n "$OWNER" ]; then
  chown -R "$OWNER": "$SITE"
  echo
  echo "Files in $SITE now belong to $OWNER."
fi

# ---------------------------------------------------------------------------------------------------------------------
step "Scheduler (daily update check, approved updates)"

CRON_LINE="* * * * * $PHP $SITE/current/artisan schedule:run >> /dev/null 2>&1"
echo "$CRON_LINE"

if [ -z "$CRON" ]; then
  ask "Add it to this user's crontab? [Y/n] " "y"
  CRON="$REPLY"
fi

case "$CRON" in
  y|Y|yes)
    command -v crontab >/dev/null 2>&1 || fail "crontab is not available – add the line in your hosting panel."
    crontab_user=()
    [ -z "$OWNER" ] || crontab_user=(-u "$OWNER")
    { crontab "${crontab_user[@]}" -l 2>/dev/null | grep -vF "$SITE/current/artisan schedule:run" || true; echo "$CRON_LINE"; } | crontab "${crontab_user[@]}" -
    echo "Added to the crontab of ${OWNER:-$(id -un)}. (If your hosting panel manages cron jobs, check the entry is listed there too.)"
    ;;
  *)
    echo "Not added – add the line above with crontab -e or in your hosting panel."
    ;;
esac

# ---------------------------------------------------------------------------------------------------------------------
step "Setup (database, organisation, admin account)"

if [ "$CLI_SETUP" = 1 ] && has_tty; then
  setup_ok=0
  "$PHP" "$SITE/current/artisan" pulsar:install </dev/tty >/dev/tty 2>&1 && setup_ok=1
  [ -z "$OWNER" ] || chown -R "$OWNER": "$SITE"

  if [ "$setup_ok" = 1 ]; then
    "$PHP" "$SITE/current/artisan" pulsar:health >/dev/null || fail "The health check failed – see $SITE/shared/storage/logs/laravel.log"
    APP_URL="$(grep -E '^APP_URL=' "$SITE/shared/.env" 2>/dev/null | cut -d= -f2- | tr -d "'\"")"
    printf '\n\033[32m✔ Pulsar %s is installed.\033[0m Sign in: %s/admin\n' "$NUMBER" "${APP_URL:-https://<site>}"
    exit 0
  fi
  echo "The terminal setup did not finish – finish it in the browser instead."
fi

# The site address: given, or guessed from the document root (…/example.org/public_html → https://example.org).
if [ -z "$SITE_URL" ] && [ -n "$DOCROOT" ]; then
  domain="$(basename "$(dirname "$DOCROOT")")"
  [[ "$domain" =~ ^[A-Za-z0-9]([A-Za-z0-9-]*[A-Za-z0-9])?(\.[A-Za-z0-9]([A-Za-z0-9-]*[A-Za-z0-9])?)+$ ]] && SITE_URL="https://$domain"
fi

if [ -z "$SITE_URL" ]; then
  ask "Site address (e.g. https://example.org), for the setup link: " ""
  SITE_URL="$REPLY"
fi

SITE_URL="${SITE_URL%/}"
[ -z "$SITE_URL" ] || [[ "$SITE_URL" == http://* || "$SITE_URL" == https://* ]] || SITE_URL="https://$SITE_URL"

printf '\n\033[32m✔ Pulsar %s is ready.\033[0m Finish the setup in your browser:\n\n    \033[1m%s/setup\033[0m\n\n' "$NUMBER" "${SITE_URL:-https://<your-site>}"
echo "Do it right away – until the setup is finished, anyone who opens that page can set up the site."
echo "The website must use PHP 8.5 as well (this used $PHP) – hosting panels set the PHP version per domain."
