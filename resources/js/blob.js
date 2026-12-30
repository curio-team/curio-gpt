// ─── The halftone shape on the start page ────────────────────────────────────
// Curio's dot, drawn as a lit sphere out of smaller dots. The light follows the pointer.
// Left alone it loosens into a blob now and then; a click morphs it into a robot,
// then a code symbol, then back into the blob.

const FRAME_MS = 40;
const LIGHT_DEPTH = 0.72;
const LIGHT_EASING = 0.08;
const RESTING_LIGHT = { x: -0.5, y: -0.6 };
const NARROW_VIEWPORT = 760;
const WOBBLE_SECONDS = 14;
const MORPH_SECONDS = 1.4;
const HOLE_SHIFT = 1.2;
const HOLE_STEEPNESS = 4;
const INTERACTIVE = 'a, button, input, textarea, select, summary, label, [role="button"]';

// ─── Distance fields: negative inside, positive outside, in sphere radii ─────

const circle = (x, y, centerX, centerY, radius) => Math.hypot(x - centerX, y - centerY) - radius;

const roundedBox = (x, y, centerX, centerY, halfWidth, halfHeight, corner) => {
    const qx = Math.abs(x - centerX) - halfWidth + corner;
    const qy = Math.abs(y - centerY) - halfHeight + corner;

    return Math.hypot(Math.max(qx, 0), Math.max(qy, 0)) + Math.min(Math.max(qx, qy), 0) - corner;
};

const capsule = (x, y, fromX, fromY, toX, toY, radius) => {
    const px = x - fromX;
    const py = y - fromY;
    const bx = toX - fromX;
    const by = toY - fromY;
    const along = Math.min(1, Math.max(0, (px * bx + py * by) / (bx * bx + by * by)));

    return Math.hypot(px - bx * along, py - by * along) - radius;
};

const smoothMin = (a, b, blend) => {
    const overlap = Math.max(blend - Math.abs(a - b), 0) / blend;

    return Math.min(a, b) - overlap * overlap * blend * 0.25;
};

const smoothStep = (value) => value * value * (3 - 2 * value);

// ─── The shapes ──────────────────────────────────────────────────────────────
// `pose` runs once per frame, `solid` and `holes` once per dot. `bevel` is how far
// in from the edge the surface keeps curving: 1 is a full dome, less is a flat top.

const LOBES = [
    { speed: 0.5, offset: 0.4 },
    { speed: -0.37, offset: 2.1 },
    { speed: 0.61, offset: 3.9 },
    { speed: -0.23, offset: 5.3 },
];

const blob = {
    bevel: 1,

    pose({ time, wobble, reach }) {
        const lobes = LOBES.map(({ speed, offset }, index) => {
            const angle = time * speed + offset;
            const distance = wobble * (0.5 + 0.12 * Math.sin(time * 0.7 + index * 1.9));

            return { x: Math.cos(angle) * distance, y: Math.sin(angle) * distance, radius: 0.5 - 0.08 * wobble };
        });

        // One more lobe that leans towards the pointer.
        lobes.push({ x: reach.x, y: reach.y, radius: 0.42 });

        return { core: 1 - 0.28 * wobble, lobes };
    },

    solid(x, y, { core, lobes }) {
        let distance = Math.hypot(x, y) - core;

        for (const lobe of lobes) {
            distance = smoothMin(distance, circle(x, y, lobe.x, lobe.y, lobe.radius), 0.3);
        }

        return distance;
    },
};

