(function () {
  var d = document, b = d.body, R = matchMedia('(prefers-reduced-motion:reduce)').matches;
  b.classList.add('js');

  d.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
      var p = d.getElementById('pre');
      p && p.classList.add('done');
      b.classList.add('ready');
    }, R || !d.getElementById('pre') ? 0 : 1800);
  });

  // Scroll progress bar (viral motion indicator)
  var sp = d.getElementById('scrollProgress');
  if (sp) {
    var updateProgress = function () {
      var docH = d.documentElement.scrollHeight - innerHeight;
      var pct = docH > 0 ? Math.min(100, Math.max(0, (scrollY / docH) * 100)) : 0;
      sp.style.width = pct.toFixed(2) + '%';
    };
    addEventListener('scroll', updateProgress, { passive: true });
    updateProgress();
  }

  // Navbar
  var nav = d.querySelector('nav');
  nav && addEventListener('scroll', function () {
    nav.classList.toggle('sc', scrollY > 40);
  }, { passive: true });

  // Reveal saat scroll (spring entrance)
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (e.isIntersecting) {
        e.target.classList.add('in');
        io.unobserve(e.target);
      }
    });
  }, { threshold: .12, rootMargin: '0px 0px -30px 0px' });
  d.querySelectorAll('.rv').forEach(function (el, i) {
    if (!el.style.getPropertyValue('--d')) {
      el.style.setProperty('--d', ((i % 4) * .09) + 's');
    }
    io.observe(el);
  });

  // Hitung naik
  var co = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (!e.isIntersecting) return;
      co.unobserve(e.target);
      var el = e.target, end = +el.dataset.n, t0 = performance.now();
      (function f(t) {
        var k = Math.min((t - t0) / 1800, 1);
        el.textContent = Math.round(end * (1 - Math.pow(1 - k, 4))).toLocaleString('id-ID') + (el.dataset.s || '');
        k < 1 && requestAnimationFrame(f);
      })(t0);
    });
  }, { threshold: .6 });
  d.querySelectorAll('[data-n]').forEach(function (el) { co.observe(el); });

  // Slider hero (Swiper)
  if (window.Swiper && d.querySelector('.heroSwiper')) {
    new Swiper('.heroSwiper', {
      speed: 900,
      rewind: true,
      grabCursor: true,
      autoplay: R ? false : { delay: 6500, disableOnInteraction: false },
      pagination: { el: '.heroSwiper .hero-bullets', clickable: true },
      navigation: { nextEl: '.next-slide', prevEl: '.prev-slide' }
    });
  }

  var newsFeaturedSlider = d.querySelector('.news-featured-swiper');
  if (window.Swiper && newsFeaturedSlider && newsFeaturedSlider.querySelectorAll('.swiper-slide').length > 1) {
    var newsFeaturedSwiper = new Swiper(newsFeaturedSlider, {
      speed: 700,
      loop: true,
      grabCursor: true,
      autoplay: R ? false : { delay: 6000, disableOnInteraction: false },
      navigation: {
        nextEl: d.querySelector('.news-featured-next'),
        prevEl: d.querySelector('.news-featured-prev')
      }
    });
    var featuredThumbs = [].slice.call(d.querySelectorAll('.news-featured-thumb'));
    var setActiveFeaturedThumb = function () {
      featuredThumbs.forEach(function (thumb, index) {
        var active = index === newsFeaturedSwiper.realIndex;
        thumb.classList.toggle('is-active', active);
        thumb.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    };

    featuredThumbs.forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        newsFeaturedSwiper.slideToLoop(parseInt(thumb.dataset.newsSlide || '0', 10));
      });
    });
    newsFeaturedSwiper.on('slideChange', setActiveFeaturedThumb);
    setActiveFeaturedThumb();
  }

  // Navigasi halaman untuk 6 card berita
  var newsGrid = d.getElementById('newsSixGrid');
  var pager = d.getElementById('newsPager');
  if (newsGrid && pager) {
    var items = [].slice.call(newsGrid.querySelectorAll('.news-mini-card'));
    var totalPages = parseInt(pager.dataset.totalPages || '1', 10);
    var prevBtn = d.getElementById('prevNewsPage');
    var nextBtn = d.getElementById('nextNewsPage');
    var numBtns = [].slice.call(pager.querySelectorAll('.pager-num'));
    var infoEl = d.getElementById('newsPageInfo');
    var currentPage = 1;

    function goNewsPage(page, scrollIntoView) {
      currentPage = Math.max(1, Math.min(totalPages, page));
      items.forEach(function (card) {
        var p = parseInt(card.dataset.page || '1', 10);
        if (p === currentPage) {
          card.classList.remove('is-hidden-page');
          card.style.animation = 'none';
          card.offsetHeight;
          card.style.animation = '';
        } else {
          card.classList.add('is-hidden-page');
        }
      });

      numBtns.forEach(function (btn) {
        btn.classList.toggle('active', parseInt(btn.dataset.page, 10) === currentPage);
      });

      if (prevBtn) prevBtn.disabled = currentPage <= 1;
      if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
      if (infoEl) infoEl.textContent = 'Halaman ' + currentPage + ' dari ' + totalPages;

      if (scrollIntoView) {
        var topAnchor = d.querySelector('.news-sub-header') || newsGrid;
        topAnchor.scrollIntoView({ behavior: R ? 'auto' : 'smooth', block: 'nearest' });
      }
    }

    if (prevBtn) prevBtn.addEventListener('click', function () { goNewsPage(currentPage - 1, true); });
    if (nextBtn) nextBtn.addEventListener('click', function () { goNewsPage(currentPage + 1, true); });
    numBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        goNewsPage(parseInt(btn.dataset.page, 10), true);
      });
    });
    goNewsPage(1, false);
  }

  // Menu kapsul: pill meluncur
  var ul = d.getElementById('navMenu'), ind = d.getElementById('navIndicator');
  if (ul && ind) {
    var links = [].slice.call(ul.querySelectorAll(':scope > li > a, :scope > li > button.nav-dropdown-toggle'));
    var act = ul.querySelector(':scope > li > a.active, :scope > li > button.active');
    var dropdownButtons = [].slice.call(ul.querySelectorAll('button.nav-dropdown-toggle'));
    var closeDropdowns = function () {
      dropdownButtons.forEach(function (button) {
        button.closest('.nav-dropdown').classList.remove('open');
        button.setAttribute('aria-expanded', 'false');
      });
      ul.closest('.nav-center').classList.remove('nav-dropdown-open');
    };
    var go = function (a, h) {
      if (!a) {
        ind.style.opacity = 0;
        links.forEach(function (l) { l.classList.remove('lit'); });
        return;
      }
      ind.style.width = a.offsetWidth + 'px';
      ind.style.transform = 'translateX(' + (a.getBoundingClientRect().left - ul.getBoundingClientRect().left) + 'px)';
      ind.style.opacity = 1;
      ind.classList.toggle('hv', !!h);
      links.forEach(function (l) { l.classList.toggle('lit', l === a); });
    };
    var rest = function () { go(act, false); };
    links.forEach(function (a) {
      a.addEventListener('mouseenter', function () { go(a, true); });
      a.addEventListener('focus', function () { go(a, true); });
      a.addEventListener('blur', rest);
    });
    ul.addEventListener('mouseleave', rest);
    ind.style.transition = 'none'; rest(); ind.offsetWidth; ind.style.transition = '';
    addEventListener('resize', function () { ind.style.transition = 'none'; rest(); ind.offsetWidth; ind.style.transition = ''; });
    d.fonts && d.fonts.ready && d.fonts.ready.then(function () { ind.style.transition = 'none'; rest(); ind.offsetWidth; ind.style.transition = ''; });
    dropdownButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        var item = button.closest('.nav-dropdown'), opening = !item.classList.contains('open');
        closeDropdowns();
        if (opening) {
          item.classList.add('open');
          button.setAttribute('aria-expanded', 'true');
          ul.closest('.nav-center').classList.add('nav-dropdown-open');
        }
      });
    });
    d.addEventListener('click', function (event) {
      if (!ul.contains(event.target)) closeDropdowns();
    });
    d.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') closeDropdowns();
    });
  }

  var navMenuToggle = d.getElementById('navMenuToggle');
  var navCenter = d.querySelector('.nav-center');
  if (navMenuToggle && navCenter) {
    var closeCompactMenu = function () {
      navCenter.classList.remove('compact-open');
      navMenuToggle.setAttribute('aria-expanded', 'false');
    };
    navMenuToggle.addEventListener('click', function () {
      var opening = !navCenter.classList.contains('compact-open');
      navCenter.classList.toggle('compact-open', opening);
      navMenuToggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });
    d.addEventListener('click', function (event) {
      if (!navCenter.contains(event.target) && !navMenuToggle.contains(event.target)) closeCompactMenu();
    });
    d.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') closeCompactMenu();
    });
    navCenter.addEventListener('click', function (event) {
      if (event.target.closest('a')) closeCompactMenu();
    });
  }

  // Bottom sheet menu (mobile)
  var sh = d.getElementById('sheet'), op = d.getElementById('sheetOpen'), pn = d.getElementById('sheetPanel'), gr = d.getElementById('sheetGrab');
  if (sh && op) {
    var show = function (v) {
      sh.classList.toggle('open', v);
      sh.setAttribute('aria-hidden', v ? 'false' : 'true');
      b.classList.toggle('sheet-lock', v);
      if (v && pn) pn.style.transform = '';
    };
    op.addEventListener('click', function () { show(true); });
    sh.addEventListener('click', function (e) { if (e.target.closest('[data-close]') || e.target.closest('.sheet-list a')) show(false); });
    addEventListener('keydown', function (e) { if (e.key === 'Escape') show(false); });
    var y0 = null, dy = 0;
    if (gr && pn) {
      gr.addEventListener('touchstart', function (e) { y0 = e.touches[0].clientY; dy = 0; pn.classList.add('drag'); }, { passive: true });
      gr.addEventListener('touchmove', function (e) {
        if (y0 === null) return;
        dy = Math.max(0, e.touches[0].clientY - y0);
        pn.style.transform = 'translateY(' + dy + 'px)';
      }, { passive: true });
      gr.addEventListener('touchend', function () { pn.classList.remove('drag'); y0 = null; pn.style.transform = ''; if (dy > 90) show(false); });
    }
  }

  if (R || matchMedia('(hover:none)').matches) return;

  // Kartu 3D tilt lembut untuk card & program card
  d.querySelectorAll('.card, .prog-card').forEach(function (c) {
    c.addEventListener('pointermove', function (e) {
      var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      c.style.transform = 'perspective(900px) rotateY(' + ((x - .5) * 6).toFixed(2) + 'deg) rotateX(' + ((.5 - y) * 6).toFixed(2) + 'deg) translateY(-7px)';
    });
    c.addEventListener('pointerleave', function () { c.style.transform = ''; });
  });

  // Tombol magnetik
  d.querySelectorAll('.btn').forEach(function (m) {
    m.addEventListener('pointermove', function (e) {
      var r = m.getBoundingClientRect();
      m.style.transform = 'translate(' + (((e.clientX - r.left - r.width / 2) * .16)).toFixed(1) + 'px,' + (((e.clientY - r.top - r.height / 2) * .24)).toFixed(1) + 'px)';
    });
    m.addEventListener('pointerleave', function () { m.style.transform = ''; });
  });
})();



/* Pindah halaman "Berita Lainnya" tanpa memuat ulang seluruh halaman */
(function () {
  var box = document.getElementById('berita-lainnya');
  if (!box || !window.fetch || !window.DOMParser) return;
  var busy = false;

  function go(url, push) {
    if (busy) return;
    busy = true;
    box.classList.add('is-loading');
    fetch(url, { headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
      .then(function (html) {
        var next = new DOMParser().parseFromString(html, 'text/html').getElementById('berita-lainnya');
        if (!next) throw new Error('blok tidak ditemukan');
        box.innerHTML = next.innerHTML;
        if (push) history.pushState({ news: 1 }, '', url);
        var nav = document.getElementById('mainNav');
        var y = box.getBoundingClientRect().top + window.pageYOffset - (nav ? nav.offsetHeight : 0) - 16;
        window.scrollTo({ top: y, behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' });
      })
      .catch(function () { location.href = url; })
      .then(function () { busy = false; box.classList.remove('is-loading'); });
  }

  box.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a.pager-num, a.pager-btn') : null;
    if (!a || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    go(a.href, true);
  });
  window.addEventListener('popstate', function () { go(location.href, false); });
})();