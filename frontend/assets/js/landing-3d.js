(async function () {
  'use strict';

  const container = document.getElementById('hero-3d');
  if (!container) return;
  if (!window.WebGLRenderingContext) return;

  let THREE;
  try {
    THREE = await import('https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js');
  } catch (error) {
    return;
  }

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
  } catch (error) {
    return;
  }

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 100);
  camera.position.set(0, 0, 6.4);

  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setClearColor(0x000000, 0);
  renderer.domElement.className = 'hero-3d-canvas';
  container.appendChild(renderer.domElement);

  const group = new THREE.Group();
  scene.add(group);

  const coreGeometry = new THREE.IcosahedronGeometry(1.75, 1);
  const core = new THREE.LineSegments(
    new THREE.WireframeGeometry(coreGeometry),
    new THREE.LineBasicMaterial({ color: 0x5eead4, transparent: true, opacity: 0.5 })
  );
  group.add(core);

  const pointSource = new THREE.IcosahedronGeometry(1.75, 2);
  const pointGeometry = new THREE.BufferGeometry();
  pointGeometry.setAttribute('position', pointSource.attributes.position);
  const points = new THREE.Points(
    pointGeometry,
    new THREE.PointsMaterial({ color: 0x9ff2e4, size: 0.045, transparent: true, opacity: 0.9, sizeAttenuation: true })
  );
  group.add(points);

  const outer = new THREE.LineSegments(
    new THREE.WireframeGeometry(new THREE.SphereGeometry(2.45, 24, 18)),
    new THREE.LineBasicMaterial({ color: 0x60a5fa, transparent: true, opacity: 0.12 })
  );
  group.add(outer);

  const ringMaterial = new THREE.MeshBasicMaterial({ color: 0x5eead4, transparent: true, opacity: 0.34 });
  const ring1 = new THREE.Mesh(new THREE.TorusGeometry(2.15, 0.012, 8, 180), ringMaterial);
  group.add(ring1);
  const ring2 = new THREE.Mesh(new THREE.TorusGeometry(1.78, 0.01, 8, 160), ringMaterial.clone());
  ring2.material.opacity = 0.22;
  group.add(ring2);

  const nodeGeometry = new THREE.SphereGeometry(0.055, 12, 12);
  const nodeMaterial = new THREE.MeshBasicMaterial({ color: 0x7dd3fc });
  const orbitCount = 8;
  for (let i = 0; i < orbitCount; i += 1) {
    const angle = (i / orbitCount) * Math.PI * 2;
    const node = new THREE.Mesh(nodeGeometry, nodeMaterial);
    node.position.set(Math.cos(angle) * 2.15, Math.sin(angle * 1.7) * 0.55, Math.sin(angle) * 2.15);
    group.add(node);
  }

  function resize() {
    const width = container.clientWidth || 520;
    const height = container.clientHeight || 420;
    renderer.setSize(width, height, false);
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
  }
  resize();
  if ('ResizeObserver' in window) {
    new ResizeObserver(resize).observe(container);
  } else {
    window.addEventListener('resize', resize);
  }

  const pointer = { x: 0, y: 0 };
  container.addEventListener('pointermove', function (event) {
    const rect = container.getBoundingClientRect();
    pointer.x = (event.clientX - rect.left) / rect.width - 0.5;
    pointer.y = (event.clientY - rect.top) / rect.height - 0.5;
  });
  container.addEventListener('pointerleave', function () {
    pointer.x = 0;
    pointer.y = 0;
  });

  const clock = new THREE.Clock();
  let rafId = 0;

  function render() {
    const time = clock.getElapsedTime();

    group.rotation.y = time * 0.16 + pointer.x * 0.5;
    group.rotation.x = Math.sin(time * 0.22) * 0.06 + pointer.y * 0.32;
    group.position.y = Math.sin(time * 0.6) * 0.08;

    core.rotation.y = -time * 0.12;
    points.rotation.y = time * 0.1;
    outer.rotation.y = -time * 0.05;
    outer.rotation.x = time * 0.03;

    ring1.rotation.set(Math.PI / 2 + Math.sin(time * 0.4) * 0.16, time * 0.25, 0);
    ring2.rotation.set(Math.PI / 2.6, -time * 0.32, Math.PI * 0.18);

    renderer.render(scene, camera);
    rafId = window.requestAnimationFrame(render);
  }

  if (reduceMotion) {
    group.rotation.set(0.09, 0.42, 0);
    ring1.rotation.set(Math.PI / 2, 0.3, 0);
    ring2.rotation.set(Math.PI / 2.6, -0.4, Math.PI * 0.18);
    renderer.render(scene, camera);
  } else {
    render();
  }

  document.addEventListener('visibilitychange', function () {
    if (reduceMotion) return;
    if (document.hidden) {
      window.cancelAnimationFrame(rafId);
    } else {
      window.cancelAnimationFrame(rafId);
      render();
    }
  });

  container.classList.add('is-ready');
})();
