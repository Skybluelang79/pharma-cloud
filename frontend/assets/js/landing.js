(function () {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const canvasSupported = !!document.createElement('canvas').getContext;

  /* Sticky navigation state */
  const nav = document.getElementById('landingNav');
  function syncNav() {
    if (!nav) return;
    nav.classList.toggle('is-scrolled', window.scrollY > 12);
  }
  syncNav();
  window.addEventListener('scroll', syncNav, { passive: true });

  /* Mobile menu */
  const menuBtn = document.getElementById('landingMenuBtn');
  const mobileMenu = document.getElementById('landingMobileMenu');
  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener('click', function () {
      const open = mobileMenu.hasAttribute('hidden');
      if (open) {
        mobileMenu.removeAttribute('hidden');
      } else {
        mobileMenu.setAttribute('hidden', '');
      }
      menuBtn.setAttribute('aria-expanded', String(open));
    });
    mobileMenu.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        mobileMenu.setAttribute('hidden', '');
        menuBtn.setAttribute('aria-expanded', 'false');
      });
    });
  }

  /* Scroll reveal */
  const revealNodes = document.querySelectorAll('.reveal');
  if (!reduceMotion && 'IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    revealNodes.forEach(function (node) { revealObserver.observe(node); });
  } else {
    revealNodes.forEach(function (node) { node.classList.add('is-visible'); });
  }

  /* Canvas particle mesh */
  function initMesh() {
    const canvas = document.getElementById('landing-canvas');
    if (!canvas || !canvasSupported) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let width = 0;
    let height = 0;
    let dpr = 1;
    let nodes = [];
    let rafId = 0;
    const pointer = { x: -9999, y: -9999 };

    function resize() {
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      width = window.innerWidth;
      height = window.innerHeight;
      canvas.width = Math.round(width * dpr);
      canvas.height = Math.round(height * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      const target = Math.max(26, Math.min(92, Math.round((width * height) / 18000)));
      nodes = [];
      for (let i = 0; i < target; i += 1) {
        nodes.push({
          x: Math.random() * width,
          y: Math.random() * height,
          vx: (Math.random() - 0.5) * 0.28,
          vy: (Math.random() - 0.5) * 0.28,
          r: Math.random() * 1.7 + 0.7
        });
      }
    }

    function drawFrame() {
      ctx.clearRect(0, 0, width, height);

      for (let i = 0; i < nodes.length; i += 1) {
        const node = nodes[i];
        node.x += node.vx;
        node.y += node.vy;

        if (node.x < -20) node.x = width + 20;
        if (node.x > width + 20) node.x = -20;
        if (node.y < -20) node.y = height + 20;
        if (node.y > height + 20) node.y = -20;

        const dx = node.x - pointer.x;
        const dy = node.y - pointer.y;
        const pdist = Math.sqrt(dx * dx + dy * dy);
        if (pdist < 170 && pdist > 0.1) {
          const force = (170 - pdist) / 170;
          node.x += (dx / pdist) * force * 0.7;
          node.y += (dy / pdist) * force * 0.7;
          ctx.beginPath();
          ctx.moveTo(node.x, node.y);
          ctx.lineTo(pointer.x, pointer.y);
          ctx.strokeStyle = 'rgba(94, 234, 212, ' + (0.16 * force).toFixed(3) + ')';
          ctx.lineWidth = 1;
          ctx.stroke();
        }
      }

      for (let i = 0; i < nodes.length; i += 1) {
        for (let j = i + 1; j < nodes.length; j += 1) {
          const a = nodes[i];
          const b = nodes[j];
          const dx = a.x - b.x;
          const dy = a.y - b.y;
          const dist = Math.sqrt(dx * dx + dy * dy);
          if (dist < 128) {
            const alpha = (1 - dist / 128) * 0.26;
            ctx.beginPath();
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(b.x, b.y);
            ctx.strokeStyle = 'rgba(125, 211, 252, ' + alpha.toFixed(3) + ')';
            ctx.lineWidth = 1;
            ctx.stroke();
          }
        }
      }

      for (let i = 0; i < nodes.length; i += 1) {
        const node = nodes[i];
        ctx.beginPath();
        ctx.arc(node.x, node.y, node.r, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(94, 234, 212, 0.55)';
        ctx.fill();
      }

      rafId = window.requestAnimationFrame(drawFrame);
    }

    function drawStatic() {
      ctx.clearRect(0, 0, width, height);
      for (let i = 0; i < nodes.length; i += 1) {
        for (let j = i + 1; j < nodes.length; j += 1) {
          const a = nodes[i];
          const b = nodes[j];
          const dx = a.x - b.x;
          const dy = a.y - b.y;
          const dist = Math.sqrt(dx * dx + dy * dy);
          if (dist < 128) {
            ctx.beginPath();
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(b.x, b.y);
            ctx.strokeStyle = 'rgba(125, 211, 252, ' + ((1 - dist / 128) * 0.22).toFixed(3) + ')';
            ctx.lineWidth = 1;
            ctx.stroke();
          }
        }
      }
      for (let i = 0; i < nodes.length; i += 1) {
        const node = nodes[i];
        ctx.beginPath();
        ctx.arc(node.x, node.y, node.r, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(94, 234, 212, 0.5)';
        ctx.fill();
      }
    }

    resize();
    if (reduceMotion) {
      drawStatic();
    } else {
      drawFrame();
    }

    let resizeTimer = 0;
    window.addEventListener('resize', function () {
      window.clearTimeout(resizeTimer);
      resizeTimer = window.setTimeout(function () {
        resize();
        if (reduceMotion) drawStatic();
      }, 160);
    });

    window.addEventListener('pointermove', function (event) {
      pointer.x = event.clientX;
      pointer.y = event.clientY;
    }, { passive: true });

    window.addEventListener('pointerleave', function () {
      pointer.x = -9999;
      pointer.y = -9999;
    });

    document.addEventListener('visibilitychange', function () {
      if (reduceMotion) return;
      if (document.hidden) {
        window.cancelAnimationFrame(rafId);
      } else {
        window.cancelAnimationFrame(rafId);
        drawFrame();
      }
    });
  }

  /* Canvas operations chart */
  function initOpsChart() {
    const canvas = document.getElementById('ops-canvas');
    if (!canvas || !canvasSupported) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const months = ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const accuracy = [88, 91, 89, 94, 96, 98.6];
    const velocity = [62, 71, 68, 79, 74, 86];

    let width = 0;
    let height = 0;
    let dpr = 1;
    let progress = reduceMotion ? 1 : 0;
    let started = false;

    function easeOutCubic(t) {
      return 1 - Math.pow(1 - t, 3);
    }

    function roundRect(x, y, w, h, r) {
      const radius = Math.min(r, Math.abs(w) / 2, Math.abs(h) / 2);
      ctx.beginPath();
      if (typeof ctx.roundRect === 'function') {
        ctx.roundRect(x, y, w, h, radius);
      } else {
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + w, y, x + w, y + h, radius);
        ctx.arcTo(x + w, y + h, x, y + h, radius);
        ctx.arcTo(x, y + h, x, y, radius);
        ctx.arcTo(x, y, x + w, y, radius);
        ctx.closePath();
      }
    }

    function draw(p) {
      if (!width || !height) return;
      ctx.clearRect(0, 0, width, height);

      const pad = { l: 42, r: 16, t: 22, b: 32 };
      const chartW = width - pad.l - pad.r;
      const chartH = height - pad.t - pad.b;
      if (chartW <= 0 || chartH <= 0) return;

      ctx.font = '11px Inter, ui-sans-serif, system-ui, sans-serif';
      ctx.textBaseline = 'middle';

      for (let i = 0; i <= 4; i += 1) {
        const y = pad.t + (chartH * i) / 4;
        ctx.beginPath();
        ctx.moveTo(pad.l, y);
        ctx.lineTo(width - pad.r, y);
        ctx.strokeStyle = 'rgba(148, 197, 255, 0.12)';
        ctx.lineWidth = 1;
        ctx.stroke();
        ctx.fillStyle = 'rgba(168, 189, 214, 0.72)';
        ctx.textAlign = 'right';
        ctx.fillText(String(100 - i * 25), pad.l - 10, y);
      }

      const step = chartW / months.length;
      const barWidth = Math.min(26, step * 0.4);

      velocity.forEach(function (value, index) {
        const barHeight = (value / 100) * chartH * p;
        const x = pad.l + step * (index + 0.5) - barWidth / 2;
        const y = pad.t + chartH - barHeight;
        const gradient = ctx.createLinearGradient(0, y, 0, y + barHeight);
        gradient.addColorStop(0, 'rgba(96, 165, 250, 0.55)');
        gradient.addColorStop(1, 'rgba(96, 165, 250, 0.08)');
        ctx.fillStyle = gradient;
        roundRect(x, y, barWidth, barHeight, 6);
        ctx.fill();
      });

      const points = accuracy.map(function (value, index) {
        return {
          x: pad.l + step * (index + 0.5),
          y: pad.t + chartH - (value / 100) * chartH
        };
      });

      if (points.length > 1) {
        const areaGradient = ctx.createLinearGradient(0, pad.t, 0, pad.t + chartH);
        areaGradient.addColorStop(0, 'rgba(94, 234, 212, 0.28)');
        areaGradient.addColorStop(1, 'rgba(94, 234, 212, 0.02)');
        ctx.globalAlpha = p;
        ctx.beginPath();
        ctx.moveTo(points[0].x, pad.t + chartH);
        points.forEach(function (point) { ctx.lineTo(point.x, point.y); });
        ctx.lineTo(points[points.length - 1].x, pad.t + chartH);
        ctx.closePath();
        ctx.fillStyle = areaGradient;
        ctx.fill();

        ctx.beginPath();
        points.forEach(function (point, index) {
          if (index === 0) ctx.moveTo(point.x, point.y);
          else ctx.lineTo(point.x, point.y);
        });
        ctx.strokeStyle = '#5eead4';
        ctx.lineWidth = 2.4;
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        ctx.shadowColor = 'rgba(94, 234, 212, 0.55)';
        ctx.shadowBlur = 12;
        ctx.stroke();
        ctx.shadowBlur = 0;

        points.forEach(function (point) {
          ctx.beginPath();
          ctx.arc(point.x, point.y, 3.2, 0, Math.PI * 2);
          ctx.fillStyle = '#d9fff9';
          ctx.fill();
          ctx.strokeStyle = '#0f766e';
          ctx.lineWidth = 1.5;
          ctx.stroke();
        });

        const last = points[points.length - 1];
        ctx.fillStyle = 'rgba(94, 234, 212, 0.16)';
        ctx.strokeStyle = 'rgba(94, 234, 212, 0.6)';
        roundRect(last.x - 26, last.y - 34, 52, 22, 6);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = '#d9fff9';
        ctx.textAlign = 'center';
        ctx.font = '600 11px Inter, ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('98.6%', last.x, last.y - 23);
        ctx.globalAlpha = 1;
      }

      ctx.fillStyle = 'rgba(168, 189, 214, 0.78)';
      ctx.textAlign = 'center';
      ctx.font = '11px Inter, ui-sans-serif, system-ui, sans-serif';
      months.forEach(function (month, index) {
        ctx.fillText(month, pad.l + step * (index + 0.5), height - 12);
      });
    }

    function resize() {
      const rect = canvas.getBoundingClientRect();
      width = Math.max(280, rect.width);
      height = Math.max(180, rect.height);
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      canvas.width = Math.round(width * dpr);
      canvas.height = Math.round(height * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      draw(progress);
    }

    function animate() {
      const start = performance.now();
      function frame(now) {
        const t = Math.min(1, (now - start) / 1400);
        progress = easeOutCubic(t);
        draw(progress);
        if (t < 1) window.requestAnimationFrame(frame);
      }
      window.requestAnimationFrame(frame);
    }

    function start() {
      if (started) return;
      started = true;
      if (reduceMotion) {
        progress = 1;
        draw(1);
        return;
      }
      animate();
    }

    resize();
    window.addEventListener('resize', function () {
      resize();
    });
    if ('ResizeObserver' in window) {
      new ResizeObserver(function () { resize(); }).observe(canvas);
    }

    if ('IntersectionObserver' in window && !reduceMotion) {
      const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            start();
            observer.disconnect();
          }
        });
      }, { threshold: 0.35 });
      observer.observe(canvas);
    } else {
      start();
    }
  }

  initMesh();
  initOpsChart();
})();
