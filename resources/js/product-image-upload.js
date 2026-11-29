const MAX_DIM = 800;
const MIN_EDGE = 64;
const START_QUALITY = 0.85;

function formatBytes(bytes) {
    if (! Number.isFinite(bytes) || bytes < 0) {
        return '';
    }
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1_048_576) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / 1_048_576).toFixed(2)} MB`;
}

function isRasterMime(mime) {
    return ['image/png', 'image/jpeg', 'image/webp', 'image/jpg'].includes(mime);
}

async function loadImageElementFromFile(file) {
    const url = URL.createObjectURL(file);
    try {
        return await new Promise((resolve, reject) => {
            const el = new Image();
            el.onload = () => resolve(el);
            el.onerror = () => reject(new Error('decode'));
            el.src = url;
        });
    } finally {
        URL.revokeObjectURL(url);
    }
}

async function decodeBitmap(file) {
    if (typeof createImageBitmap === 'function') {
        try {
            return await createImageBitmap(file, {
                premultiplyAlpha: 'premultiply',
                colorSpaceConversion: 'default',
            });
        } catch {
            return loadImageElementFromFile(file);
        }
    }
    return loadImageElementFromFile(file);
}

function canvasHasTransparency(ctx, width, height) {
    try {
        const data = ctx.getImageData(0, 0, width, height).data;
        for (let i = 3; i < data.length; i += 4) {
            if (data[i] < 255) {
                return true;
            }
        }
    } catch {
        return false;
    }
    return false;
}

function canvasToBlob(canvas, mime, quality) {
    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (b) => (b ? resolve(b) : reject(new Error('encode'))),
            mime,
            quality,
        );
    });
}

async function prepareProductImageForUpload(file, labels) {
    const mime = (file.type || '').toLowerCase();
    const name = file.name || 'product.webp';

    if (! isRasterMime(mime)) {
        throw new Error(labels.invalid_type || 'Please select a valid image file (PNG, JPEG, or WebP).');
    }

    let bitmap;
    try {
        bitmap = await decodeBitmap(file);
    } catch {
        throw new Error(labels.processing_failed || 'Could not process image. Please try another file.');
    }

    const sourceWidth = bitmap.width || bitmap.naturalWidth || 0;
    const sourceHeight = bitmap.height || bitmap.naturalHeight || 0;

    if (sourceWidth < MIN_EDGE || sourceHeight < MIN_EDGE) {
        if (typeof bitmap.close === 'function') {
            bitmap.close();
        }
        throw new Error(labels.too_small || 'Image is too small (minimum 64×64 pixels).');
    }

    // Scale to fit within MAX_DIM x MAX_DIM while preserving aspect ratio
    const scale = Math.min(1, MAX_DIM / Math.max(sourceWidth, sourceHeight));
    const width = Math.max(1, Math.round(sourceWidth * scale));
    const height = Math.max(1, Math.round(sourceHeight * scale));

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d', { alpha: true });

    if (! ctx) {
        if (typeof bitmap.close === 'function') {
            bitmap.close();
        }
        throw new Error(labels.processing_failed || 'Could not process image.');
    }

    ctx.clearRect(0, 0, width, height);
    ctx.drawImage(bitmap, 0, 0, width, height);

    if (typeof bitmap.close === 'function') {
        bitmap.close();
    }

    // Determine target format: WebP is preferred; use PNG if WebP is unsupported
    const hasAlpha = canvasHasTransparency(ctx, width, height);
    let targetMime = 'image/webp';
    let targetExt = 'webp';

    let blob;
    try {
        blob = await canvasToBlob(canvas, targetMime, START_QUALITY);
    } catch {
        targetMime = hasAlpha ? 'image/png' : 'image/jpeg';
        targetExt = hasAlpha ? 'png' : 'jpg';
        blob = await canvasToBlob(canvas, targetMime, START_QUALITY);
    }

    const baseName = name.replace(/\.[^.]+$/, '');
    const outFile = new File([blob], `${baseName}.${targetExt}`, {
        type: targetMime,
        lastModified: Date.now(),
    });

    return {
        file: outFile,
        previewBlob: blob,
        name: outFile.name,
        width,
        height,
        bytes: blob.size,
    };
}

export function registerProductImageUpload(Alpine) {
    Alpine.data('productImageUpload', (config = {}) => ({
        wireProp: config.wireProp ?? 'productImageUpload',
        previewUrl: '',
        storedPreview: config.initialPreview ?? '',
        localPreviewUrl: '',
        fileName: '',
        fileSizeLabel: '',
        dimensionsLabel: '',
        metaLabel: '',
        progress: 0,
        preparing: false,
        uploadInFlight: false,
        error: '',
        labels: config.labels ?? {},

        get hasPreview() {
            return typeof this.previewUrl === 'string' && this.previewUrl.length > 0;
        },

        init() {
            if (this.storedPreview) {
                this.previewUrl = this.storedPreview;
            }

            // Sync with Livewire initial state when editing product
            this.$watch('storedPreview', (val) => {
                if (! this.localPreviewUrl) {
                    this.previewUrl = val || '';
                }
            });
        },

        revokeLocalPreview() {
            if (this.localPreviewUrl && this.localPreviewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(this.localPreviewUrl);
            }
            this.localPreviewUrl = '';
        },

        setLocalPreviewFromBlob(blob) {
            this.revokeLocalPreview();
            this.localPreviewUrl = URL.createObjectURL(blob);
            this.previewUrl = this.localPreviewUrl;
        },

        syncMetaFromProcessed(processed) {
            this.fileName = processed.name;
            this.fileSizeLabel = formatBytes(processed.bytes);
            if (processed.width && processed.height) {
                this.dimensionsLabel = `${processed.width}×${processed.height}`;
                this.metaLabel = `${this.dimensionsLabel} · ${this.fileSizeLabel}`;
            } else {
                this.dimensionsLabel = '';
                this.metaLabel = this.fileSizeLabel;
            }
        },

        async pickFile(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (! file) {
                return;
            }

            this.error = '';
            this.preparing = true;
            this.uploadInFlight = false;
            this.progress = 0;

            try {
                const processed = await prepareProductImageForUpload(file, this.labels);
                this.setLocalPreviewFromBlob(processed.previewBlob);
                this.syncMetaFromProcessed(processed);
                this.preparing = false;
                this.uploadInFlight = true;

                this.$wire.upload(
                    this.wireProp,
                    processed.file,
                    () => {
                        this.uploadInFlight = false;
                        this.progress = 100;
                    },
                    (uploadError) => {
                        this.uploadInFlight = false;
                        this.progress = 0;
                        this.error = (typeof uploadError === 'string' && uploadError)
                            ? uploadError
                            : (this.labels.failed_generic || 'Image upload failed. Please try again.');
                    },
                    (ev) => {
                        this.uploadInFlight = true;
                        this.progress = Math.round(ev.detail?.progress ?? 0);
                    },
                );
            } catch (err) {
                this.preparing = false;
                this.uploadInFlight = false;
                this.error = err?.message || (this.labels.failed_generic || 'Could not process image.');
            }
        },

        removeImage() {
            this.$wire.call('removeProductImage');
            this.revokeLocalPreview();
            this.previewUrl = '';
            this.storedPreview = '';
            this.fileName = '';
            this.metaLabel = '';
            this.error = '';
            this.progress = 0;
            this.uploadInFlight = false;
            this.preparing = false;
        },

        openPicker() {
            this.$refs.fileInput?.click();
        },
    }));
}
