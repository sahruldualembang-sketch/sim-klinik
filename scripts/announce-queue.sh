#!/usr/bin/env bash
# Putar pengumuman antrean lewat speaker perangkat ini.
#
#   announce-queue.sh "Nomor antrean A-001, silakan menuju Poli Umum."
#   announce-queue.sh --device      # cetak perangkat yang akan dipakai
#
# Dipanggil App\Services\AnnouncementService sebagai proses terpisah dari
# request HTTP, sehingga admin menekan tombol -> suara berbunyi saat itu juga.
#
# Suara keluar ke HDMI bila TV tersambung, kalau tidak ke speaker komputer.
# Perangkat bisa dipaksa lewat ANNOUNCE_SINK.
set -u
umask 077

PIPER_HOME="${PIPER_HOME:-$HOME/.local/share/piper-sim-klinik}"
MODEL="${ANNOUNCE_MODEL:-$PIPER_HOME/voices/id_ID-news_tts-medium.onnx}"
PIPER_BIN="${ANNOUNCE_PIPER:-$PIPER_HOME/piper/piper}"

# PipeWire butuh XDG_RUNTIME_DIR. Server web bisa saja dijalankan tanpa
# variabel ini (mis. lewat systemd atau cron), jadi dipasang di sini.
# Hanya relevan di Linux; macOS dan Windows tidak memakainya.
if [ -z "${XDG_RUNTIME_DIR:-}" ] && [ "$(uname -s 2>/dev/null)" = "Linux" ]; then
    if command -v id >/dev/null 2>&1; then
        XDG_RUNTIME_DIR="/run/user/$(id -u)"
        [ -d "$XDG_RUNTIME_DIR" ] && export XDG_RUNTIME_DIR
    fi
fi

RUNTIME_DIR="${XDG_RUNTIME_DIR:-${TMPDIR:-/tmp}}"
LOG="${ANNOUNCE_LOG:-$RUNTIME_DIR/announce-queue.log}"
PIDFILE="${ANNOUNCE_PIDFILE:-$RUNTIME_DIR/announce-queue.pid}"

# Linux memakai LD_LIBRARY_PATH, macOS memakai DYLD_LIBRARY_PATH. Keduanya
# dipasang supaya skrip yang sama jalan di kedua sistem.
export LD_LIBRARY_PATH="$PIPER_HOME/piper:${LD_LIBRARY_PATH:-}"
export DYLD_LIBRARY_PATH="$PIPER_HOME/piper:${DYLD_LIBRARY_PATH:-}"

# Pilih pemutar audio sesuai sistem yang tersedia.
#
#   Linux + PipeWire : pw-play  (bisa memilih perangkat lewat --target)
#   Linux + Pulse    : paplay
#   Linux + ALSA     : aplay
#   macOS            : afplay  (bawaan macOS, selalu ada)
#   Windows          : powershell (System.Media.SoundPlayer, selalu ada)
#
# ANNOUNCE_PLAYER memaksa pemutar tertentu.
pilih_player() {
    if [ -n "${ANNOUNCE_PLAYER:-}" ]; then
        printf '%s' "$ANNOUNCE_PLAYER"
        return
    fi

    local c
    for c in pw-play paplay aplay afplay; do
        if command -v "$c" >/dev/null 2>&1; then
            printf '%s' "$c"
            return
        fi
    done

    # Windows (Git Bash / MSYS): tidak ada pemutar Unix, tetapi PowerShell
    # selalu ada dan bisa memutar WAV lewat System.Media.SoundPlayer.
    for c in powershell.exe powershell pwsh.exe pwsh; do
        if command -v "$c" >/dev/null 2>&1; then
            printf '%s' "$c"
            return
        fi
    done

    printf ''
}


# Piper untuk Windows bernama piper.exe. Dicari otomatis supaya satu skrip
# bisa dipakai di Linux, macOS, dan Windows (Git Bash / WSL).
if [ ! -x "$PIPER_BIN" ] && [ -x "$PIPER_HOME/piper/piper.exe" ]; then
    PIPER_BIN="$PIPER_HOME/piper/piper.exe"
fi

