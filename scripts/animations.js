if (typeof anime !== 'undefined') {
  anime({
    targets: '.card',
    translateY: [40, 0],
    rotate: [-3, 0],
    opacity: [0, 1],
    scale: [0.92, 1],
    delay: anime.stagger(120, {start: 150}),
    duration: 700,
    easing: 'easeOutElastic(1, .7)'
  });

  anime({
    targets: '.nav',
    translateX: [-50, 0],
    opacity: [0, 1],
    duration: 700,
    easing: 'easeOutExpo'
  });

  let rafId = null;
  let pending = false, px = window.innerWidth/2, py = window.innerHeight/2;
  const applyGlow = () => {
    document.documentElement.style.setProperty('--mxpx', String(px));
    document.documentElement.style.setProperty('--mypx', String(py));
    pending = false;
  };
  const queueApply = () => {
    if (pending) return; pending = true; requestAnimationFrame(applyGlow);
  };
  const setPos = (x, y) => {
    px = x; py = y; queueApply();
  };

  window.addEventListener('pointermove', (e) => setPos(e.clientX, e.clientY), { passive: true });
  window.addEventListener('mousemove', (e) => setPos(e.clientX, e.clientY), { passive: true });
  window.addEventListener('touchmove', (e) => { if (e.touches && e.touches[0]) setPos(e.touches[0].clientX, e.touches[0].clientY); }, { passive: true });
  window.addEventListener('pointerleave', () => queueApply());
  window.addEventListener('blur', () => queueApply());

  document.querySelectorAll('.btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
      const ripples = this.querySelectorAll('.ripple');
      if (ripples.length > 2) return;
      
      const ripple = document.createElement('span');
      ripple.classList.add('ripple');
      ripple.style.cssText = `
        position: absolute;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(245,158,11,0.7), rgba(251,191,36,0.3), transparent);
        width: 25px;
        height: 25px;
        pointer-events: none;
        left: ${e.offsetX}px;
        top: ${e.offsetY}px;
        transform: translate(-50%, -50%);
        z-index: 0;
      `;
      this.appendChild(ripple);
      
      anime({
        targets: ripple,
        scale: [0, 18],
        opacity: [0.9, 0],
        duration: 1000,
        easing: 'easeOutExpo',
        complete: () => ripple.remove()
      });
    });
  });

}