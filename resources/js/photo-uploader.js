/**
 * Muro Polaroid del convivio.
 *
 * Subida: el navegador redimensiona la foto (original al lado máximo configurado + miniatura),
 * pide URLs firmadas a Livewire ($wire.startUpload), sube directo al almacenamiento
 * (R2 en producción) con PUT y confirma ($wire.completeUpload).
 */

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
        xhr.onload = () => (xhr.status >= 200 && xhr.status < 300 ? resolve() : reject(new Error('network')));
        xhr.onerror = () => reject(new Error('network'));
        xhr.send(blob);
    });
}

export function photoUploader({ maxSide = 2560, thumbSide = 640, defaultTag = null } = {}) {
    return {
        // Declarado aquí para que Alpine no lo escriba en el scope del muro (componentes anidados).
        wire: null,
        open: false,
        busy: false,
        file: null,
        preview: null,
        name: localStorage.getItem('convivio.name') || '',
        caption: '',
        tag: defaultTag,
        progress: 0,
        status: '',
        error: '',

        init() {
            this.wire = this.$wire;
        },

        openModal() {
            this.open = true;
            this.error = '';
        },

        closeModal() {
            if (this.busy) return;
            this.open = false;
        },

        pick(file) {
            if (!file) return;
            this.file = file;
            this.error = '';
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = URL.createObjectURL(file);
        },

        reset() {
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.file = null;
            this.preview = null;
            this.caption = '';
            this.tag = defaultTag;
            this.progress = 0;
            this.status = '';
        },

        async submit() {
            if (this.busy) return;
            this.error = '';

            if (!this.file) {
                this.error = 'Primero elige o toma una foto.';
                return;
            }
            if (!this.name.trim()) {
                this.error = 'Escribe tu nombre o tu mesa para firmar la foto.';
                document.getElementById('guest-name')?.focus();
                return;
            }

            this.busy = true;
            this.progress = 5;
            this.status = 'Preparando tu foto…';

            try {
                let original;
                let thumb;
                try {
                    original = await resize(this.file, maxSide, 0.86);
                    thumb = await resize(this.file, thumbSide, 0.78);
                } catch {
                    throw new Error('No pudimos leer esta imagen. Prueba con una foto JPG o PNG.');
                }

                const ticket = await this.wire.startUpload({
                    mime: 'image/jpeg',
                    size: original.blob.size,
                    width: original.width,
                    height: original.height,
                    uploader_name: this.name,
                    caption: this.caption,
                    tag: this.tag,
                });

                if (!ticket?.ok) throw new Error(ticket?.message || 'No se pudo iniciar la subida.');

                this.status = 'Subiendo…';
                await put(ticket.thumb_url, ticket.thumb_headers, thumb.blob);
                this.progress = 15;
                await put(ticket.url, ticket.headers, original.blob, (p) => (this.progress = 15 + Math.round(p * 80)));

                this.status = 'Pegándola en el muro…';
                const done = await this.wire.completeUpload(ticket.photo_id);
                if (!done?.ok) throw new Error(done?.message || 'No se pudo confirmar la subida.');

                this.progress = 100;
                localStorage.setItem('convivio.name', this.name.trim());
                this.busy = false;
                this.open = false;
                this.reset();

                window.Flux?.toast?.({
                    text: done.status === 'pending'
                        ? '¡Lista! Aparecerá en el muro cuando la aprueben. 📸'
                        : '¡Tu foto ya está en el muro! 📸✨',
                    variant: 'success',
                });
            } catch (error) {
                this.busy = false;
                this.error = error?.message === 'network'
                    ? 'Falló la conexión. Revisa tu señal e intenta de nuevo.'
                    : error.message;
            }
        },
    };
}

/**
 * Visor tipo historias del muro: lee las fotos cargadas del JSON que Livewire re-renderiza.
 */
export function storyViewer() {
    return {
        wire: null,
        open: null,
        items: [],
        startX: null,

        init() {
            this.wire = this.$wire;
        },

        get current() {
            return this.open === null ? null : this.items[this.open];
        },

        load() {
            try {
                this.items = JSON.parse(this.$refs.wallData.textContent);
            } catch {
                this.items = [];
            }
        },

        show(index) {
            this.load();
            this.open = index;
            document.body.style.overflow = 'hidden';
        },

        close() {
            this.open = null;
            document.body.style.overflow = '';
        },

        go(step) {
            if (!this.items.length) return;
            this.open = (this.open + step + this.items.length) % this.items.length;
        },

        touchStart(e) {
            this.startX = e.changedTouches[0].clientX;
        },

        touchEnd(e) {
            if (this.startX === null) return;
            const dx = e.changedTouches[0].clientX - this.startX;
            if (Math.abs(dx) > 50) this.go(dx < 0 ? 1 : -1);
            this.startX = null;
        },

        async react(type) {
            const photo = this.current;
            if (!photo) return;
            const result = await this.wire.react(photo.id, type);
            if (result) photo.reactions = result.reactions;
        },
    };
}

export function photoScreen(initial, { interval = 7000, refresh = 15000 } = {}) {
    return {
        slides: initial,
        current: 0,

        init() {
            const wire = this.$wire;

            setInterval(() => {
                if (this.slides.length) this.current = (this.current + 1) % this.slides.length;
            }, interval);

            setInterval(async () => {
                const latest = await wire.fetchSlides();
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