# Pilih perangkat keluaran.
#
# Urutan: ANNOUNCE_SINK (paksa manual) -> HDMI bila TV tersambung ->
# sink bawaan sistem. Dipilih ulang setiap kali dipanggil, jadi menyalakan
# atau mencabut kabel HDMI langsung ikut terpakai tanpa restart.
#
# Hanya Linux/PipeWire yang bisa memilih perangkat per aplikasi. Di macOS
# dan Windows pemilihan perangkat dilakukan lewat pengaturan sistem, jadi
# fungsi ini mengembalikan kosong dan pemutaran memakai perangkat bawaan.
pilih_sink() {
    if [ -n "${ANNOUNCE_SINK:-}" ]; then
        printf '%s' "$ANNOUNCE_SINK"
        return
    fi

    # wpctl hanya ada di Linux/PipeWire. Di macOS dan Windows pemilihan
    # perangkat tidak bisa per-aplikasi, jadi cukup pakai bawaan sistem.
    if ! command -v wpctl >/dev/null 2>&1; then
        printf ''
        return
    fi

    # Node HDMI hanya muncul di PipeWire bila kabelnya benar-benar
    # tersambung, jadi keberadaannya sudah cukup jadi penanda. Nomor node
    # dibaca dari daftar Sinks, lalu nama node sebenarnya lewat wpctl inspect.
    local id
    id="$(wpctl status 2>/dev/null \
        | sed -n '/Sinks:/,/Sources:/p' \
        | grep -i 'hdmi' \
        | grep -oE '[0-9]+\.' | tr -d '.' | head -1)"

    if [ -n "$id" ]; then
        local name
        name="$(wpctl inspect "$id" 2>/dev/null \
            | sed -n 's/.*node\.name = "\(.*\)"/\1/p' | head -1)"

        if [ -n "$name" ]; then
            printf '%s' "$name"
            return
        fi
    fi

    # Tidak ada HDMI: pakai sink bawaan sistem (speaker komputer).
    wpctl inspect @DEFAULT_AUDIO_SINK@ 2>/dev/null \
        | sed -n 's/.*node\.name = "\(.*\)"/\1/p' | head -1
}

# Nama perangkat yang bisa dibaca manusia (node.description) dari nama node.
# wpctl inspect hanya menerima nomor, jadi nomornya dicari dulu.
sink_label() {
    local want="$1" id name desc

    for id in $(wpctl status 2>/dev/null \
        | sed -n '/Sinks:/,/Sources:/p' \
        | grep -oE '[0-9]+\.' | tr -d '.'); do
        name="$(wpctl inspect "$id" 2>/dev/null \
            | sed -n 's/.*node\.name = "\(.*\)"/\1/p' | head -1)"

        if [ "$name" = "$want" ]; then
            desc="$(wpctl inspect "$id" 2>/dev/null \
                | sed -n 's/.*node\.description = "\(.*\)"/\1/p' | head -1)"

            if [ -n "$desc" ]; then
                printf '%s' "$desc"
                return
            fi
        fi
    done

    printf '%s' "$want"
}

# Mode tanya perangkat, dipakai halaman Pengaturan.
case "${1:-}" in
    --device)
        pilih_sink
        echo
        exit 0
        ;;
    --device-label)
        sink_label "$(pilih_sink)"
        echo
        exit 0
        ;;
    --check)
        # Periksa apakah pengumuman BISA dibunyikan di mesin ini.
        # Keluar 0 bila siap, atau cetak alasan kegagalan lalu keluar 1.
        # Dipakai AnnouncementService sebelum memutar, supaya aplikasi tidak
        # melaporkan "diputar" padahal mesin suara belum terpasang.
        missing=""

        if [ ! -x "$PIPER_BIN" ]; then
            missing="Mesin suara Piper belum terpasang di $PIPER_BIN"
        elif [ ! -f "$MODEL" ]; then
            missing="Model suara Bahasa Indonesia belum ada di $MODEL"
        fi

        if [ -z "$missing" ]; then
            if [ -z "$(pilih_player)" ]; then
                missing="Tidak ada pemutar audio (pw-play/paplay/aplay/afplay) di sistem ini"
            elif command -v wpctl >/dev/null 2>&1 && [ -z "$(pilih_sink)" ]; then
                missing="Tidak ada perangkat audio keluaran yang aktif"
            fi
        fi

        if [ -n "$missing" ]; then
            printf '%s' "$missing"
            exit 1
        fi

        exit 0
        ;;
esac

TEXT="${1:-}"
[ -z "${TEXT// /}" ] && exit 0

