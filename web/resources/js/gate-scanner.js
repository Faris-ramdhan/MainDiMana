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
    const resultIcon = document.getElementById('result-icon');
    const resultTitle = document.getElementById('result-title');
    const resultDetail = document.getElementById('result-detail');

    tokenInput.value = sessionStorage.getItem(storageKey) || '';

    let inFlight = false;
    const recentScans = new Map();
    let scanner = null;
    let cameraActive = false;

    const COLOR_MAP = {
        green: ['bg-lime-gig', 'text-ink', 'border-lime-gig'],
        yellow: ['bg-amber-400', 'text-ink', 'border-amber-500'],
        red: ['bg-orange-gig', 'text-ink', 'border-orange-gig'],
        gray: ['bg-surface-raised', 'text-cream', 'border-line'],
        idle: ['bg-surface', 'text-cream', 'border-line'],
    };

    const ICON_MAP = {
        green: '<svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>',
        yellow: '<svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>',
        red: '<svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>',
        gray: '<svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636a9 9 0 010 12.728M5.636 5.636a9 9 0 000 12.728M12 12h.01"/></svg>',
        idle: '<svg class="w-10 h-10 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4zm10 0h6v6h-6V4zM4 14h6v6H4v-6zm10 0h3v3h-3v-3zm3 3h3v3h-3v-3z"/></svg>',
    };

    function showResult(tone, title, detail) {
        Object.values(COLOR_MAP).flat().forEach((cls) => resultBox.classList.remove(cls));
        (COLOR_MAP[tone] || COLOR_MAP.idle).forEach((cls) => resultBox.classList.add(cls));
        if (resultIcon) {
            resultIcon.innerHTML = ICON_MAP[tone] || ICON_MAP.idle;
        }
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

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 8000);

        try {
            const response = await fetch(cfg.verify_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Gate-Token': token,
                },
                signal: controller.signal,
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
                if (data.code === 'TICKET_USED') {
                    const when = data.checked_in_at ? formatWibAndAgo(data.checked_in_at) : 'waktu tidak diketahui';
                    showResult('yellow', 'SUDAH DIPAKAI', `Check-in pada ${when}.`);
                } else if (data.code === 'TICKET_VOID') {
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
            } else if (response.status === 413) {
                showResult('red', 'DATA TERLALU BESAR (413)', data.error || 'Ukuran payload melebihi batas.');
            } else if (response.status === 503) {
                showResult('gray', 'DATABASE SIBUK (503)', data.error || 'Layanan sedang tidak tersedia.');
            } else {
                showResult('red', `GAGAL (${response.status})`, data.error || 'Terjadi kesalahan server.');
            }
        } catch (err) {
            if (err && err.name === 'AbortError') {
                showResult('gray', 'TIMEOUT', 'Permintaan ke ticket-engine melewati batas waktu. Coba lagi.');
            } else {
                showResult('gray', 'SERVER TIDAK TERHUBUNG', 'Tidak dapat menghubungi ticket-engine. Pastikan server menyala.');
            }
        } finally {
            clearTimeout(timeoutId);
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
        } catch (err) {
            if (err && err.name === 'NotAllowedError') {
                showResult('red', 'Izin Kamera Ditolak', 'Aktifkan izin kamera di browser atau gunakan input manual.');
            } else if (err && err.name === 'NotFoundError') {
                showResult('red', 'Kamera Tidak Ditemukan', 'Perangkat tidak memiliki kamera. Gunakan input manual.');
            } else {
                showResult('red', 'Kamera Gagal Dibuka', 'Izinkan akses kamera atau gunakan input manual di bawah.');
            }
        }
    });
}
