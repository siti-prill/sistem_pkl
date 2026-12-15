#!/bin/bash

# ===== Warna =====
R='\033[1;31m'; G='\033[1;32m'; Y='\033[1;33m'
B='\033[1;34m'; C='\033[1;36m'; W='\033[0m'

# ===== Konfigurasi brand =====
BRAND="TUNNELX"
TAGLINE="Localhost to Internet Toolkit"
VERSION="1.1"
PIDS=()
XAMPP_STARTED=0
XAMPP_APACHE_STARTED=0
PMA_PORT=8080

# ===== Bersihkan proses saat keluar =====
cleanup() {
  if [ ${#PIDS[@]} -gt 0 ] || [ "$XAMPP_STARTED" -eq 1 ] || [ "$XAMPP_APACHE_STARTED" -eq 1 ]; then
    echo -e "\n${Y}[!] Menghentikan semua proses...${W}"
    for pid in "${PIDS[@]}"; do
      pkill -P "$pid" 2>/dev/null
      kill "$pid" 2>/dev/null
    done
    [ "$XAMPP_STARTED" -eq 1 ] && sudo /opt/lampp/lampp stopmysql > /dev/null 2>&1
    [ "$XAMPP_APACHE_STARTED" -eq 1 ] && sudo /opt/lampp/lampp stopapache > /dev/null 2>&1
  fi
}
trap cleanup EXIT
trap 'exit 0' INT TERM

# ===== Tampilan =====
line() { echo -e "${B}-------------------------------------${W}"; }

banner() {
  clear
  echo -e "${B}"
  cat << "EOF"
 _____  _   _  _   _  _   _  _____  _     __  __
|_   _|| | | || \ | || \ | || ____|| |    \ \/ /
  | |  | | | ||  \| ||  \| ||  _|  | |     \  /
  | |  | |_| || |\  || |\  || |___ | |___  /  \
  |_|   \___/ |_| \_||_| \_||_____||_____|/_/\_\
EOF
  echo -e "${C}  ${TAGLINE}${W}"
  echo -e "${C}  Version: ${VERSION}${W}"
  echo
}

# ===== Deteksi sistem =====
# hasil: termux | arch | debian | xampp | unknown
detect_os() {
  if [ -n "$TERMUX_VERSION" ] || [ -d /data/data/com.termux ]; then
    echo "termux"; return
  fi
  if [ -f /etc/os-release ]; then
    . /etc/os-release
    case "$ID $ID_LIKE" in
      *arch*)            echo "arch"; return ;;
      *debian*|*ubuntu*) echo "debian"; return ;;
    esac
  fi
  echo "unknown"
}

# ===== Cek kebutuhan =====
check_requirements() {
  # Kalau php belum ada di PATH tapi XAMPP terpasang, pakai PHP bawaan XAMPP
  if ! command -v php > /dev/null 2>&1 && [ -x /opt/lampp/bin/php ]; then
    export PATH="/opt/lampp/bin:$PATH"
  fi

  local missing=0
  for cmd in "$@"; do
    if ! command -v "$cmd" > /dev/null 2>&1; then
      printf " - %-22s" "$cmd"
      echo -e "[ ${R}TIDAK ADA${W} ]"
      missing=1
    fi
  done
  if [ "$missing" -eq 1 ]; then
    echo
    echo -e "${R}[!] Install dulu yang belum ada.${W}"
    echo -e "    Termux : ${C}pkg install nodejs php${W}"
    echo -e "    Arch   : ${C}sudo pacman -S nodejs npm php${W}"
    echo -e "    Debian : ${C}sudo apt install nodejs npm php-cli${W}"
    exit 1
  fi
}

# ===== Jalankan proses di background + cek statusnya =====
# pemakaian: step "Label" "perintah"
step() {
  printf " - %-22s" "$1"
  eval "$2" > /dev/null 2>&1 &
  local pid=$!
  PIDS+=("$pid")
  sleep 5
  if kill -0 "$pid" 2>/dev/null; then
    echo -e "[ ${G}OK${W} ]"
  else
    echo -e "[ ${R}GAGAL${W} ]"
    exit 1
  fi
}

