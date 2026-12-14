/* "Woven fabric" — a Three.js backdrop for hero bands.
   A grid of thread points and warp lines ripples like cloth, coloured along the
   Tetra logo gradient (navy → magenta → red), and bends toward the pointer.

   Cost control: three.js is only downloaded once a [data-fabric] host scrolls
   into view, each scene stops rendering while off-screen or in a hidden tab,
   and nothing runs at all for reduced-motion visitors or without WebGL. */

const hosts = [...document.querySelectorAll('[data-fabric]')];
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function webglAvailable() {
    try {
        const c = document.createElement('canvas');
        return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
    } catch (e) {
        return false;
    }
}

const VERTEX = /* glsl */`
    uniform float uTime;
    uniform vec2 uMouse;
    uniform float uPointSize;
    uniform float uAmp;
    varying float vMix;
    varying float vLift;
    void main() {
        vec3 p = position;
        float wave = sin(p.x * 0.28 + uTime * 0.9) * 0.9
                   + cos(p.z * 0.45 + uTime * 0.6) * 0.55
                   + sin((p.x + p.z) * 0.18 + uTime * 0.4) * 0.6;
        float d = distance(p.xz, uMouse);
        float ripple = exp(-d * 0.22) * sin(d * 1.1 - uTime * 3.0) * 1.1;
        p.y += (wave + ripple) * uAmp;
        vLift = clamp((p.y + 2.0) / 4.0, 0.0, 1.0);
        vMix = (position.x + 24.0) / 48.0;
        vec4 mv = modelViewMatrix * vec4(p, 1.0);
        gl_PointSize = uPointSize * (10.0 / -mv.z);
        gl_Position = projectionMatrix * mv;
    }
`;

const FRAGMENT = (isPoint) => /* glsl */`
    uniform vec3 uA;
    uniform vec3 uB;
    uniform vec3 uC;
    uniform float uAlpha;
    varying float vMix;
    varying float vLift;
    void main() {
        ${isPoint ? 'vec2 q = gl_PointCoord - 0.5; float r = length(q); if (r > 0.5) discard; float soft = smoothstep(0.5, 0.0, r);' : 'float soft = 1.0;'}
        vec3 col = vMix < 0.55 ? mix(uA, uB, vMix / 0.55) : mix(uB, uC, (vMix - 0.55) / 0.45);
        col += vLift * 0.25;
        gl_FragColor = vec4(col, soft * uAlpha * (0.45 + vLift * 0.75));
    }
`;

function createScene(THREE, host) {
    const isHero = host.dataset.fabric === 'hero';
    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: false, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
    renderer.setClearColor(0x000000, 0);
    host.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(48, 1, 0.1, 100);
    camera.position.set(0, isHero ? 7 : 6, isHero ? 15 : 13);
    camera.lookAt(0, 0, -2);

    const cols = isHero ? 120 : 90;
    const rows = isHero ? 48 : 34;
    const width = 48;
    const depth = 26;
    const positions = new Float32Array(cols * rows * 3);
    let i = 0;
    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            positions[i++] = (c / (cols - 1) - 0.5) * width;
            positions[i++] = 0;
            positions[i++] = (r / (rows - 1) - 0.5) * depth - 4;
        }
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));

    // warp threads: every 3rd row joined end to end
    const lineIdx = [];
    for (let r = 0; r < rows; r += 3) {
        for (let c = 0; c < cols - 1; c++) lineIdx.push(r * cols + c, r * cols + c + 1);
    }
    const lineGeometry = geometry.clone();
    lineGeometry.setIndex(lineIdx);

    const uniforms = {
        uTime: { value: 0 },
        uMouse: { value: new THREE.Vector2(999, 999) },
        uPointSize: { value: isHero ? 5.5 : 4.5 },
        uAmp: { value: isHero ? 1.0 : 0.8 },
        uA: { value: new THREE.Color('#5b6ee0') },   // lifted navy, visible on dark
        uB: { value: new THREE.Color('#d64fae') },   // magenta
        uC: { value: new THREE.Color('#ff5a5f') },   // red
        uAlpha: { value: isHero ? 0.85 : 0.7 },
    };
    const common = { vertexShader: VERTEX, transparent: true, depthWrite: false, blending: THREE.AdditiveBlending };
    const points = new THREE.Points(geometry, new THREE.ShaderMaterial({ ...common, uniforms, fragmentShader: FRAGMENT(true) }));
    const lineUniforms = { ...uniforms, uAlpha: { value: isHero ? 0.22 : 0.18 } };
    const lines = new THREE.LineSegments(lineGeometry, new THREE.ShaderMaterial({ ...common, uniforms: lineUniforms, fragmentShader: FRAGMENT(false) }));
    scene.add(lines, points);

    // pointer → point on the cloth plane (y = 0)
    const target = new THREE.Vector2(999, 999);
    const ray = new THREE.Raycaster();
    const plane = new THREE.Plane(new THREE.Vector3(0, 1, 0), 0);
    const hit = new THREE.Vector3();
    const ndc = new THREE.Vector2();
    const onPointer = (e) => {
        const rect = host.getBoundingClientRect();
        if (e.clientY < rect.top || e.clientY > rect.bottom) return;
        ndc.set(((e.clientX - rect.left) / rect.width) * 2 - 1, -((e.clientY - rect.top) / rect.height) * 2 + 1);
        ray.setFromCamera(ndc, camera);
        if (ray.ray.intersectPlane(plane, hit)) target.set(hit.x, hit.z);
    };
    window.addEventListener('pointermove', onPointer, { passive: true });

    const resize = () => {
        const w = host.clientWidth || 1;
        const h = host.clientHeight || 1;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    };
    new ResizeObserver(resize).observe(host);
    resize();

    let visible = false;
    let raf = 0;
    const clock = new THREE.Clock();
    const loop = () => {
        raf = 0;
        if (!visible || document.hidden) return;
        const t = clock.getElapsedTime();
        uniforms.uTime.value = t;
        lineUniforms.uTime.value = t;
        uniforms.uMouse.value.lerp(target, 0.06);
        points.rotation.y = Math.sin(t * 0.05) * 0.06;
        lines.rotation.y = points.rotation.y;
        renderer.render(scene, camera);
        raf = requestAnimationFrame(loop);
    };
    const start = () => { if (!raf) raf = requestAnimationFrame(loop); };

    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (visible) start();
    }).observe(host);
    document.addEventListener('visibilitychange', start);

    renderer.render(scene, camera);
    requestAnimationFrame(() => host.classList.add('is-ready'));
}

if (hosts.length && !reduceMotion && webglAvailable()) {
    let threePromise = null;
    const boot = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            boot.unobserve(entry.target);
            threePromise ||= import('https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js');
            threePromise
                .then((THREE) => createScene(THREE, entry.target))
                .catch(() => { /* CDN blocked or WebGL lost: the gradient hero stands on its own */ });
        });
    }, { rootMargin: '200px' });
    hosts.forEach((host) => boot.observe(host));
}
