<script>
(function () {
    if (window.simKlinikAnnounce) return;

    let audioCtx = null;

    function getAudioContext() {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;
        if (!audioCtx) audioCtx = new Ctx();
        if (audioCtx.state === 'suspended') {
            audioCtx.resume().catch(function () {});
        }
        return audioCtx;
    }

    function unlockAudio() {
        getAudioContext();
        window.removeEventListener('pointerdown', unlockAudio);
        window.removeEventListener('keydown', unlockAudio);
    }

    window.addEventListener('pointerdown', unlockAudio, { passive: true });
    window.addEventListener('keydown', unlockAudio, { passive: true });

    function playChime() {
        try {
            const ctx = getAudioContext();
            if (!ctx) return;

            const notes = [
                { freq: 660, start: 0, dur: 0.16 },
                { freq: 880, start: 0.16, dur: 0.24 },
            ];

            notes.forEach(function (note) {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(note.freq, ctx.currentTime + note.start);
                gain.gain.setValueAtTime(0.0001, ctx.currentTime + note.start);
                gain.gain.exponentialRampToValueAtTime(0.08, ctx.currentTime + note.start + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + note.start + note.dur);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + note.start);
                osc.stop(ctx.currentTime + note.start + note.dur);
            });
        } catch (e) { /* audio tidak tersedia; abaikan */ }
    }

    function pickIndonesianVoice(synth) {
        const voices = synth.getVoices ? synth.getVoices() : [];
        return voices.find(function (v) {
            return (v.lang || '').toLowerCase().startsWith('id');
        }) || null;
    }

    window.simKlinikAnnounce = function (text) {
        const message = (text || '').trim();
        if (!message) return;

        playChime();

        if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
            return;
        }

        try {
            const synth = window.speechSynthesis;
            synth.cancel();

            const speak = function () {
                const utter = new SpeechSynthesisUtterance(message);
                utter.lang = 'id-ID';
                utter.rate = 0.95;
                utter.pitch = 1.0;

                const idVoice = pickIndonesianVoice(synth);
                if (idVoice) utter.voice = idVoice;

                synth.speak(utter);
            };

            setTimeout(speak, 260);
        } catch (e) { /* speechSynthesis tidak tersedia; abaikan */ }
    };

    @if (session('announce_browser_text'))
    document.addEventListener('DOMContentLoaded', function () {
        window.simKlinikAnnounce(@json(session('announce_browser_text')));
    });
    @endif
})();
</script>
