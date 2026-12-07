#!/usr/bin/env bash
# Pasang mesin suara pengumuman antrean SIM-Klinik.
#
#   bash scripts/install-piper.sh
#
# Yang dipasang ke ~/.local/share/piper-sim-klinik:
#   piper/   mesin sintesis Piper (binary + seluruh library-nya)
#   voices/  suara Bahasa Indonesia (id_ID-news_tts-medium)
#
# Ukuran unduhan sekitar 85 MB, terpakai sekitar 112 MB.
#
# Tidak perlu sudo. Tidak mengubah paket sistem.
#
# Didukung:
#   Linux   x86_64 / aarch64 / armv7l
#   macOS   Intel (x64) / Apple Silicon (arm64)
#   Windows x86_64 — lewat Git Bash (bawaan Git for Windows) atau WSL
#
# Setelah selesai, cek dengan:
#   bash scripts/announce-queue.sh --check
#   bash scripts/announce-queue.sh "Tes suara pengumuman antrean."
set -euo pipefail

PIPER_HOME="${PIPER_HOME:-$HOME/.local/share/piper-sim-klinik}"
PIPER_VERSION="${PIPER_VERSION:-2023.11.14-2}"
VOICE_BASE="https://huggingface.co/rhasspy/piper-voices/resolve/main/id/id_ID/news_tts/medium"
VOICE_NAME="id_ID-news_tts-medium"

say() { printf '%s\n' "$*"; }
fail() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }

# --- 1. Kenali sistem ------------------------------------------------------
UNAME_S="$(uname -s 2>/dev/null || echo unknown)"
UNAME_M="$(uname -m 2>/dev/null || echo unknown)"

case "$UNAME_S" in
    Linux)   OS="linux"   ;;
    Darwin)  OS="macos"   ;;
    MINGW*|MSYS*|CYGWIN*) OS="windows" ;;
    *) fail "Sistem $UNAME_S belum didukung skrip ini." ;;
esac

case "$UNAME_M" in
    x86_64|amd64)          ARCH="x86_64"  ;;
    aarch64|arm64)         ARCH="aarch64" ;;
    armv7l)                ARCH="armv7l"  ;;
    *) fail "Arsitektur $UNAME_M belum didukung skrip ini." ;;
esac

# Nama arsip rilis Piper berbeda per sistem.
case "$OS" in
    linux)
        [ "$ARCH" = "x86_64" ] || [ "$ARCH" = "aarch64" ] || [ "$ARCH" = "armv7l" ] \
            || fail "Arsitektur $ARCH belum tersedia untuk Linux."
        ASSET="piper_linux_${ARCH}.tar.gz"
        BIN_NAME="piper"
        ;;
    macos)
        case "$ARCH" in
            x86_64)  ASSET="piper_macos_x64.tar.gz"    ;;
            aarch64) ASSET="piper_macos_aarch64.tar.gz" ;;
            *) fail "Arsitektur $ARCH belum tersedia untuk macOS." ;;
        esac
        BIN_NAME="piper"
        ;;
    windows)
        [ "$ARCH" = "x86_64" ] || fail "Windows hanya tersedia untuk x86_64."
        ASSET="piper_windows_amd64.zip"
        BIN_NAME="piper.exe"
        ;;
esac

# --- 2. Periksa prasyarat --------------------------------------------------
command -v curl >/dev/null 2>&1 || fail "curl tidak ada. Pasang curl dulu."
command -v tar  >/dev/null 2>&1 || fail "tar tidak ada. Pasang tar dulu."

if [ "$OS" = "windows" ]; then
    command -v unzip >/dev/null 2>&1 \
        || fail "unzip tidak ada. Jalankan lewat Git Bash, atau pasang unzip dulu."
fi

say "Mesin suara akan dipasang di: $PIPER_HOME"
say "Sistem     : $OS ($ARCH)"
say "Arsip      : $ASSET"
say ""

mkdir -p "$PIPER_HOME/voices" "$PIPER_HOME/piper"

# --- 3. Mesin Piper --------------------------------------------------------
if [ -x "$PIPER_HOME/piper/$BIN_NAME" ]; then
    say "[1/3] Mesin Piper sudah ada, dilewati."
else
    say "[1/3] Mengunduh mesin Piper $PIPER_VERSION ($OS $ARCH)..."

    URL="https://github.com/rhasspy/piper/releases/download/${PIPER_VERSION}/${ASSET}"
    TMP="$(mktemp -d)"

    if ! curl -fL --retry 3 --progress-bar "$URL" -o "$TMP/$ASSET"; then
        rm -rf "$TMP"
        fail "Gagal mengunduh mesin Piper dari $URL"
    fi

    # Isi arsip adalah folder "piper/" berisi binary + library.
    case "$OS" in
        windows) unzip -q "$TMP/$ASSET" -d "$TMP" ;;
        *)       tar -xzf "$TMP/$ASSET" -C "$TMP" ;;
    esac

    rm -rf "$PIPER_HOME/piper"
    mv "$TMP/piper" "$PIPER_HOME/piper"
    rm -rf "$TMP"

    chmod +x "$PIPER_HOME/piper/$BIN_NAME" 2>/dev/null || true

    # macOS menandai binary hasil unduhan sebagai karantina dan menolak
    # menjalankannya. Tanda itu dilepas untuk folder ini saja.
    if [ "$OS" = "macos" ] && command -v xattr >/dev/null 2>&1; then
        xattr -dr com.apple.quarantine "$PIPER_HOME/piper" 2>/dev/null || true
    fi

    say "      selesai."
