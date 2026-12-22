<div x-data="{
        open: false,
        attachmentId: null,
        tool: 'arrow',
        color: '#EF4444',
        zoom: 1,
        drawing: false,
        startX: 0,
        startY: 0,
        history: [],
        redoStack: [],
        init() {
            window.addEventListener('open-annotator', (e) => {
                this.attachmentId = e.detail.id;
                this.open = true;
                this.zoom = 1;
                this.history = [];
                this.redoStack = [];
                this.$nextTick(() => this.loadImage(e.detail.url));
            });
        },
        loadImage(url) {
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            const image = new Image();
            image.crossOrigin = 'anonymous';
            image.onload = () => {
                const maxW = 960;
                const scale = image.width > maxW ? maxW / image.width : 1;
                canvas.width = Math.round(image.width * scale);
                canvas.height = Math.round(image.height * scale);
                ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
                this.snapshot();
            };
            image.src = url;
        },
        restoreDataUrl(url) {
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            const im = new Image();
            im.onload = () => {
                canvas.width = im.width;
                canvas.height = im.height;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(im, 0, 0);
            };
            im.src = url;
        },
        snapshot() {
            this.history.push(this.$refs.canvas.toDataURL('image/png'));
            if (this.history.length > 30) this.history.shift();
            this.redoStack = [];
        },
        undo() {
            if (this.history.length <= 1) return;
            this.redoStack.push(this.history.pop());
            this.restoreDataUrl(this.history[this.history.length - 1]);
        },
        redo() {
            if (!this.redoStack.length) return;
            const next = this.redoStack.pop();
            this.history.push(next);
            this.restoreDataUrl(next);
        },
        coords(e) {
            const rect = this.$refs.canvas.getBoundingClientRect();
            const scaleX = this.$refs.canvas.width / rect.width;
            const scaleY = this.$refs.canvas.height / rect.height;
            return { x: (e.clientX - rect.left) * scaleX, y: (e.clientY - rect.top) * scaleY };
        },
        down(e) {
            const { x, y } = this.coords(e);
            if (this.tool === 'text') {
                const txt = prompt('Enter annotation text:');
                if (txt) {
                    const ctx = this.$refs.canvas.getContext('2d');
                    ctx.font = 'bold 16px Inter, sans-serif';
                    ctx.fillStyle = this.color;
                    ctx.fillText(txt, x, y);
                    this.snapshot();
                }
                return;
            }
            this.drawing = true;
            this.startX = x;
            this.startY = y;
            if (this.tool === 'highlight') {
                const ctx = this.$refs.canvas.getContext('2d');
                ctx.save();
                ctx.strokeStyle = 'rgba(250, 204, 21, 0.45)';
                ctx.lineWidth = 18;
                ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.moveTo(x, y);
            }
        },
        move(e) {
            if (!this.drawing || this.tool !== 'highlight') return;
            const { x, y } = this.coords(e);
            const ctx = this.$refs.canvas.getContext('2d');
            ctx.lineTo(x, y);
            ctx.stroke();
        },
        up(e) {
            if (!this.drawing) return;
            this.drawing = false;
            const { x, y } = this.coords(e);
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');

            if (this.tool === 'highlight') {
                ctx.restore();
                this.snapshot();
                return;
            }

            const rx = Math.min(this.startX, x);
            const ry = Math.min(this.startY, y);
            const rw = Math.max(8, Math.abs(x - this.startX));
            const rh = Math.max(8, Math.abs(y - this.startY));

            if (this.tool === 'rect') {
                ctx.strokeStyle = this.color;
                ctx.lineWidth = 3;
                ctx.strokeRect(this.startX, this.startY, x - this.startX, y - this.startY);
            } else if (this.tool === 'arrow') {
                const head = 12;
                const angle = Math.atan2(y - this.startY, x - this.startX);
                ctx.strokeStyle = this.color;
                ctx.fillStyle = this.color;
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.moveTo(this.startX, this.startY);
                ctx.lineTo(x, y);
                ctx.stroke();
                ctx.beginPath();
                ctx.moveTo(x, y);
                ctx.lineTo(x - head * Math.cos(angle - Math.PI / 6), y - head * Math.sin(angle - Math.PI / 6));
                ctx.lineTo(x - head * Math.cos(angle + Math.PI / 6), y - head * Math.sin(angle + Math.PI / 6));
                ctx.closePath();
                ctx.fill();
            } else if (this.tool === 'redact') {
                // Irreversible solid blackout redaction
                ctx.fillStyle = '#09090B';
                ctx.fillRect(rx, ry, rw, rh);
            } else if (this.tool === 'blur') {
                // Irreversible pixelation
                const tmp = document.createElement('canvas');
                tmp.width = Math.max(2, Math.round(rw / 10));
                tmp.height = Math.max(2, Math.round(rh / 10));
                const tctx = tmp.getContext('2d');
                tctx.drawImage(canvas, rx, ry, rw, rh, 0, 0, tmp.width, tmp.height);
                ctx.imageSmoothingEnabled = false;
                ctx.drawImage(tmp, 0, 0, tmp.width, tmp.height, rx, ry, rw, rh);
                ctx.imageSmoothingEnabled = true;
            } else if (this.tool === 'crop' && rw > 24 && rh > 24) {
                const cropped = ctx.getImageData(rx, ry, rw, rh);
                canvas.width = rw;
                canvas.height = rh;
                ctx.putImageData(cropped, 0, 0);
            }
            this.snapshot();
        },
        save() {
            const dataUrl = this.$refs.canvas.toDataURL('image/png');
            $wire.saveAnnotatedAttachment(this.attachmentId, dataUrl);
            this.open = false;
        }
    }"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75">
    <div class="w-full max-w-5xl bv-card p-4 space-y-3 max-h-[94vh] flex flex-col">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-bv-border pb-2.5">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="font-semibold text-bv-text mr-1">Annotator</span>
                @foreach(['arrow' => 'Arrow', 'rect' => 'Rect', 'highlight' => 'Highlight', 'text' => 'Text', 'redact' => 'Redact', 'blur' => 'Pixelate', 'crop' => 'Crop'] as $tKey => $tLabel)
                    <button type="button" @click="tool = '{{ $tKey }}'"
                            :class="tool === '{{ $tKey }}' ? 'bg-bv-accent text-white' : 'bg-bv-elevated text-bv-text'"
                            class="px-2 py-1 rounded font-medium">{{ $tLabel }}</button>
                @endforeach
                <input type="color" x-model="color" class="w-7 h-7 rounded border border-bv-border cursor-pointer ml-1" title="Color">
                <button type="button" @click="undo()" class="bv-btn-secondary py-1 px-2">Undo</button>
                <button type="button" @click="redo()" class="bv-btn-secondary py-1 px-2">Redo</button>
                <button type="button" @click="zoom = Math.max(0.5, +(zoom - 0.25).toFixed(2))" class="bv-btn-secondary py-1 px-2">-</button>
                <span class="font-mono text-[11px] text-bv-muted" x-text="Math.round(zoom * 100) + '%'"></span>
                <button type="button" @click="zoom = Math.min(2.5, +(zoom + 0.25).toFixed(2))" class="bv-btn-secondary py-1 px-2">+</button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="save()" class="bv-btn-primary">Save Annotated Copy</button>
                <button type="button" @click="open = false" class="bv-btn-secondary">Cancel</button>
            </div>
        </div>
        <div class="px-3 py-1.5 rounded bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-[11px] text-amber-800 dark:text-amber-200">
            Redaction and pixelation are irreversible in the saved copy. Note: the original attachment is preserved separately and may still contain unredacted information.
        </div>
        <div class="flex-1 overflow-auto flex items-center justify-center bg-zinc-950/85 rounded-lg p-3">
            <canvas x-ref="canvas"
                    :style="`transform: scale(${zoom}); transform-origin: center center;`"
                    @mousedown="down($event)"
                    @mousemove="move($event)"
                    @mouseup="up($event)"
                    class="cursor-crosshair rounded shadow transition-transform duration-100"></canvas>
        </div>
    </div>
</div>
