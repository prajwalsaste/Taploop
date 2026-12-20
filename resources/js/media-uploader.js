const PROFILE_SPECS = {
    logo: { maxW: 512, maxH: 512, targetBytes: 150 * 1024, aspect: 1, preserveAlpha: true, label: '512×512 · <150 KB' },
    cover: { maxW: 1600, maxH: 1600, targetBytes: 400 * 1024, aspect: 16 / 9, preserveAlpha: false, label: '1600px · <400 KB' },
    gallery: { maxW: 1600, maxH: 1600, targetBytes: 400 * 1024, aspect: 4 / 3, preserveAlpha: false, label: '1600px · <400 KB' },
    menu: { maxW: 1000, maxH: 1000, targetBytes: 200 * 1024, aspect: 4 / 3, preserveAlpha: false, label: '1000px · <200 KB' },
    category: { maxW: 1000, maxH: 1000, targetBytes: 200 * 1024, aspect: 16 / 10, preserveAlpha: false, label: '1000px · <200 KB' },
    branch: { maxW: 1000, maxH: 1000, targetBytes: 200 * 1024, aspect: 16 / 10, preserveAlpha: false, label: '1000px · <200 KB' },
    offer: { maxW: 1000, maxH: 1000, targetBytes: 200 * 1024, aspect: 16 / 9, preserveAlpha: false, label: '1000px · <200 KB' },
    artwork: { maxW: 1000, maxH: 1000, targetBytes: 200 * 1024, aspect: 16 / 10, preserveAlpha: true, label: '1000px · <200 KB' },
    avatar: { maxW: 512, maxH: 512, targetBytes: 150 * 1024, aspect: 1, preserveAlpha: false, label: '512×512 · <150 KB' },
};

function formatBytes(bytes) {
    if (!bytes || bytes <= 0) return '0 KB';
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}

function loadImageElement(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Could not decode image. Convert HEIC/RAW photos to JPEG, PNG, or WebP and retry.'));
        };
        img.src = url;
    });
}

function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve) => canvas.toBlob((b) => resolve(b), type, quality));
}

async function renderOptimizedFile(img, originalFile, spec, options = {}) {
    const rotateDeg = ((options.rotateDeg || 0) % 360 + 360) % 360;
    const zoom = Math.max(1, Math.min(2.5, Number(options.zoom || 1)));
    const offsetX = Number(options.offsetX || 0);
    const offsetY = Number(options.offsetY || 0);
    const cropAspect = options.cropAspect || null;

    const swapped = rotateDeg === 90 || rotateDeg === 270;
    const baseW = swapped ? img.naturalHeight : img.naturalWidth;
    const baseH = swapped ? img.naturalWidth : img.naturalHeight;

    let outW = baseW;
    let outH = baseH;
    if (cropAspect && cropAspect > 0) {
        if (baseW / baseH > cropAspect) {
            outH = baseH;
            outW = Math.round(baseH * cropAspect);
        } else {
            outW = baseW;
            outH = Math.round(baseW / cropAspect);
        }
    }

    const scale = Math.min(1, spec.maxW / Math.max(1, outW), spec.maxH / Math.max(1, outH));
    const dstW = Math.max(1, Math.round(outW * scale));
    const dstH = Math.max(1, Math.round(outH * scale));

    const canvas = document.createElement('canvas');
    canvas.width = dstW;
    canvas.height = dstH;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return originalFile;
    }

    const keepPngAlpha = spec.preserveAlpha && originalFile.type === 'image/png';
    if (!keepPngAlpha) {
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, dstW, dstH);
    }

    ctx.save();
    ctx.translate(dstW / 2 + offsetX * dstW * 0.25, dstH / 2 + offsetY * dstH * 0.25);
    ctx.rotate((rotateDeg * Math.PI) / 180);
    const drawScale = scale * zoom;
    ctx.drawImage(img, (-img.naturalWidth * drawScale) / 2, (-img.naturalHeight * drawScale) / 2, img.naturalWidth * drawScale, img.naturalHeight * drawScale);
    ctx.restore();

    const targetMime = keepPngAlpha ? 'image/webp' : 'image/webp';
    let blob = await canvasToBlob(canvas, targetMime, 0.86);
    if (!blob || blob.type !== 'image/webp') {
        blob = await canvasToBlob(canvas, keepPngAlpha ? 'image/png' : 'image/jpeg', 0.85);
    } else {
        for (const q of [0.78, 0.70, 0.62]) {
            if (blob.size <= spec.targetBytes) break;
            const smaller = await canvasToBlob(canvas, 'image/webp', q);
            if (smaller && smaller.size < blob.size) {
                blob = smaller;
            }
        }
    }

    if (!blob) {
        return originalFile;
    }

    const ext = blob.type === 'image/png' ? 'png' : (blob.type === 'image/jpeg' ? 'jpg' : 'webp');
    const safeBase = (originalFile.name || 'image').replace(/\.[^.]+$/, '').replace(/[^a-zA-Z0-9_-]/g, '-').slice(0, 40) || 'upload';
    return new File([blob], `${safeBase}.${ext}`, { type: blob.type, lastModified: Date.now() });
}

