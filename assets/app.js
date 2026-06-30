// ============================================
// LicitacionesGT - JavaScript principal
// ============================================

function initApp(config) {
  const { galerias, totalRenglones, totalGalerias, lat, lng, nog, ubicacion, porcentajeTiempo } = config;

  // LIGHTBOX
  const lightbox = document.getElementById('lightbox');
  const lightboxImg = document.getElementById('lightboxImage');
  const lightboxVideo = document.getElementById('lightboxVideo');
  const esVideo = (u) => /\.(mp4|mov|webm|m4v)(\?|#|$)/i.test(u || '');
  const lightboxInfo = document.getElementById('lightboxInfo');
  const lightboxThumbs = document.getElementById('lightboxThumbs');
  const scrollTopBtn = document.getElementById('scrollTop');

  let currentGallery = 0;
  let currentIndex = 0;

  function updateLightboxThumbs() {
    if (!galerias[currentGallery]) return;
    lightboxThumbs.innerHTML = '';
    galerias[currentGallery].forEach((url, idx) => {
      const thumbDiv = document.createElement('div');
      thumbDiv.className = 'lightbox-thumb' + (idx === currentIndex ? ' active' : '');
      thumbDiv.onclick = () => { currentIndex = idx; updateLightboxImage(); };
      if (esVideo(url)) {
        thumbDiv.style.position = 'relative';
        const thumbVid = document.createElement('video');
        thumbVid.src = url + '#t=0.1';
        thumbVid.muted = true;
        thumbVid.preload = 'metadata';
        thumbVid.playsInline = true;
        thumbDiv.appendChild(thumbVid);
        const play = document.createElement('span');
        play.textContent = '▶';
        play.style.cssText = 'position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.35);color:#fff;font-size:1.1rem;pointer-events:none;';
        thumbDiv.appendChild(play);
      } else {
        const thumbImg = document.createElement('img');
        thumbImg.src = url;
        thumbImg.alt = `Miniatura ${idx + 1}`;
        thumbDiv.appendChild(thumbImg);
      }
      lightboxThumbs.appendChild(thumbDiv);
    });
    const activeThumb = lightboxThumbs.querySelector('.lightbox-thumb.active');
    if (activeThumb) activeThumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
  }

  function updateLightboxImage() {
    if (!galerias[currentGallery] || !galerias[currentGallery][currentIndex]) return;
    const mediaUrl = galerias[currentGallery][currentIndex];
    if (esVideo(mediaUrl)) {
      lightboxImg.style.display = 'none';
      lightboxImg.src = '';
      lightboxVideo.style.display = 'block';
      lightboxVideo.src = mediaUrl;
      lightboxInfo.textContent = `Video ${currentIndex + 1} de ${galerias[currentGallery].length}`;
    } else {
      lightboxVideo.pause();
      lightboxVideo.removeAttribute('src');
      lightboxVideo.style.display = 'none';
      lightboxImg.style.display = 'block';
      lightboxImg.src = mediaUrl;
      lightboxInfo.textContent = `Imagen ${currentIndex + 1} de ${galerias[currentGallery].length}`;
    }
    document.querySelectorAll('.lightbox-thumb').forEach((thumb, idx) => {
      thumb.classList.toggle('active', idx === currentIndex);
    });
    const activeThumb = lightboxThumbs.querySelector('.lightbox-thumb.active');
    if (activeThumb) activeThumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
  }

  function openLightbox(galleryIndex, imageIndex) {
    if (!galerias[galleryIndex] || !galerias[galleryIndex][imageIndex]) return;
    currentGallery = galleryIndex;
    currentIndex = imageIndex;
    updateLightboxThumbs();
    updateLightboxImage();
    lightbox.classList.add('abierto');
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    lightbox.classList.remove('abierto');
    document.body.style.overflow = '';
    setTimeout(() => { lightboxImg.src = ''; lightboxVideo.pause(); lightboxVideo.removeAttribute('src'); lightboxVideo.load(); lightboxThumbs.innerHTML = ''; }, 300);
  }

  function nextImage() {
    if (!galerias[currentGallery]) return;
    currentIndex = (currentIndex + 1) % galerias[currentGallery].length;
    updateLightboxImage();
  }

  function prevImage() {
    if (!galerias[currentGallery]) return;
    currentIndex = (currentIndex - 1 + galerias[currentGallery].length) % galerias[currentGallery].length;
    updateLightboxImage();
  }

  // Event listeners
  document.addEventListener('click', function(e) {
    const trigger = e.target.closest('[data-galeria]');
    if (trigger) {
      e.preventDefault();
      openLightbox(parseInt(trigger.getAttribute('data-galeria'), 10), parseInt(trigger.getAttribute('data-index'), 10) || 0);
    }
  });

  document.querySelector('.lightbox-close').addEventListener('click', closeLightbox);
  document.getElementById('btnNext').addEventListener('click', nextImage);
  document.getElementById('btnPrev').addEventListener('click', prevImage);
  lightbox.addEventListener('click', function(e) { if (e.target === lightbox) closeLightbox(); });
  document.addEventListener('keydown', function(e) {
    if (!lightbox.classList.contains('abierto')) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowRight') nextImage();
    if (e.key === 'ArrowLeft') prevImage();
  });

  // SCROLL TO TOP
  window.addEventListener('scroll', function() {
    scrollTopBtn.classList.toggle('visible', window.pageYOffset > 300);
  });
  scrollTopBtn.addEventListener('click', function() { window.scrollTo({ top: 0, behavior: 'smooth' }); });

  // TIMELINE POINTS
  document.querySelectorAll('.timeline-point[data-galeria]').forEach(point => {
    point.addEventListener('click', function() {
      const gIndex = parseInt(this.getAttribute('data-galeria'), 10);
      const target = document.querySelectorAll('.galeria-item')[gIndex];
      if (target) {
        target.style.display = 'block';
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => {
          const card = target.querySelector('.galeria-card');
          if (card) { card.style.animation = 'pulse 0.5s'; setTimeout(() => { card.style.animation = ''; }, 500); }
        }, 300);
      }
    });
  });

  // MAPA
  const map = L.map('map').setView([lat, lng], 16);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors', maxZoom: 19
  }).addTo(map);
  const marker = L.marker([lat, lng]).addTo(map);
  marker.bindPopup('<strong>Proyecto NOG ' + nog + '</strong><br>' + ubicacion).openPopup();

  // PAGINACIÓN GALERÍAS
  const btnLoadMore = document.getElementById('btnLoadMore');
  const filterSelect = document.getElementById('filterSelect');
  const countShowing = document.getElementById('countShowing');
  const loadMoreContainer = document.getElementById('loadMoreContainer');

  function updateVisibleCount() {
    let visible = 0;
    document.querySelectorAll('.galeria-item').forEach(item => {
      if (item.style.display !== 'none') visible++;
    });
    if (countShowing) countShowing.textContent = visible;
    if (loadMoreContainer) loadMoreContainer.style.display = visible >= totalGalerias ? 'none' : 'block';
  }

  function filterGalerias(filterType) {
    const items = document.querySelectorAll('.galeria-item');
    const now = new Date();
    items.forEach((item, index) => {
      let shouldShow = false;
      const dateStr = item.dataset.date;
      if (!dateStr) {
        shouldShow = filterType === 'all' || (filterType === '10' && index < 10);
      } else {
        const itemDate = new Date(dateStr);
        switch(filterType) {
          case '10': shouldShow = index < 10; break;
          case 'last-month': { const d = new Date(now); d.setMonth(now.getMonth()-1); shouldShow = itemDate >= d; break; }
          case 'last-3-months': { const d = new Date(now); d.setMonth(now.getMonth()-3); shouldShow = itemDate >= d; break; }
          case 'last-6-months': { const d = new Date(now); d.setMonth(now.getMonth()-6); shouldShow = itemDate >= d; break; }
          case 'year-2025': shouldShow = itemDate.getFullYear() === 2025; break;
          case 'year-2024': shouldShow = itemDate.getFullYear() === 2024; break;
          case 'all': shouldShow = true; break;
        }
      }
      item.style.display = shouldShow ? 'block' : 'none';
    });
    updateVisibleCount();
  }

  if (btnLoadMore) {
    btnLoadMore.addEventListener('click', function() {
      let shown = 0;
      document.querySelectorAll('.galeria-item').forEach(item => {
        if (item.style.display === 'none' && shown < 10) { item.style.display = 'block'; shown++; }
      });
      updateVisibleCount();
    });
  }

  if (filterSelect) filterSelect.addEventListener('change', function() { filterGalerias(this.value); });

  // RENGLONES EXPANDIBLES
  document.querySelectorAll('.renglon-item.expandible').forEach(item => {
    item.addEventListener('click', function() {
      const index = this.dataset.renglonIndex;
      this.classList.toggle('expanded');
      if (this.classList.contains('expanded')) {
        const details = document.querySelector(`[data-details-index="${index}"]`);
        setTimeout(() => {
          const bar = details.querySelector('.renglon-progress-fill');
          if (bar) bar.style.width = bar.dataset.width;
        }, 100);
      }
    });
  });

  // PAGINACIÓN RENGLONES
  const btnLoadRenglones = document.getElementById('btnLoadRenglones');
  const btnShowAllRenglones = document.getElementById('btnShowAllRenglones');
  const renglonesShowing = document.getElementById('renglonesShowing');

  if (btnLoadRenglones) {
    btnLoadRenglones.addEventListener('click', function() {
      let shown = 0;
      document.querySelectorAll('.renglon-row').forEach(row => {
        if (row.style.display === 'none' && shown < 80) { row.style.display = ''; shown++; }
      });
      let count = 0;
      document.querySelectorAll('.renglon-row.expandible').forEach(r => { if (r.style.display !== 'none') count++; });
      if (renglonesShowing) renglonesShowing.textContent = count;
      if (count >= totalRenglones) this.parentElement.parentElement.style.display = 'none';
    });
  }

  if (btnShowAllRenglones) {
    btnShowAllRenglones.addEventListener('click', function() {
      document.querySelectorAll('.renglon-row').forEach(r => { r.style.display = ''; });
      if (renglonesShowing) renglonesShowing.textContent = totalRenglones;
      this.parentElement.parentElement.style.display = 'none';
    });
  }

  // ANIMACIÓN BARRAS
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.querySelectorAll('.category-bar-fill').forEach(fill => {
          setTimeout(() => { fill.style.width = fill.dataset.width; }, 100);
        });
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.5 });
  const catSection = document.querySelector('.category-distribution');
  if (catSection) observer.observe(catSection);

  // MENÚ MÓVIL
  const navLinks = document.querySelector('.nav-links');
  const menuToggle = document.createElement('button');
  menuToggle.className = 'mobile-menu-toggle';
  menuToggle.setAttribute('aria-label', 'Toggle menu');
  menuToggle.innerHTML = '<span></span><span></span><span></span>';
  const navBadge = document.querySelector('.nav-badge');
  document.querySelector('.navbar-inner').insertBefore(menuToggle, navBadge);
  menuToggle.addEventListener('click', function() { this.classList.toggle('active'); navLinks.classList.toggle('mobile-open'); });
  navLinks.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => { menuToggle.classList.remove('active'); navLinks.classList.remove('mobile-open'); });
  });

  // SMOOTH SCROLL
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        window.scrollTo({ top: target.offsetTop - document.querySelector('.navbar').offsetHeight - 20, behavior: 'smooth' });
      }
    });
  });

  // INIT
  updateVisibleCount();
  setTimeout(() => {
    const progress = document.querySelector('.timeline-progress');
    if (progress) progress.style.width = porcentajeTiempo + '%';
  }, 300);
}