# ===== MySQL / MariaDB / XAMPP =====
start_mysql() {
  local log="${TMPDIR:-/tmp}/tunnelx_mysql.log"
  local ping_cmd="mysqladmin"

  printf " - %-22s" "Menjalankan MySQL"

  # Kalau sudah jalan, lewati
  if pgrep -f "mysqld|mariadbd" > /dev/null 2>&1; then
    echo -e "[ ${Y}SUDAH JALAN${W} ]"
    return
  fi

  if [ "$OS" = "termux" ]; then
    local safe_cmd="mariadbd-safe"
    command -v mariadbd-safe > /dev/null 2>&1 || safe_cmd="mysqld_safe"
    $safe_cmd > "$log" 2>&1 &
    PIDS+=("$!")
  elif [ -x /opt/lampp/lampp ] && ! systemctl list-unit-files 2>/dev/null | grep -q '^mariadb'; then
    sudo /opt/lampp/lampp startmysql > "$log" 2>&1
    ping_cmd="/opt/lampp/bin/mysqladmin"
    XAMPP_STARTED=1
  elif command -v systemctl > /dev/null 2>&1; then
    sudo systemctl start mariadb > "$log" 2>&1 \
      || sudo systemctl start mysql >> "$log" 2>&1
  else
    sudo service mariadb start > "$log" 2>&1 \
      || sudo service mysql start >> "$log" 2>&1
  fi

  # Tunggu sampai siap, maksimal 30 detik
  for i in $(seq 1 30); do
    if $ping_cmd ping --silent > /dev/null 2>&1; then
      echo -e "[ ${G}OK${W} ]"
      return
    fi
    sleep 1
  done

  echo -e "[ ${R}GAGAL${W} ]"
  echo -e "${Y}Log error:${W}"
  tail -n 10 "$log"
  exit 1
}

# ===== phpMyAdmin =====
# cari folder phpMyAdmin, kosong kalau belum ada
find_pma_dir() {
  local d
  for d in /usr/share/webapps/phpMyAdmin /usr/share/phpmyadmin "${PREFIX:-/nonexistent}/share/phpmyadmin"; do
    [ -f "$d/index.php" ] && { echo "$d"; return; }
  done
}

install_pma() {
  echo -e "${Y}[*] Memasang phpMyAdmin untuk: ${OS}${W}"
  case "$OS" in
    termux)
      pkg install -y phpmyadmin
      ;;
    arch)
      sudo pacman -S --needed --noconfirm phpmyadmin
      # aktifkan ekstensi PHP yang dibutuhkan
      for ext in mysqli iconv; do
        sudo sed -i "s/^;extension=$ext/extension=$ext/" /etc/php/php.ini
      done
      ;;
    debian)
      echo -e "${Y}    Saat ditanya web server pilih none/kosongkan, dbconfig pilih No.${W}"
      sudo apt update && sudo apt install -y phpmyadmin
      ;;
    *)
      echo -e "${R}[!] Sistem tidak dikenali, pasang phpMyAdmin secara manual.${W}"
      return 1
      ;;
  esac
}

start_phpmyadmin() {
  # XAMPP: phpMyAdmin sudah bawaan, jalan lewat Apache
  if [ -x /opt/lampp/lampp ] && [ -d /opt/lampp/phpmyadmin ] && [ "$OS" != "termux" ] \
     && ! systemctl list-unit-files 2>/dev/null | grep -q '^mariadb'; then
    printf " - %-22s" "Menjalankan phpMyAdmin"
    if pgrep -f "/opt/lampp/bin/httpd" > /dev/null 2>&1; then
      echo -e "[ ${Y}SUDAH JALAN${W} ]"
    else
      sudo /opt/lampp/lampp startapache > /dev/null 2>&1
      XAMPP_APACHE_STARTED=1
      echo -e "[ ${G}OK${W} ]"
    fi
    echo -e "   ${C}http://localhost/phpmyadmin${W}"
    return
  fi

  local dir
  dir=$(find_pma_dir)

  if [ -z "$dir" ]; then
    printf " - %-22s" "phpMyAdmin"
    echo -e "[ ${R}BELUM ADA${W} ]"
    read -p "$(echo -e "${Y}[*] Install sekarang? (y/n): ${W}")" ins
    if [ "$ins" = "y" ] || [ "$ins" = "Y" ]; then
      install_pma || return
      dir=$(find_pma_dir)
      if [ -z "$dir" ]; then
        echo -e "${R}[!] Install selesai tapi folder phpMyAdmin tidak ditemukan.${W}"
        return
      fi
    else
      return
    fi
  fi

  # hindari bentrok dengan port project
  [ "$PMA_PORT" = "$PORT" ] && PMA_PORT=8081

  printf " - %-22s" "Menjalankan phpMyAdmin"
  php -S "localhost:$PMA_PORT" -t "$dir" > /dev/null 2>&1 &
  local pid=$!
  PIDS+=("$pid")
  sleep 2
  if kill -0 "$pid" 2>/dev/null; then
    echo -e "[ ${G}OK${W} ]"
    echo -e "   ${C}http://localhost:${PMA_PORT}${W}"
  else
    echo -e "[ ${R}GAGAL${W} ]"
    echo -e "   ${Y}Cek ekstensi PHP mysqli/mbstring, atau port ${PMA_PORT} sudah dipakai.${W}"
  fi
}