fi

# --- 4. Suara Bahasa Indonesia ---------------------------------------------
if [ -f "$PIPER_HOME/voices/${VOICE_NAME}.onnx" ]; then
    say "[2/3] Suara Bahasa Indonesia sudah ada, dilewati."
else
    say "[2/3] Mengunduh suara Bahasa Indonesia (~60 MB)..."

    if ! curl -fL --retry 3 --progress-bar \
        "$VOICE_BASE/${VOICE_NAME}.onnx" \
        -o "$PIPER_HOME/voices/${VOICE_NAME}.onnx"; then
        fail "Gagal mengunduh model suara."
    fi

    if ! curl -fL --retry 3 --progress-bar \
        "$VOICE_BASE/${VOICE_NAME}.onnx.json" \
        -o "$PIPER_HOME/voices/${VOICE_NAME}.onnx.json"; then
        fail "Gagal mengunduh konfigurasi suara."
    fi

    say "      selesai."
fi

# --- 5. Uji sintesis -------------------------------------------------------
say "[3/3] Menguji sintesis..."

OUT="$(mktemp "${TMPDIR:-/tmp}/piper-test-XXXXXX.wav")"
TEST_TEXT="Uji pemasangan suara pengumuman antrean."

LIB_VAR="LD_LIBRARY_PATH"
[ "$OS" = "macos" ] && LIB_VAR="DYLD_LIBRARY_PATH"

if printf '%s' "$TEST_TEXT" | env "$LIB_VAR=$PIPER_HOME/piper" \
    "$PIPER_HOME/piper/$BIN_NAME" \
    --model "$PIPER_HOME/voices/${VOICE_NAME}.onnx" \
    --output_file "$OUT" >/dev/null 2>&1 && [ -s "$OUT" ]; then

    SIZE="$(wc -c < "$OUT" | tr -d ' ')"

    # Putar sekali supaya pemasangan langsung terbukti terdengar.
    PLAYER=""
    for c in pw-play paplay aplay afplay powershell.exe powershell pwsh.exe pwsh; do
        command -v "$c" >/dev/null 2>&1 && { PLAYER="$c"; break; }
    done

    if [ -n "$PLAYER" ]; then
        case "$PLAYER" in
            aplay) aplay -q "$OUT" >/dev/null 2>&1 || true ;;
            powershell*|pwsh*)
                WINOUT="$OUT"
                command -v cygpath >/dev/null 2>&1 && WINOUT="$(cygpath -w "$OUT")"
                "$PLAYER" -NoProfile -Command \
                    "(New-Object Media.SoundPlayer '${WINOUT//\'/\'\'}').PlaySync()" \
                    >/dev/null 2>&1 || true
                ;;
            *)     "$PLAYER" "$OUT" >/dev/null 2>&1 || true ;;
        esac
        say "      berhasil ($SIZE byte audio), diputar lewat $PLAYER."
    else
        say "      berhasil ($SIZE byte audio)."
        say "      Tidak ada pemutar audio terdeteksi; suara belum diuji."
    fi

    rm -f "$OUT"
else
    rm -f "$OUT"
    fail "Mesin terpasang tetapi sintesis gagal. Jalankan manual untuk melihat pesan galat:
  $LIB_VAR=$PIPER_HOME/piper $PIPER_HOME/piper/$BIN_NAME --model $PIPER_HOME/voices/${VOICE_NAME}.onnx --output_file /tmp/uji.wav"
fi

say ""
say "Selesai. Mesin suara siap dipakai."
say ""
say "Cek dari aplikasi:"
say "  bash scripts/announce-queue.sh --check"
say "  bash scripts/announce-queue.sh \"Tes suara pengumuman antrean.\""
say ""
case "$OS" in
    linux)
        say "Pemutaran memakai PipeWire (pw-play) atau ALSA (aplay)."
        say "Kalau audio tidak berbunyi, pastikan sesi desktop aktif:"
        say "  wpctl status"
        ;;
    macos)
        say "Pemutaran memakai afplay (bawaan macOS)."
        say "Untuk mengarahkan suara ke TV, pilih perangkat keluaran di"
        say "System Settings > Sound, atau klik ikon suara di menu bar."
        ;;
    windows)
        say "Pemutaran memakai pemutar yang tersedia di Git Bash."
        say "Untuk mengarahkan suara ke TV, pilih perangkat di"
        say "Settings > System > Sound > Output."
        ;;
esac
