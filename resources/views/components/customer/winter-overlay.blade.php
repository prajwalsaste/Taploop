@props([
    'active' => false,
    'isPreview' => false,
])

<div
    x-data="{
        active: @js((bool) $active),
        reduced: window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        rafId: null,
        flakes: [],
        startSnow() {
            if (this.reduced || !this.active) return;
            const canvas = this.$refs.snowCanvas;
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;
            const resize = () => {
                const host = canvas.parentElement;
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                const w = host ? host.clientWidth : window.innerWidth;
                const h = host ? host.clientHeight : window.innerHeight;
                canvas.width = Math.max(1, Math.floor(w * dpr));
                canvas.height = Math.max(1, Math.floor(h * dpr));
                canvas.style.width = w + 'px';
                canvas.style.height = h + 'px';
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                return { w, h };
            };
            let dims = resize();
            this._onResize = () => { dims = resize(); };
            window.addEventListener('resize', this._onResize, { passive: true });

            const count = dims.w < 460 ? 28 : 40;
            this.flakes = Array.from({ length: count }, (_, i) => ({
                x: Math.random() * dims.w,
                y: Math.random() * dims.h,
                r: 1.3 + (i % 4) * 0.75,
                vy: 0.35 + (i % 5) * 0.16,
                vx: (Math.random() - 0.5) * 0.25,
                alpha: 0.38 + (i % 3) * 0.18,
                tint: i % 2 === 0 ? '255,255,255' : '191,219,254',
            }));

            const tick = () => {
                if (!this.active || document.hidden || this.reduced) {
                    this.rafId = null;
                    ctx.clearRect(0, 0, dims.w, dims.h);
                    return;
                }
                ctx.clearRect(0, 0, dims.w, dims.h);
                for (const f of this.flakes) {
                    f.y += f.vy;
                    f.x += f.vx + Math.sin(f.y * 0.015) * 0.18;
                    if (f.y > dims.h + 6) { f.y = -6; f.x = Math.random() * dims.w; }
                    if (f.x > dims.w + 6) f.x = -6;
                    if (f.x < -6) f.x = dims.w + 6;
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                    ctx.fillStyle = `rgba(${f.tint}, ${f.alpha})`;
                    ctx.fill();
                }
                this.rafId = requestAnimationFrame(tick);
            };
            if (!this.rafId) this.rafId = requestAnimationFrame(tick);
        },
        stopSnow() {
            if (this.rafId) { cancelAnimationFrame(this.rafId); this.rafId = null; }
            const canvas = this.$refs.snowCanvas;
            if (canvas) {
                const ctx = canvas.getContext('2d');
                ctx && ctx.clearRect(0, 0, canvas.width, canvas.height);
            }
            if (this._onResize) {
                window.removeEventListener('resize', this._onResize);
                this._onResize = null;
            }
        }
    }"
    x-init="if (isPreview && typeof winterTheme !== 'undefined') active = Boolean(winterTheme); if (active) startSnow();"
    @if ($isPreview)
        x-effect="if (typeof winterTheme !== 'undefined') { const next = Boolean(winterTheme); if (next !== active) { active = next; next ? startSnow() : stopSnow(); } }"
    @endif
    @visibilitychange.window="if (document.hidden) { stopSnow(); } else if (active) { startSnow(); }"
    x-show="active"
    x-cloak
    aria-hidden="true"
    class="pointer-events-none {{ $isPreview ? 'absolute inset-0 z-10' : 'fixed inset-0 z-10' }} overflow-hidden"
>
    <div class="h-24 w-full" style="background: linear-gradient(180deg, rgba(219, 234, 254, 0.28) 0%, rgba(219, 234, 254, 0) 100%);"></div>
    <canvas x-ref="snowCanvas" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>
</div>