export function registerTapLoopMediaUploader() {
    window.taploopMediaUploader = function (cfg) {
        const spec = PROFILE_SPECS[cfg.profile] || PROFILE_SPECS.menu;
        return {
            name: cfg.name,
            profile: cfg.profile || 'menu',
            multiple: Boolean(cfg.multiple),
            spec,
            dragging: false,
            processing: false,
            progress: 0,
            removed: false,
            errorMsg: '',
            previewUrl: cfg.initialUrl || '',
            existingGallery: Array.isArray(cfg.initialGallery) ? [...cfg.initialGallery] : [],
            newGalleryPreviews: [],
            beforeSize: '',
            afterSize: '',
            ratioText: '',
            lastRawFile: null,
            editorOpen: false,
            rotateDeg: 0,
            zoom: 1,
            offsetX: 0,
            offsetY: 0,
            useCropAspect: cfg.profile === 'logo' || cfg.profile === 'cover',
            cropPreviewUrl: '',

            init() {
                this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
            },

            triggerSelect(captureCamera = false) {
                const input = this.$refs.pickerInput;
                if (!input) return;
                if (captureCamera) {
                    input.setAttribute('capture', 'environment');
                } else {
                    input.removeAttribute('capture');
                }
                input.click();
            },

            onDrop(e) {
                this.dragging = false;
                const files = e.dataTransfer?.files;
                if (files && files.length) {
                    this.handleFiles(files);
                }
            },

            async handleFiles(fileList) {
                this.errorMsg = '';
                const files = Array.from(fileList || []);
                if (!files.length) return;

                if (this.multiple) {
                    await this.handleMultiple(files);
                    return;
                }

                const file = files[0];
                const allowed = ['image/jpeg', 'image/png', 'image/webp'];
                if (!allowed.includes(file.type)) {
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (['heic', 'heif'].includes(ext)) {
                        this.errorMsg = 'HEIC/HEIF photos are not supported directly by this browser. Please share/save as JPEG or PNG and try again.';
                    } else {
                        this.errorMsg = 'Unsupported file type. Please choose a JPEG, PNG, or WebP image.';
                    }
                    return;
                }

                this.lastRawFile = file;
                this.rotateDeg = 0;
                this.zoom = 1;
                this.offsetX = 0;
                this.offsetY = 0;
                await this.processSingle(file);
            },

            async processSingle(file) {
                this.processing = true;
                this.progress = 25;
                this.removed = false;

                try {
                    const img = await loadImageElement(file);
                    this.progress = 60;

                    const optimized = await renderOptimizedFile(img, file, this.spec, {
                        rotateDeg: this.rotateDeg,
                        zoom: this.zoom,
                        offsetX: this.offsetX,
                        offsetY: this.offsetY,
                        cropAspect: this.useCropAspect ? this.spec.aspect : null,
                    });

                    this.progress = 90;
                    const dt = new DataTransfer();
                    dt.items.add(optimized);
                    this.$refs.formInput.files = dt.files;

                    if (this.previewUrl && this.previewUrl.startsWith('blob:')) {
                        URL.revokeObjectURL(this.previewUrl);
                    }
                    this.previewUrl = URL.createObjectURL(optimized);
                    this.beforeSize = formatBytes(file.size);
                    this.afterSize = formatBytes(optimized.size);
                    const pct = file.size > 0 ? Math.max(0, Math.round((1 - optimized.size / file.size) * 100)) : 0;
                    this.ratioText = pct > 0 ? `(-${pct}%)` : '';
                    this.progress = 100;

                    this.$dispatch('taploop-media-changed', {
                        name: this.name,
                        previewUrl: this.previewUrl,
                        removed: false,
                    });
                } catch (err) {
                    this.errorMsg = err?.message || 'Failed to process image. Tap retry or select another image.';
                } finally {
                    this.processing = false;
                }
            },

            async handleMultiple(files) {
                const allowed = ['image/jpeg', 'image/png', 'image/webp'];
                const dt = new DataTransfer();
                const currentFiles = Array.from(this.$refs.formInput.files || []);
                currentFiles.forEach((f) => dt.items.add(f));

                this.processing = true;
                this.progress = 20;

                try {
                    for (const file of files) {
                        if (!allowed.includes(file.type)) {
                            this.errorMsg = `Skipped '${file.name}'. Only JPEG, PNG, and WebP are supported.`;
                            continue;
                        }
                        const img = await loadImageElement(file);
                        const optimized = await renderOptimizedFile(img, file, this.spec);
                        dt.items.add(optimized);
                        this.newGalleryPreviews.push({
                            url: URL.createObjectURL(optimized),
                            before: formatBytes(file.size),
                            after: formatBytes(optimized.size),
                            name: optimized.name,
                        });
                    }
                    this.$refs.formInput.files = dt.files;
                    this.progress = 100;
                } catch (err) {
                    this.errorMsg = err?.message || 'Failed to process selected photos.';
                } finally {
                    this.processing = false;
                }
            },

            removeExistingGalleryItem(index) {
                this.existingGallery.splice(index, 1);
            },

            removeNewGalleryItem(index) {
                const item = this.newGalleryPreviews[index];
                if (item?.url?.startsWith('blob:')) URL.revokeObjectURL(item.url);
                this.newGalleryPreviews.splice(index, 1);

                const dt = new DataTransfer();
                Array.from(this.$refs.formInput.files || []).forEach((f, i) => {
                    if (i !== index) dt.items.add(f);
                });
                this.$refs.formInput.files = dt.files;
            },

            openEditor() {
                if (!this.lastRawFile) return;
                this.editorOpen = true;
                this.updateEditorPreview();
            },

            async updateEditorPreview() {
                if (!this.lastRawFile) return;
                const img = await loadImageElement(this.lastRawFile);
                const edited = await renderOptimizedFile(img, this.lastRawFile, this.spec, {
                    rotateDeg: this.rotateDeg,
                    zoom: this.zoom,
                    offsetX: this.offsetX,
                    offsetY: this.offsetY,
                    cropAspect: this.useCropAspect ? this.spec.aspect : null,
                });
                if (this.cropPreviewUrl?.startsWith('blob:')) URL.revokeObjectURL(this.cropPreviewUrl);
                this.cropPreviewUrl = URL.createObjectURL(edited);
            },

            async applyEditor() {
                if (!this.lastRawFile) {
                    this.editorOpen = false;
                    return;
                }
                await this.processSingle(this.lastRawFile);
                this.editorOpen = false;
            },

            rotate90() {
                this.rotateDeg = (this.rotateDeg + 90) % 360;
                this.updateEditorPreview();
            },

            retryLast() {
                if (this.lastRawFile) {
                    this.processSingle(this.lastRawFile);
                } else {
                    this.triggerSelect(false);
                }
            },

            clearImage() {
                if (this.previewUrl && this.previewUrl.startsWith('blob:')) {
                    URL.revokeObjectURL(this.previewUrl);
                }
                this.previewUrl = '';
                this.beforeSize = '';
                this.afterSize = '';
                this.ratioText = '';
                this.lastRawFile = null;
                this.removed = true;
                this.errorMsg = '';
                this.$refs.formInput.files = new DataTransfer().files;
                if (this.$refs.pickerInput) this.$refs.pickerInput.value = '';
                this.$dispatch('taploop-media-changed', {
                    name: this.name,
                    previewUrl: '',
                    removed: true,
                });
            },
        };
    };
}
