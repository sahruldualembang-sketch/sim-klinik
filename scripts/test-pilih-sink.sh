#!/usr/bin/env bash
# Uji pilih_sink() tanpa menyentuh audio asli.
# Memakai fungsi wpctl palsu di dalam shell, bukan mengubah PATH.
set -u
cd "$(dirname "$0")/.." || exit 1

FUNC="$(sed -n "/^pilih_sink()/,/^}/p" scripts/announce-queue.sh)"

echo "=== 1. Kondisi nyata (TV tidak tersambung) ==="
bash -c "$FUNC
echo \"  -> \$(pilih_sink)\""

echo
echo "=== 2. Simulasi TV tersambung lewat HDMI ==="
bash -c "
wpctl() {
    if [ \"\$1\" = \"status\" ]; then
        cat <<\"OUT\"
Audio
 ├─ Devices:
 │      53. Radeon High Definition Audio Controller [alsa]
 ├─ Sinks:
 │  *   60. Ryzen HD Audio Controller Analog Stereo [vol: 1.00]
 │      72. Radeon High Definition Audio Controller Digital Stereo (HDMI) [vol: 1.00]
 ├─ Sources:
OUT
    elif [ \"\$1\" = \"inspect\" ]; then
        if [ \"\$2\" = \"72\" ]; then
            echo '  * node.name = \"alsa_output.pci-0000_03_00.1.hdmi-stereo\"'
        else
            echo '  * node.name = \"alsa_output.pci-0000_03_00.6.analog-stereo\"'
        fi
    fi
}
$FUNC
echo \"  -> \$(pilih_sink)\""

echo
echo "=== 3. ANNOUNCE_SINK dipaksa manual ==="
ANNOUNCE_SINK=alsa_output.pci-0000_03_00.1.hdmi-stereo bash -c "$FUNC
echo \"  -> \$(pilih_sink)\""

echo
echo "=== 4. Mode --device dari skrip asli ==="
bash scripts/announce-queue.sh --device | sed 's/^/  -> /'
