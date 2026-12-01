import QRCode from 'qrcode';

const form = document.querySelector('[data-qr-generator]');
const canvas = document.querySelector('[data-qr-canvas]');
const status = document.querySelector('[data-qr-status]');
const download = document.querySelector('[data-qr-download]');

if (form && canvas && status && download) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const content = form.elements.content.value.trim();

        if (!content) {
            form.elements.content.focus();
            form.elements.content.setCustomValidity('Isi kode wajib diisi.');
            form.reportValidity();
            return;
        }

        form.elements.content.setCustomValidity('');
        download.hidden = true;
        status.textContent = 'Membuat QR Code…';

        try {
            await QRCode.toCanvas(canvas, content, {
                errorCorrectionLevel: 'H',
                margin: 2,
                width: Number(form.elements.size.value),
                color: {
                    dark: form.elements.color.value,
                    light: '#ffffff',
                },
            });
            canvas.hidden = false;
            download.href = canvas.toDataURL('image/png');
            download.hidden = false;
            status.textContent = 'QR Code siap diunduh.';
        } catch (error) {
            canvas.hidden = true;
            status.textContent = 'QR Code gagal dibuat. Periksa isi kode dan coba lagi.';
            console.error('NextSID could not generate the QR code.', error);
        }
    });

    form.elements.content.addEventListener('input', () => {
        form.elements.content.setCustomValidity('');
        download.hidden = true;
        canvas.hidden = true;
        status.textContent = 'Isi kode berubah. Buat ulang QR Code untuk menerapkan perubahan.';
    });

    form.addEventListener('reset', () => {
        download.hidden = true;
        canvas.hidden = true;
        status.textContent = 'Masukkan isi kode, lalu pilih Buat QR Code.';
    });
}
