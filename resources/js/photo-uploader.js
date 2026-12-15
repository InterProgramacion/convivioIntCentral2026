/**
 * Subida de fotos del convivio.
 *
 * 1. Redimensiona en el navegador (original máx. 2560 px + miniatura) → sube rápido con datos móviles.
 * 2. Pide URLs firmadas a Livewire ($wire.startUpload).
 * 3. Sube directo al almacenamiento (R2 en producción) con PUT.
 * 4. Confirma ($wire.completeUpload) para que aparezca en la galería.
 */

const PARALLEL = 2;

async function resize(file, maxSide, quality) {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
    const width = Math.round(bitmap.width * scale);
    const height = Math.round(bitmap.height * scale);

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d').drawImage(bitmap, 0, 0, width, height);
    bitmap.close?.();

    const blob = await new Promise((resolve, reject) =>
        canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('toBlob'))), 'image/jpeg', quality),
    );

    return { blob, width, height };
}

function put(url, headers, blob, onProgress) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('PUT', url);

        for (const [name, value] of Object.entries(headers || {})) {
            if (name.toLowerCase() === 'host') continue;
            xhr.setRequestHeader(name, Array.isArray(value) ? value.join(', ') : value);
        }

        if (!Object.keys(headers || {}).some((h) => h.toLowerCase() === 'content-type')) {
            xhr.setRequestHeader('Content-Type', blob.type);
        }

        xhr.upload.onprogress = (e) => e.lengthComputable && onProgress?.(e.loaded / e.total);
        xhr.onload = () => (xhr.status >= 200 && xhr.status < 300 ? resolve() : reject(new Error(`HTTP ${xhr.status}`)));
        xhr.onerror = () => reject(new Error('network'));
        xhr.send(blob);
    });
}

export function photoUploader({ maxSide = 2560, thumbSide = 640 } = {}) {
    return {
        items: [],
        queue: [],
        running: 0,

        get busy() {
            return this.running > 0;
        },

        handle(fileList) {
            for (const file of Array.from(fileList || [])) {
                const item = {
                    key: `${Date.now()}-${Math.random().toString(36).slice(2)}`,
                    file,
                    name: file.name,
                    preview: null,
                    progress: 0,
                    state: 'queued',
                    message: 'En cola…',
                };
                this.items.unshift(item);
                this.queue.push(this.items[0]);
            }
            this.pump();
        },

        retry(item) {
            item.state = 'queued';
            item.message = 'En cola…';
            item.progress = 0;
            this.queue.push(item);
            this.pump();
        },

        pump() {
            while (this.running < PARALLEL && this.queue.length) {
                const item = this.queue.shift();
                this.running++;
                this.upload(item).finally(() => {
                    this.running--;
                    this.pump();
                });
            }
        },

        async upload(item) {
            try {
                item.state = 'processing';
                item.message = 'Preparando foto…';

                let original;
                let thumb;
                try {
                    original = await resize(item.file, maxSide, 0.86);
                    thumb = await resize(item.file, thumbSide, 0.78);
                } catch {
                    throw new Error('No pudimos leer esta imagen. Prueba con una foto JPG o PNG.');
                }

                item.preview = URL.createObjectURL(thumb.blob);

                const ticket = await this.$wire.startUpload({
                    mime: 'image/jpeg',
                    size: original.blob.size,
                    width: original.width,
                    height: original.height,
                });

                if (!ticket?.ok) throw new Error(ticket?.message || 'No se pudo iniciar la subida.');

                item.state = 'uploading';
                item.message = 'Subiendo…';

                await put(ticket.thumb_url, ticket.thumb_headers, thumb.blob);
                await put(ticket.url, ticket.headers, original.blob, (p) => (item.progress = Math.round(p * 100)));

                const done = await this.$wire.completeUpload(ticket.photo_id);
                if (!done?.ok) throw new Error(done?.message || 'No se pudo confirmar la subida.');

                item.state = 'done';
                item.progress = 100;
                item.message = done.status === 'pending' ? '¡Lista! Aparecerá cuando la aprueben.' : '¡Publicada!';
            } catch (error) {
                item.state = 'error';
                item.message = error?.message?.startsWith('HTTP') || error?.message === 'network'
                    ? 'Falló la conexión. Toca reintentar.'
                    : error.message;
            }
        },
    };
}

export function photoScreen(initial, { interval = 7000, refresh = 15000 } = {}) {
    return {
        slides: initial,
        current: 0,

        init() {
            setInterval(() => {
                if (this.slides.length) this.current = (this.current + 1) % this.slides.length;
            }, interval);

            setInterval(async () => {
                const latest = await this.$wire.fetchSlides();
                const known = new Set(this.slides.map((s) => s.id));
                const fresh = latest.filter((s) => !known.has(s.id));
                const alive = new Set(latest.map((s) => s.id));

                // Las nuevas se muestran enseguida; las ocultadas por un moderador desaparecen.
                const kept = this.slides.filter((s) => alive.has(s.id));
                if (fresh.length || kept.length !== this.slides.length) {
                    const currentId = this.slides[this.current]?.id;
                    this.slides = [...kept.slice(0, this.current + 1), ...fresh, ...kept.slice(this.current + 1)];
                    const idx = this.slides.findIndex((s) => s.id === currentId);
                    this.current = idx >= 0 ? idx : 0;
                }
            }, refresh);
        },
    };
}