# ===== Tunnel =====
start_tunnel() {
  local args=(--port "$PORT")
  [ -n "$SUBDOMAIN" ] && args+=(--subdomain "$SUBDOMAIN")

  # Perbaikan Termux: localtunnel menolak platform "android"
  local shim="${TMPDIR:-/tmp}/tunnelx_platform.js"
  echo "Object.defineProperty(process, 'platform', { value: 'linux' });" > "$shim"

  echo
  echo -e "${G}[+]${W} Localtunnel"
  line
  echo -e " - Subdomain : ${Y}${SUBDOMAIN:-acak}${W}"
  echo -e " - Port      : ${Y}$PORT${W}"
  echo -e " - Status    : ${Y}menghubungkan...${W}"

  NODE_OPTIONS="--require $shim" NPM_CONFIG_UPDATE_NOTIFIER=false \
  npx --yes localtunnel "${args[@]}" 2>&1 | while read -r out; do
    case "$out" in
      *"your url is"*)
        url="${out#*: }"
        echo
        echo -e "${G}[ OK ]${W} Tunnel aktif"
        line
        echo -e " - URL  : ${C}${url}${W}"
        echo -e " - Pass : ${Y}IP publik kamu${W} (cek di loca.lt/mytunnelpassword)"
        if [ -n "$SUBDOMAIN" ] && [[ "$url" != *"//$SUBDOMAIN."* ]]; then
          echo -e " ${Y}[!] Subdomain '$SUBDOMAIN' sedang dipakai, kamu dapat link acak.${W}"
        fi
        echo
        echo -e "${Y}NOTE:${W} phpMyAdmin hanya bisa dibuka lokal, tidak ikut di-tunnel."
        echo -e "${Y}NOTE:${W} Tekan CTRL+C untuk menghentikan server."
        ;;
      *"npm notice"*)
        ;;
      *)
        echo -e "${Y}$out${W}"
        ;;
    esac
  done
}

# ===== Input =====
OS=$(detect_os)
banner

echo -e "${G}[+]${W} Pengaturan ${C}(sistem: ${OS})${W}"
line
read -p "$(echo -e "${Y}[*] Subdomain (kosong = acak): ${W}")" SUBDOMAIN
read -p "$(echo -e "${Y}[*] Port (default 8000): ${W}")" PORT
PORT=${PORT:-8000}
echo

echo -e "${G}[+]${W} Tipe project"
line
echo -e "${G}[01]${W} Laravel"
echo -e "${G}[02]${W} Node.js (npm start)"
echo -e "${G}[03]${W} PHP / HTML biasa"
echo -e "${G}[04]${W} Tunnel saja (project sudah jalan)"
echo -e "${G}[05]${W} Exit"
echo
read -p "$(echo -e "${Y}[*] Choose an option: ${W}")" pilihan
echo

if [ "$pilihan" = "5" ] || [ "$pilihan" = "05" ]; then
  echo -e "${C}Sampai jumpa!${W}"
  exit 0
fi

read -p "$(echo -e "${Y}[*] Jalankan MySQL? (y/n): ${W}")" mysql
read -p "$(echo -e "${Y}[*] Jalankan phpMyAdmin? (y/n): ${W}")" pma
echo

# ===== Eksekusi =====
echo -e "${G}[+]${W} Memulai layanan"
line

case "$pilihan" in
  1|01) check_requirements php npx ;;
  2|02) check_requirements npm npx ;;
  3|03) check_requirements php npx ;;
  4|04) check_requirements npx ;;
  *)    echo -e "${R}[!] Pilihan salah${W}"; exit 1 ;;
esac

if [ "$mysql" = "y" ] || [ "$mysql" = "Y" ]; then
  start_mysql
fi

if [ "$pma" = "y" ] || [ "$pma" = "Y" ]; then
  # phpMyAdmin butuh php; pilihan Node.js belum mengecek php
  if command -v php > /dev/null 2>&1; then
    start_phpmyadmin
  else
    echo -e " - phpMyAdmin           [ ${R}php TIDAK ADA${W} ]"
  fi
fi

case "$pilihan" in
  1|01) step "Menjalankan Laravel" "php artisan serve --host=0.0.0.0 --port=$PORT" ;;
  2|02) step "Menjalankan Node.js" "PORT=$PORT npm start" ;;
  3|03) step "Menjalankan PHP Server" "php -S 0.0.0.0:$PORT" ;;
esac

start_tunnel
