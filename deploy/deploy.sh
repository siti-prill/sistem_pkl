#!/usr/bin/env bash
set -euo pipefail

# ===== Warna =====
R='\033[1;31m'; G='\033[1;32m'; Y='\033[1;33m'
B='\033[1;34m'; C='\033[1;36m'; W='\033[0m'

# ===== Konfigurasi =====
BRAND="SISTEM PKL"
TAGLINE="FTP Deploy Tool"
VERSION="1.0"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"

line() { echo -e "${B}-------------------------------------${W}"; }

banner() {
  clear
  echo -e "${B}"
  cat << "EOF"
 ____  _____ ____  _     _____   __
|  _ \| ____|  _ \| |   / _ \ \ / /
| | | |  _| | |_) | |  | | | \ V /
| |_| | |___|  __/| |__| |_| || |
|____/|_____|_|   |_____\___/ |_|

EOF
  echo -e "${C}  ${TAGLINE} - ${BRAND}${W}"
  echo -e "${C}  Version: ${VERSION}${W}"
  echo
}

pause_exit() {
  echo
  read -rp "Tekan Enter untuk keluar..." _
  exit "${1:-0}"
}

# ===== Cek lftp =====
check_lftp() {
  if ! command -v lftp >/dev/null 2>&1; then
    echo -e "${R}[!] lftp belum terpasang.${W}"
    echo -e "    Arch   : ${C}sudo pacman -S lftp${W}"
    echo -e "    Debian : ${C}sudo apt install lftp${W}"
    pause_exit 1
  fi
}

# ===== Input =====
ask_input() {
  local label="$1"
  local default="${2:-}"
  local var
  if [ -n "$default" ]; then
    read -rp "$(echo -e "${Y}${label}${W} ${C}[${default}]${W}: ")" var
    echo "${var:-$default}"
  else
    read -rp "$(echo -e "${Y}${label}${W}: ")" var
    echo "$var"
  fi
}

ask_password() {
  local label="$1"
  local var
  read -rsp "$(echo -e "${Y}${label}${W}: ")" var
  echo >&2
  echo "$var"
}

run_deploy() {
  banner
  line
  echo -e "${G}  Deploy ke Hosting (FTP)${W}"
  line
  echo

  check_lftp

  echo -e "${C}Masukkan data FTP hosting:${W}"
  echo
  FTP_HOST="$(ask_input "Domain/Host FTP" "")"
  FTP_USER="$(ask_input "Username FTP" "")"
  FTP_PASS="$(ask_password "Password FTP")"

  echo
  echo -e "${C}Folder tujuan di hosting (Enter untuk default):${W}"
  FTP_APP_DIR="$(ask_input "Folder app Laravel" "/laravel-app")"
  FTP_PUBLIC_DIR="$(ask_input "Folder public_html" "/public_html")"

  echo
  line
  echo -e "  Host    : ${C}${FTP_HOST}${W}"
  echo -e "  User    : ${C}${FTP_USER}${W}"
  echo -e "  App     : ${C}${FTP_APP_DIR}${W}"
  echo -e "  Public  : ${C}${FTP_PUBLIC_DIR}${W}"
  echo -e "  Sumber  : ${C}${PROJECT_DIR}${W}"
  line
  echo

  if [ -z "$FTP_HOST" ] || [ -z "$FTP_USER" ] || [ -z "$FTP_PASS" ]; then
    echo -e "${R}[!] Host, username, dan password wajib diisi.${W}"
    pause_exit 1
  fi

  read -rp "$(echo -e "${Y}Lanjut deploy? (y/n)${W}: ")" confirm
  if [[ ! "$confirm" =~ ^[Yy]$ ]]; then
    echo -e "${Y}[!] Dibatalkan.${W}"
    pause_exit 0
  fi

  echo
  echo -e "${B}[*] Menghubungkan ke FTP...${W}"

  local tmp_log
  tmp_log="$(mktemp /tmp/deploy_pkl_XXXXXX.log)"
  trap 'rm -f "$tmp_log"' RETURN

  # Jalankan lftp
  if lftp -u "$FTP_USER","$FTP_PASS" "$FTP_HOST" <<EOF >"$tmp_log" 2>&1
set ftp:ssl-allow no
set cmd:fail-exit yes
set net:max-retries 2
set net:timeout 20

mirror -R --only-newer --parallel=2 \
  --exclude-glob .git*/ \
  --exclude-glob .github/ \
  --exclude-glob node_modules/ \
  --exclude-glob vendor/ \
  --exclude-glob storage/ \
  --exclude-glob public/ \
  --exclude-glob .env \
  --exclude-glob .deploy.env \
  --exclude-glob .deploy.env.example \
  --exclude-glob deploy.sh \
  --exclude-glob deploy/ \
  --exclude-glob sistem_pkl.zip \
  "$PROJECT_DIR/" "$FTP_APP_DIR/"

mirror -R --only-newer --parallel=2 \
  --exclude-glob .git* \
  --exclude-glob storage \
  --exclude-glob index.php \
  --exclude-glob hot \
  "$PROJECT_DIR/public/" "$FTP_PUBLIC_DIR/"

bye
EOF
  then
    echo -e "${G}[OK] Upload kode Laravel selesai.${W}"
    echo -e "${G}[OK] Upload folder public selesai.${W}"
    echo
    line
    echo -e "${G}  DEPLOY BERHASIL${W}"
    line
    echo
    echo -e "${C}Catatan:${W}"
    echo -e " - .env, storage, vendor, public/index.php tidak diupload."
    echo -e " - Jika ada perubahan migration/composer, jalankan di server."
  else
    echo -e "${R}[GAGAL] Deploy gagal.${W}"
    echo
    echo -e "${Y}Detail error (akhir log):${W}"
    tail -n 20 "$tmp_log" || true
    pause_exit 1
  fi

  echo
  read -rp "Tekan Enter untuk keluar..." _
}

run_deploy