const robot = {
    bevel: 0.3,

    pose({ time, gaze }) {
        const tilt = 0.07 * Math.sin(time * 1.1);
        const sinceBlink = time % 4.2;

        return {
            cos: Math.cos(tilt),
            sin: Math.sin(tilt),
            lookX: gaze.x * 0.07,
            lookY: gaze.y * 0.06,
            lid: 1 - 0.92 * Math.max(0, 1 - Math.abs(sinceBlink - 0.12) / 0.12),
            bulb: 0.14 + 0.02 * Math.sin(time * 3),
        };
    },

    solid(x, y, pose) {
        const rx = x * pose.cos + y * pose.sin;
        const ry = y * pose.cos - x * pose.sin;
        const head = roundedBox(rx, ry, 0, 0.16, 0.76, 0.58, 0.24);
        const ears = roundedBox(Math.abs(rx), ry, 0.86, 0.16, 0.1, 0.2, 0.08);
        const stalk = capsule(rx, ry, 0, -0.42, 0, -0.84, 0.06);
        const bulb = circle(rx, ry, 0, -0.9, pose.bulb);

        return Math.min(smoothMin(head, ears, 0.08), smoothMin(stalk, bulb, 0.06));
    },

    holes(x, y, pose) {
        const rx = x * pose.cos + y * pose.sin;
        const ry = y * pose.cos - x * pose.sin;
        const eyes = Math.hypot(Math.abs(rx - pose.lookX) - 0.32, (ry - 0.06 - pose.lookY) / pose.lid) - 0.17;
        const smile = capsule(rx, ry + 1.2 * rx * rx, -0.26, 0.5, 0.26, 0.5, 0.065);

        return Math.min(eyes, smile);
    },
};

const code = {
    bevel: 0.15,

    pose({ time }) {
        return { spread: 0.03 * Math.sin(time * 1.8) };
    },

    solid(x, y, { spread }) {
        const mirrored = Math.abs(x) - spread;
        const chevron = Math.min(
            capsule(mirrored, y, 0.56, -0.5, 1.04, 0, 0.15),
            capsule(mirrored, y, 0.56, 0.5, 1.04, 0, 0.15),
        );

        return Math.min(chevron, capsule(x, y, 0.19, -0.72, -0.19, 0.72, 0.15));
    },
};

const SHAPES = [blob, robot, code];

class HalftoneBlob {
    constructor(canvas) {
        this.canvas = canvas;
        this.context = canvas.getContext('2d');
        this.phase = 0;
        this.time = 0;
        this.lastFrame = 0;
        this.light = { ...RESTING_LIGHT };
        this.pointer = null;
        this.hover = null;
        this.reach = { x: 0, y: 0 };
        this.gaze = { x: 0, y: 0 };
        this.shape = 0;
        this.transition = null;
        this.excitement = 0;
        this.field = null;

        const styles = getComputedStyle(canvas);
        this.dotColor = styles.color;
        this.rippleColor = styles.getPropertyValue('--color-deep');

        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.reducedMotion.addEventListener('change', () => this.start());
        window.addEventListener('pointermove', (event) => this.aimAt(event), { passive: true });
        window.addEventListener('click', (event) => this.press(event));
        new ResizeObserver(() => this.draw()).observe(canvas);

        this.start();
    }

    start() {
        cancelAnimationFrame(this.frame);

        if (this.reducedMotion.matches) {
            this.transition = null;
            this.draw();
        } else {
            this.frame = requestAnimationFrame((now) => this.tick(now));
        }
    }

    tick(now) {
        this.frame = requestAnimationFrame((next) => this.tick(next));

        const elapsed = now - this.lastFrame;

        // A morph runs at the full frame rate, the idle shape at a calmer one.
        if (!this.transition && elapsed < FRAME_MS) { return; }

        this.lastFrame = now;

        const seconds = Math.min(0.06, elapsed / 1000);

        this.phase += seconds * 0.4;
        this.time += seconds;
        this.excitement *= Math.exp(-seconds / 3);
        this.advance(seconds);
        this.moveLight(seconds);
        this.draw();
    }

    advance(seconds) {
        if (!this.transition) { return; }

        this.transition.progress += seconds / MORPH_SECONDS;

        if (this.transition.progress >= 1) {
            this.shape = this.transition.to;
            this.transition = null;
        }
    }

    /** Pointer position relative to the shape, in sphere radii. */
    locate({ clientX, clientY }) {
        const bounds = this.canvas.getBoundingClientRect();
        const { x, y, radius } = this.placement();

        return { x: (clientX - bounds.left - x) / radius, y: (clientY - bounds.top - y) / radius };
    }

