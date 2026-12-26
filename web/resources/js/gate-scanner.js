import { Html5Qrcode } from 'html5-qrcode';

const configEl = document.getElementById('gate-config');
if (configEl) {
    const cfg = JSON.parse(configEl.textContent || '{}');
    const storageKey = `maindimana_gate_token_${cfg.event_id}`;
    const COOLDOWN_MS = 5000;

    const tokenInput = document.getElementById('gate-token-input');
    const saveTokenBtn = document.getElementById('save-token-btn');
    const toggleCameraBtn = document.getElementById('toggle-camera-btn');
    const manualInput = document.getElementById('manual-qr-input');
    const manualVerifyBtn = document.getElementById('manual-verify-btn');
    const resultBox = document.getElementById('result-box');
    const resultTitle = document.getElementById('result-title');
    const resultDetail = document.getElementById('result-detail');

    tokenInput.value = sessionStorage.getItem(storageKey) || '';

    let inFlight = false;
    const recentScans = new Map();
    let scanner = null;
    let cameraActive = false;

    const COLOR_MAP = {
        green: ['bg-green-600', 'text-white', 'border-green-700'],
        yellow: ['bg-amber-400', 'text-stone-950', 'border-amber-500'],
        red: ['bg-red-600', 'text-white', 'border-red-700'],
        gray: ['bg-stone-500', 'text-white', 'border-stone-600'],
        idle: ['bg-stone-100', 'text-stone-700', 'border-stone-300'],
    };

    function showResult(tone, title, detail) {
        Object.values(COLOR_MAP).flat().forEach((cls) => resultBox.classList.remove(cls));
        (COLOR_MAP[tone] || COLOR_MAP.idle).forEach((cls) => resultBox.classList.add(cls));
        resultTitle.textContent = title;
        resultDetail.textContent = detail;
    }

    function formatWibAndAgo(isoString) {
        const dt = new Date(isoString);
        if (Number.isNaN(dt.getTime())) {
            return isoString;
        }
        const wib = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(dt);

        const diffSec = Math.max(0, Math.floor((Date.now() - dt.getTime()) / 1000));
        let ago = `${diffSec} detik lalu`;
        if (diffSec >= 3600) {
            ago = `${Math.floor(diffSec / 3600)} jam ${Math.floor((diffSec % 3600) / 60)} menit lalu`;
        } else if (diffSec >= 60) {
            ago = `${Math.floor(diffSec / 60)} menit ${diffSec % 60} detik lalu`;
        }
        return `${wib} WIB (${ago})`;
    }

    function getToken() {
        return (sessionStorage.getItem(storageKey) || tokenInput.value || '').trim();
    }

    saveTokenBtn.addEventListener('click', () => {
        const val = tokenInput.value.trim();
        if (val) {
            sessionStorage.setItem(storageKey, val);
            showResult('idle', 'Token tersimpan', 'Siap memindai tiket.');
        } else {
            sessionStorage.removeItem(storageKey);
            showResult('red', 'Token kosong', 'Masukkan token gate terlebih dahulu.');
        }
    });

    async function verifyRaw(rawText, fromCamera) {
        const trimmed = (rawText || '').trim();
        if (!trimmed) {
            showResult('red', 'QR kosong', 'Isi data QR tidak boleh kosong.');
            return;
        }

        const now = Date.now();
        if (fromCamera) {
            const last = recentScans.get(trimmed);
            if (last && now - last < COOLDOWN_MS) {
                return;
            }
        }

        if (inFlight) {
            return;
        }

        let parsed;
        try {
            parsed = JSON.parse(trimmed);
        } catch {
            showResult('red', 'QR Tidak Valid', 'Isi QR bukan format JSON yang valid.');
            recentScans.set(trimmed, now);
            return;
        }

        if (
            !parsed ||
            typeof parsed !== 'object' ||
            !parsed.event_id ||
            !parsed.ticket_code ||
            !parsed.signature
        ) {
            showResult('red', 'QR Tidak Lengkap', 'JSON harus berisi event_id, ticket_code, dan signature.');
            recentScans.set(trimmed, now);
            return;
        }

        if (Number(parsed.event_id) !== Number(cfg.event_id)) {
            showResult(
                'red',
                'Salah Event',
                `QR ini milik event lain (ID ${parsed.event_id}), bukan event ini (ID ${cfg.event_id}).`,
            );
            recentScans.set(trimmed, now);
            return;
        }

        const token = getToken();
        if (!token) {
            showResult('red', 'Token Gate Kosong', 'Masukkan dan simpan token gate terlebih dahulu.');
            return;
        }

        inFlight = true;
        recentScans.set(trimmed, now);
        showResult('idle', 'Memeriksa...', 'Menghubungi ticket-engine...');

        try {
            const response = await fetch(cfg.verify_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Gate-Token': token,
                },
                body: JSON.stringify({
                    event_id: Number(parsed.event_id),
                    ticket_code: String(parsed.ticket_code),
                    signature: String(parsed.signature),
                }),
            });

            let data = {};
            try {
                data = await response.json();
            } catch {
                data = {};
            }

            if (response.status === 200) {
                showResult(
                    'green',
                    'TIKET VALID',
                    `${data.buyer_name || ''} — ${data.ticket_type_name || ''}`.trim(),
                );
            } else if (response.status === 409) {
                if (data.code === 'ticket_already_used') {
                    const when = data.checked_in_at ? formatWibAndAgo(data.checked_in_at) : 'waktu tidak diketahui';
                    showResult('yellow', 'SUDAH DIPAKAI', `Check-in pada ${when}.`);
                } else if (data.code === 'ticket_void') {
                    showResult('yellow', 'TIKET DIBATALKAN', data.error || 'Tiket berstatus void.');
                } else {
                    showResult('yellow', 'KONFLIK', data.error || 'Tiket tidak dapat dipakai.');
                }
            } else if (response.status === 400) {
                showResult('red', 'FORMAT SALAH (400)', data.error || 'Format data QR tidak valid.');
            } else if (response.status === 401) {
                showResult('red', 'TOKEN SALAH (401)', data.error || 'Token gate salah atau belum diatur.');
            } else if (response.status === 403) {
                showResult('red', 'GATE DITUTUP (403)', data.error || 'Gate belum dibuka atau sudah ditutup.');
            } else if (response.status === 404) {
                showResult('red', 'TIDAK VALID (404)', data.error || 'Tiket tidak ditemukan atau signature palsu.');
            } else {
                showResult('red', `GAGAL (${response.status})`, data.error || 'Terjadi kesalahan server.');
            }
        } catch {
            showResult('gray', 'SERVER TIDAK TERHUBUNG', 'Tidak dapat menghubungi ticket-engine. Pastikan server menyala.');
        } finally {
            inFlight = false;
        }
    }

    manualVerifyBtn.addEventListener('click', () => verifyRaw(manualInput.value, false));

    toggleCameraBtn.addEventListener('click', async () => {
        if (cameraActive && scanner) {
            try {
                await scanner.stop();
            } catch {
                // ignore stop error
            }
            cameraActive = false;
            toggleCameraBtn.textContent = 'Mulai Kamera';
            return;
        }

        if (!scanner) {
            scanner = new Html5Qrcode('qr-reader');
        }

        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (decodedText) => verifyRaw(decodedText, true),
                () => {},
            );
            cameraActive = true;
            toggleCameraBtn.textContent = 'Hentikan Kamera';
        } catch {
            showResult('red', 'Kamera Gagal Dibuka', 'Izinkan akses kamera atau gunakan input manual di bawah.');
        }
    });
}
