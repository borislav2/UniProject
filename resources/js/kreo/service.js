/*
 * The stories of the service pages („Kreo обяснява услугата“): the same long floor, camera and Kreo as story.js, but every service has its own four stations
 * from scenes.js, one per step of its process. Same interface as createStory: update(t, time, px, py, idle), render, resize, setTheme, dispose, ready.
 */
import {
    ACESFilmicToneMapping, BoxGeometry, DirectionalLight, Group, HemisphereLight, Mesh, MeshBasicMaterial, PCFSoftShadowMap, PMREMGenerator, PerspectiveCamera, PlaneGeometry,
    SRGBColorSpace, Scene, ShadowMaterial, Vector3, WebGLRenderer,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { makeRobot, radialTexture } from './robot.js';
import { lerp, smooth } from './kit.js';
import { SCENES } from './scenes.js';

const GAP = 6.8;
const FOV = 30;
const SCALE = 1.1;
const STILL_TIME = 2.6; // the moment of the loops that the stills show

export function createService({ canvas, width, height, pixelRatio = 1.5, service = '', dark = false, antialias = true, lite = false } = {}) {
    const defs = SCENES[service];
    if (!defs) throw new Error('no scenes for ' + service);

    const renderer = new WebGLRenderer({ canvas, antialias, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(pixelRatio, 1.5));
    renderer.setSize(width, height, false);
    renderer.setClearColor(0x000000, 0);
    renderer.shadowMap.enabled = !lite;
    renderer.shadowMap.type = PCFSoftShadowMap;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.outputColorSpace = SRGBColorSpace;

    const scene = new Scene();
    const pmrem = new PMREMGenerator(renderer);
    const env = pmrem.fromScene(new RoomEnvironment(), 0.04);
    scene.environment = env.texture;
    pmrem.dispose();
    const camera = new PerspectiveCamera(FOV, width / height, 0.1, 80);

    const key = new DirectionalLight('#ffffff', 2.6);
    key.castShadow = !lite;
    key.shadow.mapSize.set(2048, 2048);
    key.shadow.radius = 8;
    Object.assign(key.shadow.camera, { left: -4.5, right: 4.5, top: 4.5, bottom: -4.5, near: 0.5, far: 20 });
    key.shadow.bias = -0.0004;
    const hemi = new HemisphereLight('#ffffff', '#c9cdd3', 0.55);
    const rim = new DirectionalLight('#ffd9cc', 1.2);
    scene.add(key, key.target, hemi, rim);

    const poolTex = radialTexture([[0, 'rgba(255,255,255,1)'], [0.4, 'rgba(255,255,255,.5)'], [0.85, 'rgba(255,255,255,0)']]);
    const pools = defs.map((_, i) => {
        const m = new Mesh(new PlaneGeometry(8, 5.6), new MeshBasicMaterial({ map: poolTex, transparent: true, depthWrite: false, toneMapped: false }));
        m.rotation.x = -Math.PI / 2;
        m.position.set(i * GAP, 0.001, 0);
        scene.add(m);

        return m;
    });
    const catcher = new Mesh(new PlaneGeometry(60, 20), new ShadowMaterial({ opacity: 0.16 }));
    catcher.rotation.x = -Math.PI / 2;
    catcher.position.y = 0.002;
    catcher.receiveShadow = true;
    catcher.visible = !lite;
    catcher.renderOrder = 1;
    const length = GAP * (defs.length - 1) + 8;
    const line = new Mesh(new BoxGeometry(length, 0.004, 0.022), new MeshBasicMaterial({ color: '#FF5A33', toneMapped: false }));
    line.position.set((GAP * (defs.length - 1)) / 2, 0.005, 1.55);
    scene.add(catcher, line);

    // The stations: each builds its props in a group of its own and returns what moves them.
    const stations = defs.map((def, i) => {
        const group = new Group();
        group.position.x = i * GAP;
        scene.add(group);

        return { group, move: def.build(group) };
    });

    const kreo = makeRobot({ body: 'white', mood: 'happy' });
    kreo.scale.setScalar(SCALE);
    scene.add(kreo);
    const { head, eyes, arms, shadow } = kreo.userData;

    // Ink props (racks, frames, blocks, helpers) would melt into the dark page: there they are a lighter slate.
    const inks = [];
    stations.forEach((s) => s.group.traverse((o) => (Array.isArray(o.material) ? o.material : [o.material]).forEach((m) => {
        const hex = m && !m.map && m.color ? m.color.getHexString() : '';
        if (['0c0e12', '15171d', '3a3f49'].includes(hex)) inks.push([m, '#' + hex]);
    })));

    function setTheme(isDark) {
        inks.forEach(([m, hex]) => m.color.set(isDark ? '#414856' : hex));
        pools.forEach((p) => { p.material.color.set(isDark ? '#1B1F27' : '#F7F8F9'); p.material.opacity = isDark ? 0.95 : 0.9; });
        catcher.material.opacity = isDark ? 0.5 : 0.16;
        key.intensity = isDark ? 2.2 : 2.6;
        hemi.intensity = isDark ? 0.45 : 0.55;
        scene.environmentIntensity = isDark ? 0.8 : 1;
        rim.intensity = isDark ? 1.6 : 1.2;
    }
    setTheme(dark);

    const dir = new Vector3();
    const target = new Vector3();
    const look = { x: 0, y: 0 };
    let aspect = width / height;
    const mix = (a, b, k, name, n) => lerp(a[name][n], b[name][n], k);

    function update(t, time = 0, px = 0, py = 0, idle = true) {
        const i = Math.min(defs.length - 2, Math.max(0, Math.floor(t)));
        const f = smooth(t - i);
        const f2 = smooth((t - i - 0.08) / 0.9);
        const a = defs[i];
        const b = defs[i + 1];
        const clock = idle ? time : STILL_TIME;

        const ca = a.cam || {};
        const cb = b.cam || {};
        target.set(lerp(i * GAP + (ca.x ?? 0.1), (i + 1) * GAP + (cb.x ?? 0.1), f), lerp(ca.y ?? 1, cb.y ?? 1, f), 0);
        const tan = Math.tan((FOV * Math.PI) / 360);
        const dist = Math.max(lerp(ca.h ?? 2.6, cb.h ?? 2.6, f) / 2 / tan, (lerp(ca.w ?? 4, cb.w ?? 4, f) * 1.1) / 2 / (tan * aspect));
        dir.set(lerp(ca.side ?? 0.05, cb.side ?? 0.05, f), 0.12, 1).normalize();
        camera.position.copy(target).addScaledVector(dir, dist);
        camera.lookAt(target);
        key.position.set(target.x - 3, 6, 4);
        key.target.position.set(target.x, 0, 0);
        rim.position.set(target.x + 4, 3, -4);

        const hop = idle && f2 > 0 && f2 < 1 ? Math.abs(Math.sin(f2 * Math.PI * 5)) * 0.07 : 0;
        kreo.position.set(lerp(i * GAP + a.kreo[0], (i + 1) * GAP + b.kreo[0], f2), hop + (idle ? Math.sin(time * 1.7) * 0.012 : 0), mix(a, b, f2, 'kreo', 1));
        kreo.rotation.y = mix(a, b, f2, 'kreo', 2);
        // A gesture on top of the pose: a small beat of the arm that shows something.
        const beat = idle ? Math.sin(time * 2.4) * 0.07 : 0;
        arms.l.rotation.x = mix(a, b, f2, 'l', 0) + (a.l[0] < -1 ? beat : 0);
        arms.l.rotation.z = -(0.18 + mix(a, b, f2, 'l', 1));
        arms.r.rotation.x = mix(a, b, f2, 'r', 0) + (a.r[0] < -1 ? beat : 0);
        arms.r.rotation.z = 0.18 + mix(a, b, f2, 'r', 1);
        if (idle) {
            look.x += (px - look.x) * 0.08;
            look.y += (py - look.y) * 0.08;
        }
        head.rotation.set(0.03 - look.y * 0.12, mix(a, b, f2, 'head', 0) + look.x * 0.28, Math.sin(time * 0.9) * 0.02);
        eyes.scale.y = idle && (time % 3.7) < 0.13 ? 0.12 : 1;
        shadow.scale.setScalar(1 - hop * 2.2);
        shadow.material.opacity = 1 - hop * 3;

        stations.forEach((s, n) => {
            const away = Math.abs(t - n);
            s.group.visible = away < 0.98;
            // The props come up while the camera arrives; the first station is already set when the section opens.
            if (s.group.visible) s.move(n === 0 ? 1 : smooth((t - n + 0.6) / 0.6), clock);
        });
    }

    function resize(w, h) {
        aspect = w / h;
        camera.aspect = aspect;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h, false);
    }

    function dispose() {
        scene.traverse((o) => {
            if (o.geometry) o.geometry.dispose();
            const mats = o.material ? (Array.isArray(o.material) ? o.material : [o.material]) : [];
            mats.forEach((m) => { if (m.map) m.map.dispose(); m.dispose(); });
        });
        env.dispose();
        renderer.dispose();
        renderer.forceContextLoss();
    }

    update(0);

    return { update, render: () => renderer.render(scene, camera), resize, setTheme, dispose, ready: Promise.resolve(), renderer };
}
