// ─── The halftone sphere on the start page ───────────────────────────────────
// Curio's dot, drawn as a lit sphere out of smaller dots. The light follows the pointer.

const FRAME_MS = 40;
const LIGHT_DEPTH = 0.72;
const LIGHT_EASING = 0.08;
const RESTING_LIGHT = { x: -0.5, y: -0.6 };
const NARROW_VIEWPORT = 760;

class Sphere {
    constructor(canvas) {
        this.canvas = canvas;
        this.context = canvas.getContext('2d');
        this.phase = 0;
        this.lastFrame = 0;
        this.light = { ...RESTING_LIGHT };
        this.pointer = null;

        const styles = getComputedStyle(canvas);
        this.dotColor = styles.color;
        this.rippleColor = styles.getPropertyValue('--color-deep');

        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.reducedMotion.addEventListener('change', () => this.start());
        window.addEventListener('pointermove', (event) => this.aimAt(event), { passive: true });
        new ResizeObserver(() => this.draw()).observe(canvas);

        this.start();
    }

    start() {
        cancelAnimationFrame(this.frame);

        if (this.reducedMotion.matches) {
            this.draw();
        } else {
            this.frame = requestAnimationFrame((now) => this.tick(now));
        }
    }

    tick(now) {
        this.frame = requestAnimationFrame((next) => this.tick(next));

        const elapsed = now - this.lastFrame;

        if (elapsed < FRAME_MS) { return; }

        this.lastFrame = now;
        this.phase += Math.min(0.06, elapsed / 1000) * 0.4;
        this.moveLight();
        this.draw();
    }

    aimAt({ clientX, clientY }) {
        const bounds = this.canvas.getBoundingClientRect();
        const { x, y, radius } = this.placement();
        const dx = (clientX - bounds.left - x) / radius;
        const dy = (clientY - bounds.top - y) / radius;
        const distance = Math.max(1, Math.hypot(dx, dy));

        this.pointer = { x: dx / distance, y: dy / distance };
    }

    moveLight() {
        const target = this.pointer ?? {
            x: RESTING_LIGHT.x + 0.25 * Math.sin(this.phase * 0.6),
            y: RESTING_LIGHT.y,
        };

        this.light.x += (target.x - this.light.x) * LIGHT_EASING;
        this.light.y += (target.y - this.light.y) * LIGHT_EASING;
    }

    placement() {
        const { clientWidth: width, clientHeight: height } = this.canvas;

        return width < NARROW_VIEWPORT
            ? { x: width * 0.72, y: 245, radius: Math.min(width * 0.32, 130) }
            : { x: width * 0.77, y: height * 0.38, radius: Math.min(width * 0.16, height * 0.25) };
    }

    resize() {
        const { canvas, context } = this;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const width = Math.round(canvas.clientWidth * ratio);
        const height = Math.round(canvas.clientHeight * ratio);

        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }

        context.setTransform(ratio, 0, 0, ratio, 0, 0);
    }

    draw() {
        const { clientWidth: width, clientHeight: height } = this.canvas;

        if (!width || !height) { return; }

        this.resize();

        const center = this.placement();
        const radius = center.radius * (1 + 0.02 * Math.sin(this.phase * 1.4));
        const gap = width < 500 ? 10 : 13;
        const rowHeight = gap * 0.866;
        const lightLength = Math.hypot(this.light.x, this.light.y, LIGHT_DEPTH);
        const light = {
            x: this.light.x / lightLength,
            y: this.light.y / lightLength,
            z: LIGHT_DEPTH / lightLength,
        };
        const dots = new Path2D();
        const ripples = new Path2D();

        for (let row = 0, y = gap / 2; y < height; row++, y += rowHeight) {
            for (let x = row % 2 ? gap : gap / 2; x < width; x += gap) {
                const dx = (x - center.x) / radius;
                const dy = (y - center.y) / radius;
                const distance = Math.hypot(dx, dy);

                if (distance < 1) {
                    const dz = Math.sqrt(1 - distance * distance);
                    const brightness = Math.max(0, dx * light.x + dy * light.y + dz * light.z);
                    const size = gap * 0.55 * (0.14 + 0.86 * brightness);

                    dots.moveTo(x + size, y);
                    dots.arc(x, y, size, 0, 2 * Math.PI);
                } else {
                    const outside = (distance - 1) * radius;
                    const fade = Math.max(0, 1 - outside / (center.radius * 2.4));
                    const size = fade * 1.5 * Math.max(0, Math.sin(outside / 24 - this.phase * 2));

                    if (size >= 0.25) {
                        ripples.rect(x - size, y - size, size * 2, size * 2);
                    }
                }
            }
        }

        this.context.clearRect(0, 0, width, height);
        this.context.fillStyle = this.rippleColor;
        this.context.fill(ripples);
        this.context.fillStyle = this.dotColor;
        this.context.fill(dots);
    }
}

document.querySelectorAll('canvas[data-sphere]').forEach((canvas) => new Sphere(canvas));
