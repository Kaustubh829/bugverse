<div x-data="{
        open: false,
        attachmentId: null,
        tool: 'arrow',
        color: '#EF4444',
        drawing: false,
        startX: 0,
        startY: 0,
        history: [],
        img: null,
        init() {
            window.addEventListener('open-annotator', (e) => {
                this.attachmentId = e.detail.id;
                this.open = true;
                this.history = [];
                this.$nextTick(() => this.loadImage(e.detail.url));
            });
        },
        loadImage(url) {
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            const image = new Image();
            image.crossOrigin = 'anonymous';
            image.onload = () => {
                const maxW = 900;
                const scale = image.width > maxW ? maxW / image.width : 1;
                canvas.width = Math.round(image.width * scale);
                canvas.height = Math.round(image.height * scale);
                ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
                this.img = image;
                this.snapshot();
            };
            image.src = url;
        },
        snapshot() {
            const canvas = this.$refs.canvas;
            this.history.push(canvas.toDataURL('image/png'));
            if (this.history.length > 25) this.history.shift();
        },
        undo() {
            if (this.history.length <= 1) return;
            this.history.pop();
            const prev = this.history[this.history.length - 1];
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            const im = new Image();
            im.onload = () => { ctx.clearRect(0, 0, canvas.width, canvas.height); ctx.drawImage(im, 0, 0); };
            im.src = prev;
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
            } else if (this.tool === 'blur') {
                const rx = Math.min(this.startX, x);
                const ry = Math.min(this.startY, y);
                const rw = Math.max(8, Math.abs(x - this.startX));
                const rh = Math.max(8, Math.abs(y - this.startY));
                ctx.save();
                ctx.filter = 'blur(8px)';
                ctx.drawImage(canvas, rx, ry, rw, rh, rx, ry, rw, rh);
                ctx.restore();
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
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70">
    <div class="w-full max-w-4xl bv-card p-4 space-y-3 max-h-[92vh] flex flex-col">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-bv-border pb-2.5">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="font-semibold text-bv-text mr-2">Annotate Screenshot</span>
                @foreach(['arrow' => 'Arrow', 'rect' => 'Rectangle', 'highlight' => 'Highlight', 'text' => 'Text', 'blur' => 'Blur PII'] as $tKey => $tLabel)
                    <button type="button" @click="tool = '{{ $tKey }}'"
                            :class="tool === '{{ $tKey }}' ? 'bg-bv-accent text-white' : 'bg-bv-elevated text-bv-text'"
                            class="px-2.5 py-1 rounded font-medium">{{ $tLabel }}</button>
                @endforeach
                <input type="color" x-model="color" class="w-7 h-7 rounded border border-bv-border cursor-pointer ml-1" title="Color">
                <button type="button" @click="undo()" class="bv-btn-secondary py-1 ml-1">Undo</button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="save()" class="bv-btn-primary">Save Annotated Copy</button>
                <button type="button" @click="open = false" class="bv-btn-secondary">Cancel</button>
            </div>
        </div>
        <div class="flex-1 overflow-auto flex items-center justify-center bg-zinc-950/80 rounded-lg p-2">
            <canvas x-ref="canvas"
                    @mousedown="down($event)"
                    @mousemove="move($event)"
                    @mouseup="up($event)"
                    class="max-w-full cursor-crosshair rounded shadow"></canvas>
        </div>
    </div>
</div>