# Hentikan pengumuman sebelumnya supaya dua nomor tidak berbunyi bertumpuk
# ketika operator memanggil cepat berturut-turut. Skrip ini dijalankan dengan
# setsid, jadi PID-nya juga PGID dan seluruh anak (piper/pw-play) ikut berhenti.
# `kill -0` dan kill grup proses tidak ada di Windows, jadi dibungkus.
if [ -f "$PIDFILE" ]; then
    OLD="$(cat "$PIDFILE" 2>/dev/null || true)"
    if [ -n "$OLD" ] && [ "$OLD" != "$$" ] && kill -0 "$OLD" 2>/dev/null; then
        kill -TERM -- "-$OLD" 2>/dev/null || kill -TERM "$OLD" 2>/dev/null
        sleep 0.2
    fi
fi
echo $$ > "$PIDFILE"
trap 'rm -f "$PIDFILE"' EXIT

# mktemp berbeda antar sistem; gunakan TMPDIR bila ada.
OUT="$(mktemp "${TMPDIR:-/tmp}/announce-XXXXXX.wav")"

# piper.exe tidak memahami path gaya Unix (/c/Users/...), jadi path
# diterjemahkan ke gaya Windows lewat cygpath bila tersedia.
MODEL_ARG="$MODEL"
OUT_ARG="$OUT"
case "$(uname -s 2>/dev/null)" in
    MINGW*|MSYS*|CYGWIN*)
        if command -v cygpath >/dev/null 2>&1; then
            MODEL_ARG="$(cygpath -w "$MODEL")"
            OUT_ARG="$(cygpath -w "$OUT")"
        fi
        ;;
esac

# 1. Suara utama: Piper neural Bahasa Indonesia.
if [ -x "$PIPER_BIN" ] && [ -f "$MODEL" ]; then
    printf '%s' "$TEXT" | "$PIPER_BIN" --model "$MODEL_ARG" --output_file "$OUT_ARG" >>"$LOG" 2>&1
else
    echo "[$(date +%T)] piper tidak ditemukan: $PIPER_BIN" >>"$LOG"
fi

# 2. Cadangan: espeak-ng bawaan paket Piper, supaya tetap ada suara.
# Windows tidak menyertakan espeak-ng.exe, jadi bagian ini dilewati di sana.
if [ ! -s "$OUT" ]; then
    ES="$PIPER_HOME/piper/espeak-ng"
    if [ -x "$ES" ]; then
        ESPEAK_DATA_PATH="$PIPER_HOME/piper/espeak-ng-data" \
            "$ES" -v id -w "$OUT" -- "$TEXT" >>"$LOG" 2>&1
    fi
fi

# 3. Putar.
if [ -s "$OUT" ]; then
    SINK="$(pilih_sink)"
    PLAYER="$(pilih_player)"

    echo "[$(date +%T)] PUTAR player=${PLAYER:-tidak ada} sink=${SINK:-bawaan} len=${#TEXT} txt=${TEXT:0:80}" >>"$LOG"

    if [ -z "$PLAYER" ]; then
        echo "[$(date +%T)] GAGAL putar: tidak ada pemutar audio" >>"$LOG"
    else
        case "$PLAYER" in
            pw-play|paplay)
                if [ -n "$SINK" ]; then
                    "$PLAYER" --target "$SINK" "$OUT" >>"$LOG" 2>&1
                else
                    "$PLAYER" "$OUT" >>"$LOG" 2>&1
                fi
                ;;
            aplay)
                "$PLAYER" -q "$OUT" >>"$LOG" 2>&1
                ;;
            afplay)
                "$PLAYER" "$OUT" >>"$LOG" 2>&1
                ;;
            powershell*|pwsh*)
                # PowerShell butuh path gaya Windows. cygpath menerjemahkan
                # /tmp/... menjadi C:\Users\...\Temp\... di Git Bash.
                WINOUT="$OUT"
                if command -v cygpath >/dev/null 2>&1; then
                    WINOUT="$(cygpath -w "$OUT")"
                fi
                "$PLAYER" -NoProfile -Command \
                    "(New-Object Media.SoundPlayer '${WINOUT//\'/\'\'}').PlaySync()" \
                    >>"$LOG" 2>&1
                ;;
            *)
                "$PLAYER" "$OUT" >>"$LOG" 2>&1
                ;;
        esac
    fi
else
    echo "[$(date +%T)] GAGAL sintesis len=${#TEXT} txt=${TEXT:0:80}" >>"$LOG"
fi

rm -f "$OUT"
