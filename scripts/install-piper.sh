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
# Setelah selesai, cek dengan:
#   bash scripts/announce-queue.sh "Tes suara pengumuman antrean."
set -euo pipefail

PIPER_HOME="${PIPER_HOME:-$HOME/.local/share/piper-sim-klinik}"
PIPER_VERSION="${PIPER_VERSION:-2023.11.14-2}"
VOICE_BASE="https://huggingface.co/rhasspy/piper-voices/resolve/main/id/id_ID/news_tts/medium"
VOICE_NAME="id_ID-news_tts-medium"

say() { printf '%s\n' "$*"; }
fail() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }

# --- 1. Periksa prasyarat ---------------------------------------------------
command -v curl >/dev/null 2>&1 || fail "curl tidak ada. Pasang dulu: sudo apt install curl"
command -v tar  >/dev/null 2>&1 || fail "tar tidak ada. Pasang dulu: sudo apt install tar"

case "$(uname -m)" in
    x86_64|amd64)  ARCH="x86_64"  ;;
    aarch64|arm64) ARCH="aarch64" ;;
    armv7l)        ARCH="armv7l"  ;;
    *) fail "Arsitektur $(uname -m) belum didukung skrip ini." ;;
esac

say "Mesin suara akan dipasang di: $PIPER_HOME"
say "Arsitektur: $ARCH"
say ""

mkdir -p "$PIPER_HOME/voices" "$PIPER_HOME/piper"

# --- 2. Mesin Piper ---------------------------------------------------------
if [ -x "$PIPER_HOME/piper/piper" ]; then
    say "[1/3] Mesin Piper sudah ada, dilewati."
else
    say "[1/3] Mengunduh mesin Piper $PIPER_VERSION ($ARCH)..."

    URL="https://github.com/rhasspy/piper/releases/download/${PIPER_VERSION}/piper_linux_${ARCH}.tar.gz"
    TMP="$(mktemp -d)"

    if ! curl -fL --retry 3 --progress-bar "$URL" -o "$TMP/piper.tar.gz"; then
        rm -rf "$TMP"
        fail "Gagal mengunduh mesin Piper dari $URL"
    fi

    # Isi arsip adalah folder "piper/" berisi binary + library.
    tar -xzf "$TMP/piper.tar.gz" -C "$TMP"
    rm -rf "$PIPER_HOME/piper"
    mv "$TMP/piper" "$PIPER_HOME/piper"
    rm -rf "$TMP"

    chmod +x "$PIPER_HOME/piper/piper"
    say "      selesai."
fi

# --- 3. Suara Bahasa Indonesia ---------------------------------------------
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

# --- 4. Uji sintesis -------------------------------------------------------
say "[3/3] Menguji sintesis..."

OUT="$(mktemp /tmp/piper-test-XXXXXX.wav)"
TEST_TEXT="Uji pemasangan suara pengumuman antrean."

if printf '%s' "$TEST_TEXT" | LD_LIBRARY_PATH="$PIPER_HOME/piper" \
    "$PIPER_HOME/piper/piper" \
    --model "$PIPER_HOME/voices/${VOICE_NAME}.onnx" \
    --output_file "$OUT" >/dev/null 2>&1 && [ -s "$OUT" ]; then
    SIZE="$(wc -c < "$OUT")"
    rm -f "$OUT"
    say "      berhasil ($SIZE byte audio)."
else
    rm -f "$OUT"
    fail "Mesin terpasang tetapi sintesis gagal. Coba jalankan manual untuk melihat pesan galat."
fi

say ""
say "Selesai. Mesin suara siap dipakai."
say ""
say "Cek pemutaran ke speaker:"
say "  bash scripts/announce-queue.sh \"Tes suara pengumuman antrean.\""
say ""
say "Catatan: skrip ini hanya menyiapkan mesin suara."
say "Pemutaran ke speaker memakai PipeWire (pw-play). Kalau audio tidak"
say "berbunyi, pastikan sesi desktop aktif dan perintah ini berhasil:"
say "  wpctl status"
