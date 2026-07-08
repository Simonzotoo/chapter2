(function(){
  const io = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting){ e.target.classList.add('in'); io.unobserve(e.target); }
  }), {threshold:.12});

  document.querySelectorAll('.sec-head,.hero>div,.bespoke>div,.agrid>div,.bgrid>div,.pd>div,.quote,.hero-lite,.summary,form')
    .forEach(el => {
      if (el.classList.contains('ph')) return;
      el.classList.add('reveal'); io.observe(el);
    });

  document.querySelectorAll('.hero .ph,.bespoke .ph,.agrid .ph,.bgrid .ph,.pd .ph,.card .ph,.col .ph')
    .forEach((el,i) => {
      if (el.closest('.thumbs')) return;
      el.classList.add('img-reveal');
      el.style.setProperty('--d', (i % 4) * 0.12 + 's');
      io.observe(el);
    });

  ['.grid4 .card','.grid3 .col','.steps .step','.values .val','.citem'].forEach(sel =>
    document.querySelectorAll(sel).forEach((el,i) => {
      el.classList.add('reveal');
      el.style.setProperty('--d', (i % 6) * 0.12 + 's');
      io.observe(el);
    })
  );

  if (typeof addToCart === 'function'){
    const orig = addToCart;
    window.addToCart = function(item){
      orig(item);
      document.querySelectorAll('.cart span').forEach(b => {
        b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
      });
    };
  }

  const ov = document.getElementById('introOverlay');
  let introDelay = 150;
  if (ov){
    if (sessionStorage.getItem('c2intro')) ov.remove();
    else {
      introDelay = 2100;
      sessionStorage.setItem('c2intro','1');
      setTimeout(() => ov.classList.add('done'), 2300);
      setTimeout(() => ov.remove(), 3100);
    }
  }

  const wa = document.createElement('a');
  wa.className = 'wa-float';
  wa.href = "https://wa.me/233240754018?text=Hello%20Chapter%202!%20I'm%20interested%20in%20your%20pieces.";
  wa.target = '_blank';
  wa.setAttribute('aria-label','Chat with us on WhatsApp');
  wa.innerHTML = '<svg viewBox="0 0 32 32"><path d="M16 .4C7.4.4.4 7.4.4 16c0 2.8.7 5.4 2.1 7.8L.4 31.6l8-2.1c2.3 1.2 4.8 1.9 7.6 1.9 8.6 0 15.6-7 15.6-15.6S24.6.4 16 .4zm0 28.3c-2.5 0-4.9-.7-7-1.9l-.5-.3-4.8 1.3 1.3-4.6-.3-.5c-1.4-2.2-2.1-4.7-2.1-7.3C2.6 8.6 8.6 2.6 16 2.6S29.4 8.6 29.4 16 23.4 28.7 16 28.7zm7.4-9.7c-.4-.2-2.4-1.2-2.7-1.3-.4-.1-.6-.2-.9.2-.3.4-1 1.3-1.3 1.6-.2.3-.5.3-.9.1-.4-.2-1.7-.6-3.2-2-1.2-1.1-2-2.4-2.2-2.8-.2-.4 0-.6.2-.8.2-.2.4-.5.6-.7.2-.2.3-.4.4-.7.1-.3 0-.5 0-.7-.1-.2-.9-2.2-1.2-3-.3-.8-.7-.7-.9-.7h-.8c-.3 0-.7.1-1.1.5-.4.4-1.4 1.4-1.4 3.4s1.5 3.9 1.7 4.2c.2.3 2.9 4.5 7.1 6.3 1 .4 1.8.7 2.4.9 1 .3 1.9.3 2.6.2.8-.1 2.4-1 2.7-1.9.3-.9.3-1.7.2-1.9-.1-.2-.4-.3-.8-.5z"/></svg>';
  document.body.appendChild(wa);

  const pb = document.createElement('div');
  pb.id = 'scrollbarTop';
  document.body.appendChild(pb);

  const tt = document.createElement('button');
  tt.className = 'toTop';
  tt.setAttribute('aria-label','Back to top');
  tt.textContent = '↑';
  tt.onclick = () => window.scrollTo({top:0, behavior:'smooth'});
  document.body.appendChild(tt);

  window.addEventListener('scroll', () => {
    const max = document.documentElement.scrollHeight - innerHeight;
    pb.style.width = (max > 0 ? (scrollY / max) * 100 : 0) + '%';
    tt.classList.toggle('show', scrollY > 600);
  }, {passive:true});

  function splitWords(node){
    [...node.childNodes].forEach(ch => {
      if (ch.nodeType === 3){
        const frag = document.createDocumentFragment();
        ch.textContent.split(/(\s+)/).forEach(t => {
          if (!t) return;
          if (/^\s+$/.test(t)){ frag.appendChild(document.createTextNode(t)); return; }
          const o = document.createElement('span'); o.className = 'wline';
          const inner = document.createElement('span'); inner.textContent = t;
          o.appendChild(inner); frag.appendChild(o);
        });
        node.replaceChild(frag, ch);
      } else splitWords(ch);
    });
  }
  document.querySelectorAll('.hero h1,.hero-lite h1').forEach(h => {
    splitWords(h);
    h.querySelectorAll('.wline span').forEach((s,i) => s.style.setProperty('--wd', i * 0.09 + 's'));
    setTimeout(() => h.classList.add('words-in'), introDelay);
  });

  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = matchMedia('(pointer: fine)').matches;

  document.addEventListener('click', e => {
    const a = e.target.closest('a');
    if (!a) return;
    const href = a.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('http') || href.startsWith('mailto') || a.target === '_blank') return;
    if (!href.includes('.html')) return;
    e.preventDefault();
    document.body.classList.add('page-exit');
    setTimeout(() => location.href = href, 300);
  });
  window.addEventListener('pageshow', () => document.body.classList.remove('page-exit'));

  document.querySelectorAll('.ph img,.lookbook img,.citem img').forEach(img => {
    img.classList.add('blurup');
    if (img.complete && img.naturalWidth) img.classList.add('loaded');
    else img.addEventListener('load', () => img.classList.add('loaded'), {once:true});
  });

  if (!reduced){
    const plx = [...document.querySelectorAll('.hero .ph,.bespoke .ph,.agrid .ph,.bgrid .ph')];
    plx.forEach(el => el.classList.add('plx'));
    let ticking = false;
    function parallax(){
      plx.forEach(el => {
        const r = el.getBoundingClientRect();
        if (r.bottom < 0 || r.top > innerHeight) return;
        const p = (r.top + r.height/2 - innerHeight/2) / innerHeight;
        el.style.translate = '0 ' + (p * -26).toFixed(1) + 'px';
      });
      ticking = false;
    }
    window.addEventListener('scroll', () => {
      if (!ticking){ requestAnimationFrame(parallax); ticking = true; }
    }, {passive:true});
    parallax();
  }

  if (!reduced && finePointer && innerWidth > 900){
    document.querySelectorAll('.card').forEach(card => {
      card.addEventListener('mousemove', e => {
        if (!card.classList.contains('in') && card.classList.contains('reveal')) return;
        const r = card.getBoundingClientRect();
        const rx = ((e.clientY - r.top) / r.height - .5) * -12;
        const ry = ((e.clientX - r.left) / r.width - .5) * 12;
        card.style.transition = 'transform .15s ease-out';
        card.style.transform = `perspective(700px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translateY(-6px) scale(1.02)`;
        card.style.boxShadow = '0 18px 40px rgba(62,44,35,.22)';
        card.style.zIndex = '2';
      });
      card.addEventListener('mouseleave', () => {
        card.style.transition = '';
        card.style.transform = '';
        card.style.boxShadow = '';
        card.style.zIndex = '';
      });
    });

    document.documentElement.classList.add('has-cursor');
    const dot = document.createElement('div'); dot.id = 'curDot';
    const ring = document.createElement('div'); ring.id = 'curRing';
    document.body.appendChild(dot); document.body.appendChild(ring);
    let mx = innerWidth/2, my = innerHeight/2, rx2 = mx, ry2 = my;
    document.addEventListener('mousemove', e => {
      mx = e.clientX; my = e.clientY;
      dot.style.left = mx + 'px'; dot.style.top = my + 'px';
      const t = e.target.closest('a,button,.ph,.lookbook img');
      ring.classList.toggle('big', !!t);
    });
    (function follow(){
      rx2 += (mx - rx2) * .16; ry2 += (my - ry2) * .16;
      ring.style.left = rx2 + 'px'; ring.style.top = ry2 + 'px';
      requestAnimationFrame(follow);
    })();
  }

  const io2 = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting){ e.target.classList.add('letters-in'); io2.unobserve(e.target); }
  }), {threshold:.6});
  document.querySelectorAll('.sec-head h2').forEach(h => {
    const text = h.textContent;
    h.textContent = '';
    [...text].forEach((ch,i) => {
      if (ch === ' '){ h.appendChild(document.createTextNode(' ')); return; }
      const o = document.createElement('span'); o.className = 'lt';
      const inner = document.createElement('span'); inner.textContent = ch;
      inner.style.setProperty('--ld', i * 0.03 + 's');
      o.appendChild(inner); h.appendChild(o);
    });
    io2.observe(h);
  });
})();
