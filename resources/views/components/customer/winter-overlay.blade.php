@props([
    'active' => false,
    'isPreview' => false,
])

<div
    x-data="{
        active: @js((bool) $active),
        isPreview: @js((bool) $isPreview),
        reduced: window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)').matches : false,
        rafId: null,
        lastTs: 0,
        flakes: [],
        _onResize: null,
        _mq: null,
        _onMq: null,
        init() {
            if (this.isPreview && typeof winterTheme !== 'undefined') {
                this.active = Boolean(winterTheme);
            }
            if (window.matchMedia) {
                this._mq = window.matchMedia('(prefers-reduced-motion: reduce)');
                this._onMq = (e) => {
                    this.reduced = Boolean(e.matches);
                    if (this.reduced) {
                        this.stopSnow();
                    } else if (this.active) {
                        this.startSnow();
                    }
                };
                if (this._mq.addEventListener) {
                    this._mq.addEventListener('change', this._onMq);
                }
            }
            if (this.active && !this.reduced) {
                this.$nextTick(() => this.startSnow());
            }
        },
        destroy() {
            this.stopSnow();
            if (this._mq && this._onMq && this._mq.removeEventListener) {
                this._mq.removeEventListener('change', this._onMq);
            }
        },
        drawCrystal(ctx, x, y, r, rot, color) {
            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(rot);
            ctx.strokeStyle = color;
            ctx.lineWidth = Math.max(1.1, r * 0.24);
            ctx.lineCap = 'round';
            for (let a = 0; a < 3; a++) {
                ctx.beginPath();
                ctx.moveTo(-r, 0);
                ctx.lineTo(r, 0);
                ctx.stroke();
                ctx.rotate(Math.PI / 3);
            }
            ctx.beginPath();
            ctx.arc(0, 0, Math.max(0.9, r * 0.22), 0, Math.PI * 2);
            ctx.fillStyle = color;
            ctx.fill();
            ctx.restore();
        },
        startSnow() {
            if (this.reduced || !this.active || this.rafId) return;
            const canvas = this.$refs.snowCanvas;
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            const host = canvas.parentElement;
            const measure = () => {
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                const w = Math.max(1, host ? host.clientWidth : window.innerWidth);
                const h = Math.max(1, host ? host.clientHeight : window.innerHeight);
                canvas.width = Math.max(1, Math.floor(w * dpr));
                canvas.height = Math.max(1, Math.floor(h * dpr));
                canvas.style.width = w + 'px';
                canvas.style.height = h + 'px';
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                return { w, h };
            };

            let dims = measure();
            if (!this._onResize) {
                this._onResize = () => { dims = measure(); };
                window.addEventListener('resize', this._onResize, { passive: true });
            }

            if (this.flakes.length === 0) {
                const count = dims.w < 480 ? 26 : 38;
                this.flakes = Array.from({ length: count }, (_, i) => {
                    const crystal = i % 2 === 0;
                    return {
                        x: Math.random() * dims.w,
                        y: Math.random() * dims.h,
                        r: crystal ? (3.6 + (i % 4) * 0.65) : (2.1 + (i % 3) * 0.65),
                        vy: 28 + (i % 6) * 6.5,
                        vx: (Math.random() - 0.5) * 10,
                        swayAmp: 10 + (i % 4) * 4,
                        swayFreq: 0.7 + (i % 5) * 0.22,
                        phase: Math.random() * Math.PI * 2,
                        rot: Math.random() * Math.PI,
                        rotSpeed: ((i % 2 === 0) ? 1 : -1) * (0.25 + (i % 3) * 0.14),
                        crystal,
                        alphaDark: crystal ? (0.82 + (i % 3) * 0.05) : (0.68 + (i % 3) * 0.07),
                        alphaLight: crystal ? (0.60 + (i % 3) * 0.06) : (0.50 + (i % 3) * 0.07),
                        blueVariant: i % 3,
                    };
                });
            }

            const coverContainer = this.isPreview
                ? canvas.closest('[data-theme]')
                : document;

            this.lastTs = performance.now();
            const tick = (now) => {
                if (!this.active || document.hidden || this.reduced) {
                    this.rafId = null;
                    ctx.clearRect(0, 0, dims.w, dims.h);
                    return;
                }

                const dt = Math.min(0.05, Math.max(0.008, (now - this.lastTs) / 1000));
                this.lastTs = now;
                const elapsed = now * 0.001;

                const coverEl = coverContainer ? coverContainer.querySelector('[data-tl-winter-cover]') : null;
                let coverBottom = 0;
                if (coverEl && coverEl.offsetParent !== null) {
                    const hostRect = host ? host.getBoundingClientRect() : { top: 0 };
                    coverBottom = Math.max(0, coverEl.getBoundingClientRect().bottom - hostRect.top);
                }

                ctx.clearRect(0, 0, dims.w, dims.h);

                for (const f of this.flakes) {
                    f.y += f.vy * dt;
                    f.x += (f.vx + Math.sin(elapsed * f.swayFreq + f.phase) * f.swayAmp) * dt;
                    f.rot += f.rotSpeed * dt;

                    if (f.y > dims.h + 10) {
                        f.y = -10;
                        f.x = Math.random() * dims.w;
                    }
                    if (f.x > dims.w + 10) f.x = -10;
                    if (f.x < -10) f.x = dims.w + 10;

                    const overDarkCover = f.y < coverBottom;
                    const color = overDarkCover
                        ? `rgba(255, 255, 255, ${f.alphaDark})`
                        : (f.blueVariant === 0
                            ? `rgba(59, 130, 246, ${f.alphaLight})`
                            : (f.blueVariant === 1
                                ? `rgba(56, 189, 248, ${f.alphaLight})`
                                : `rgba(96, 165, 250, ${f.alphaLight})`));

                    if (f.crystal) {
                        this.drawCrystal(ctx, f.x, f.y, f.r, f.rot, color);
                    } else {
                        ctx.beginPath();
                        ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                        ctx.fillStyle = color;
                        ctx.fill();
                    }
                }

                this.rafId = requestAnimationFrame(tick);
            };

            this.rafId = requestAnimationFrame(tick);
        },
        stopSnow() {
            if (this.rafId) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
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
    @if ($isPreview)
        x-effect="if (typeof winterTheme !== 'undefined') { const next = Boolean(winterTheme); if (next !== active) { active = next; next ? startSnow() : stopSnow(); } }"
    @endif
    @visibilitychange.window="if (document.hidden) { stopSnow(); } else if (active && !reduced) { startSnow(); }"
    x-show="active"
    x-cloak
    data-winter-active="{{ $active ? '1' : '0' }}"
    aria-hidden="true"
    class="pointer-events-none {{ $isPreview ? 'absolute inset-0 z-30' : 'fixed inset-0 z-30' }} select-none overflow-hidden"
>
    <canvas x-ref="snowCanvas" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>
</div>