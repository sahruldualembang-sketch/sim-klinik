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

PIPER_HOME="${PIPER_HOME:-$HOME/.local/share/piper-sim-klinik}"
MODEL="${ANNOUNCE_MODEL:-$PIPER_HOME/voices/id_ID-news_tts-medium.onnx}"
PIPER_BIN="${ANNOUNCE_PIPER:-$PIPER_HOME/piper/piper}"
LOG="${ANNOUNCE_LOG:-/tmp/announce-queue.log}"
PIDFILE="${ANNOUNCE_PIDFILE:-${TMPDIR:-/tmp}/announce-queue.pid}"

# PipeWire butuh XDG_RUNTIME_DIR. Server web bisa saja dijalankan tanpa
# variabel ini (mis. lewat systemd atau cron), jadi dipasang di sini.
export XDG_RUNTIME_DIR="${XDG_RUNTIME_DIR:-/run/user/$(id -u)}"
export LD_LIBRARY_PATH="$PIPER_HOME/piper:${LD_LIBRARY_PATH:-}"

# Pilih perangkat keluaran.
#
# Urutan: ANNOUNCE_SINK (paksa manual) -> HDMI bila TV tersambung ->
# sink bawaan sistem. Dipilih ulang setiap kali dipanggil, jadi menyalakan
# atau mencabut kabel HDMI langsung ikut terpakai tanpa restart.
pilih_sink() {
    if [ -n "${ANNOUNCE_SINK:-}" ]; then
        printf '%s' "$ANNOUNCE_SINK"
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
            if ! command -v pw-play >/dev/null 2>&1; then
                missing="Perintah pemutar audio (pw-play) tidak ditemukan"
            elif [ -z "$(pilih_sink)" ]; then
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
if [ -f "$PIDFILE" ]; then
    OLD="$(cat "$PIDFILE" 2>/dev/null || true)"
    if [ -n "$OLD" ] && [ "$OLD" != "$$" ] && kill -0 "$OLD" 2>/dev/null; then
        kill -TERM -- "-$OLD" 2>/dev/null || kill -TERM "$OLD" 2>/dev/null
        sleep 0.2
    fi
fi
echo $$ > "$PIDFILE"
trap 'rm -f "$PIDFILE"' EXIT

OUT="$(mktemp /tmp/announce-XXXXXX.wav)"

# 1. Suara utama: Piper neural Bahasa Indonesia.
if [ -x "$PIPER_BIN" ] && [ -f "$MODEL" ]; then
    printf '%s' "$TEXT" | "$PIPER_BIN" --model "$MODEL" --output_file "$OUT" >>"$LOG" 2>&1
else
    echo "[$(date +%T)] piper tidak ditemukan: $PIPER_BIN" >>"$LOG"
fi

# 2. Cadangan: espeak-ng bawaan paket Piper, supaya tetap ada suara.
if [ ! -s "$OUT" ]; then
    ES="$PIPER_HOME/piper/espeak-ng"
    if [ -x "$ES" ]; then
        ESPEAK_DATA_PATH="$PIPER_HOME/piper/espeak-ng-data" \
            "$ES" -v id -w "$OUT" "$TEXT" >>"$LOG" 2>&1
    fi
fi

# 3. Putar.
if [ -s "$OUT" ]; then
    SINK="$(pilih_sink)"

    echo "[$(date +%T)] PUTAR sink=${SINK:-bawaan} len=${#TEXT} txt=${TEXT:0:80}" >>"$LOG"

    if [ -n "$SINK" ]; then
        pw-play --target "$SINK" "$OUT" >>"$LOG" 2>&1 || aplay -q "$OUT" >>"$LOG" 2>&1
    else
        pw-play "$OUT" >>"$LOG" 2>&1 || aplay -q "$OUT" >>"$LOG" 2>&1
    fi
else
    echo "[$(date +%T)] GAGAL sintesis len=${#TEXT} txt=${TEXT:0:80}" >>"$LOG"
fi

rm -f "$OUT"