    touches(event) {
        if (!this.field || event.target.closest?.(INTERACTIVE)) { return false; }

        const { x, y } = this.locate(event);

        this.measure(x, y);

        return this.solidDistance < 0.08;
    }

    aimAt(event) {
        const { x, y } = this.locate(event);
        const distance = Math.max(1, Math.hypot(x, y));

        this.hover = { x, y };
        this.pointer = { x: x / distance, y: y / distance };
        document.body.style.cursor = this.touches(event) ? 'pointer' : '';
    }

    press(event) {
        if (this.transition || !this.touches(event)) { return; }

        const next = (this.shape + 1) % SHAPES.length;

        if (SHAPES[next] === blob) {
            this.excitement = 1;
        }

        if (this.reducedMotion.matches) {
            this.shape = next;
            this.draw();
        } else {
            this.transition = { to: next, progress: 0 };
        }
    }

    moveLight(seconds) {
        const easing = 1 - Math.pow(1 - LIGHT_EASING, seconds / (FRAME_MS / 1000));
        const target = this.pointer ?? {
            x: RESTING_LIGHT.x + 0.25 * Math.sin(this.phase * 0.6),
            y: RESTING_LIGHT.y,
        };

        this.light.x += (target.x - this.light.x) * easing;
        this.light.y += (target.y - this.light.y) * easing;

        // The blob leans towards a nearby pointer; the robot's eyes follow it anywhere.
        const hover = this.hover ?? { x: 0, y: 0 };
        const distance = Math.hypot(hover.x, hover.y) || 1;
        const pull = Math.min(distance, 0.78) * Math.max(0, Math.min(1, 1 - (distance - 1) / 1.2)) / distance;
        const look = Math.min(1, distance / 2) / distance;

        this.reach.x += (hover.x * pull - this.reach.x) * easing;
        this.reach.y += (hover.y * pull - this.reach.y) * easing;
        this.gaze.x += (hover.x * look - this.gaze.x) * easing * 2;
        this.gaze.y += (hover.y * look - this.gaze.y) * easing * 2;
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

    /**
     * Works out this frame's shape: which distance fields to blend and how far,
     * plus the squash, spin, swirl and shockwave that carry a morph.
     */
    compose() {
        const cycle = smoothStep(0.5 - 0.5 * Math.cos((this.time * 2 * Math.PI) / WOBBLE_SECONDS));
        const state = {
            time: this.time,
            wobble: Math.max(cycle, this.excitement),
            reach: this.reach,
            gaze: this.gaze,
        };
        const from = SHAPES[this.shape];
        const field = {
            from,
            fromPose: from.pose(state),
            to: null,
            toPose: null,
            mix: 0,
            bevel: from.bevel,
            turn: 0,
            swirl: 0,
            scale: 1,
            glow: 1,
            wave: -1,
        };

        if (this.transition) {
            const { to, progress } = this.transition;
            const settle = Math.max(0, (progress - 0.15) / 0.85);
            const rebound = Math.max(0, (progress - 0.45) / 0.55);

            field.to = SHAPES[to];
            field.toPose = field.to.pose(state);
            // A spring: it overshoots the new shape a little, then settles into it.
            field.mix = 1 - Math.exp(-6 * settle) * Math.cos(2.5 * Math.PI * settle);
            field.bevel = Math.max(0.05, from.bevel + (field.to.bevel - from.bevel) * field.mix);
            field.turn = 2 * Math.PI * (1 - Math.pow(1 - progress, 3));
            field.swirl = 1.8 * Math.sin(Math.PI * progress);
            field.scale = 1
                - 0.3 * Math.sin(Math.PI * Math.min(1, progress / 0.45))
                + 0.1 * Math.exp(-6 * rebound) * Math.sin(3 * Math.PI * rebound);
            field.glow = 1 + 0.3 * Math.sin(Math.PI * progress);
            field.wave = (progress - 0.35) / 0.65;
        }

        return field;
    }

    /**
     * Depth below the surface at a point given in sphere radii: positive inside
     * the shape. Leaves the distance to the outline, ignoring holes, in `solidDistance`.
     */
    measure(x, y) {
        const { from, fromPose, to, toPose, mix, turn, swirl } = this.field;

        if (to) {
            const angle = turn + swirl * Math.max(0, 1.4 - Math.hypot(x, y));
            const cos = Math.cos(angle);
            const sin = Math.sin(angle);
            const turnedX = x * cos - y * sin;

            y = x * sin + y * cos;
            x = turnedX;
        }

        let solid = from.solid(x, y, fromPose);
        let holes = from.holes ? from.holes(x, y, fromPose) : null;

        if (to) {
            const nextHoles = to.holes ? to.holes(x, y, toPose) : null;

            solid += (to.solid(x, y, toPose) - solid) * mix;

            // A shape without holes borrows the other's, shrunk until they close.
            if (holes !== null || nextHoles !== null) {
                const start = holes ?? nextHoles + HOLE_SHIFT;
                const end = nextHoles ?? holes + HOLE_SHIFT;

                holes = start + (end - start) * mix;
            }
        }

        this.solidDistance = solid;

        // Holes get a much tighter rim than the outline, so the face between them stays flat.
        return Math.min(-solid, (holes ?? Infinity) * HOLE_STEEPNESS);
    }

    draw() {
        const { clientWidth: width, clientHeight: height } = this.canvas;

        if (!width || !height) { return; }

        this.resize();
        this.field = this.compose();

        const { bevel, glow, wave } = this.field;
        const center = this.placement();
        const radius = center.radius * (1 + 0.02 * Math.sin(this.phase * 1.4)) * this.field.scale;
        const gap = width < 500 ? 10 : 13;
        const rowHeight = gap * 0.866;
        const lightLength = Math.hypot(this.light.x, this.light.y, LIGHT_DEPTH);
        const light = {
            x: this.light.x / lightLength,
            y: this.light.y / lightLength,
            z: LIGHT_DEPTH / lightLength,
        };
        const step = 0.02;
        const waveRadius = wave * center.radius * 3;
        const dots = new Path2D();
        const ripples = new Path2D();

        for (let row = 0, y = gap / 2; y < height; row++, y += rowHeight) {
            for (let x = row % 2 ? gap : gap / 2; x < width; x += gap) {
                const dx = (x - center.x) / radius;
                const dy = (y - center.y) / radius;
                const depth = this.measure(dx, dy);
                const outside = this.solidDistance * radius;

                if (depth > 0) {
                    // The surface rises from the outline like a dome, so it leans away from the nearest edge.
                    const slopeX = this.measure(dx + step, dy) - depth;
                    const slopeY = this.measure(dx, dy + step) - depth;
                    const lean = (1 - Math.min(1, depth / bevel)) / (Math.hypot(slopeX, slopeY) || 1);
                    const normalX = -slopeX * lean;
                    const normalY = -slopeY * lean;
                    const normalZ = Math.sqrt(Math.max(0, 1 - normalX * normalX - normalY * normalY));
                    const brightness = Math.max(0, normalX * light.x + normalY * light.y + normalZ * light.z);
                    const edge = Math.min(1, (depth * radius) / (gap * 0.6));
                    const size = Math.min(gap * 0.62, gap * 0.55 * (0.14 + 0.86 * brightness) * edge * glow);

                    if (size >= 0.2) {
                        dots.moveTo(x + size, y);
                        dots.arc(x, y, size, 0, 2 * Math.PI);
                    }
                } else if (outside > 0) {
                    const fade = Math.max(0, 1 - outside / (center.radius * 2.4));
                    const size = fade * 1.5 * Math.max(0, Math.sin(outside / 24 - this.phase * 2));

                    if (size >= 0.25) {
                        ripples.rect(x - size, y - size, size * 2, size * 2);
                    }

                    // The shockwave a morph sends out through the ripples.
                    if (wave > 0) {
                        const burst = 3.2 * (1 - wave) * Math.max(0, 1 - Math.abs(outside - waveRadius) / 42);

                        if (burst >= 0.25) {
                            dots.rect(x - burst, y - burst, burst * 2, burst * 2);
                        }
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

document.querySelectorAll('canvas[data-blob]').forEach((canvas) => new HalftoneBlob(canvas));
