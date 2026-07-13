/* =====================================================
   SHOPFLOW — Main JavaScript
   ===================================================== */

// ─── TOAST NOTIFICATIONS ─────────────────────────────
const Toast = {
  container: null,
  init() {
    this.container = document.getElementById('toast-container');
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.id = 'toast-container';
      document.body.appendChild(this.container);
    }
  },
  show(message, type = 'info', duration = 3500) {
    this.init();
    const icons = {
      success: '✓',
      error:   '✕',
      info:    'ℹ',
      warning: '⚠',
    };
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    el.innerHTML = `<span style="font-size:1.1rem">${icons[type] || 'ℹ'}</span><span>${message}</span>`;
    this.container.appendChild(el);
    setTimeout(() => {
      el.style.transition = 'opacity .3s, transform .3s';
      el.style.opacity = '0';
      el.style.transform = 'translateX(100%)';
      setTimeout(() => el.remove(), 300);
    }, duration);
  },
  success: (msg) => Toast.show(msg, 'success'),
  error:   (msg) => Toast.show(msg, 'error', 4500),
  info:    (msg) => Toast.show(msg, 'info'),
};
window.Toast = Toast;

// ─── CART API ─────────────────────────────────────────
const Cart = {
  async add(productId, qty = 1, btn = null) {
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner"></span> Ajout…';
    }
    try {
      const res  = await fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', product_id: productId, qty }),
      });
      const data = await res.json();
      if (data.success) {
        Toast.success('Produit ajouté au panier !');
        Cart.updateBadge(data.count);
      } else {
        Toast.error(data.message || 'Erreur lors de l\'ajout.');
      }
    } catch {
      Toast.error('Erreur réseau. Veuillez réessayer.');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = btn.dataset.originalText || '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0"/></svg> Ajouter';
      }
    }
  },

  async update(productId, qty) {
    const res  = await fetch('api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'update', product_id: productId, qty }),
    });
    const data = await res.json();
    if (data.success) Cart.updateBadge(data.count);
    return data;
  },

  async remove(productId) {
    const res  = await fetch('api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'remove', product_id: productId }),
    });
    const data = await res.json();
    if (data.success) {
      Cart.updateBadge(data.count);
      Toast.info('Article retiré du panier.');
    }
    return data;
  },

  updateBadge(count) {
    document.querySelectorAll('.cart-badge').forEach(el => {
      el.textContent = count;
      el.style.display = count > 0 ? 'flex' : 'none';
    });
  },
};
window.Cart = Cart;

// ─── QUANTITY CONTROLS ────────────────────────────────
document.addEventListener('click', e => {
  const btn = e.target.closest('.qty-btn');
  if (!btn) return;

  const wrap  = btn.closest('.qty-control');
  const input = wrap.querySelector('.qty-input');
  if (!input) return;

  const min = parseInt(input.min) || 1;
  const max = parseInt(input.max) || 999;
  let   val = parseInt(input.value) || 1;

  if (btn.dataset.action === 'dec') val = Math.max(min, val - 1);
  if (btn.dataset.action === 'inc') val = Math.min(max, val + 1);

  input.value = val;
  input.dispatchEvent(new Event('change'));
});

// ─── ADD TO CART BUTTONS ──────────────────────────────
document.addEventListener('click', e => {
  const btn = e.target.closest('[data-add-cart]');
  if (!btn) return;
  e.preventDefault();
  const pid = parseInt(btn.dataset.addCart);
  const qtyInput = document.getElementById('qty-input');
  const qty = qtyInput ? parseInt(qtyInput.value) || 1 : 1;
  if (!btn.dataset.originalText) btn.dataset.originalText = btn.innerHTML;
  Cart.add(pid, qty, btn);
});

// ─── PRODUCT GALLERY ──────────────────────────────────
document.addEventListener('click', e => {
  const thumb = e.target.closest('.thumb');
  if (!thumb) return;
  const src  = thumb.dataset.src;
  const main = document.getElementById('main-product-img');
  if (main && src) {
    main.src = src;
    document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
  }
});

// ─── CART PAGE QUANTITY UPDATE ────────────────────────
document.addEventListener('change', async e => {
  const input = e.target.closest('.cart-qty-input');
  if (!input) return;

  const pid  = parseInt(input.dataset.productId);
  const qty  = parseInt(input.value);
  const row  = input.closest('tr');

  const data = await Cart.update(pid, qty);
  if (data.success && row) {
    const subEl = row.querySelector('.item-subtotal');
    if (subEl && data.item_subtotal) subEl.textContent = data.item_subtotal;
    const totalEl = document.getElementById('cart-total');
    if (totalEl && data.total) totalEl.textContent = data.total;
    const shippingEl = document.getElementById('cart-shipping');
    if (shippingEl) shippingEl.textContent = data.shipping;
    if (qty === 0 && row) {
      row.style.opacity = '0';
      setTimeout(() => { row.remove(); checkEmptyCart(); }, 300);
    }
  }
});

// ─── CART ROW REMOVE ─────────────────────────────────
document.addEventListener('click', async e => {
  const btn = e.target.closest('[data-remove-cart]');
  if (!btn) return;
  const pid = parseInt(btn.dataset.removeCart);
  const row = btn.closest('tr');
  const data = await Cart.remove(pid);
  if (data.success && row) {
    row.style.transition = 'opacity .25s';
    row.style.opacity = '0';
    setTimeout(() => { row.remove(); checkEmptyCart(); }, 260);
    const totalEl = document.getElementById('cart-total');
    if (totalEl && data.total) totalEl.textContent = data.total;
  }
});

function checkEmptyCart() {
  const tbody = document.querySelector('.cart-table tbody');
  if (tbody && tbody.children.length === 0) {
    window.location.reload();
  }
}

// ─── SEARCH AUTO-SUGGEST ──────────────────────────────
(function() {
  const form  = document.getElementById('search-form');
  const input = document.getElementById('search-input');
  if (!form || !input) return;

  let timer;
  input.addEventListener('input', () => {
    clearTimeout(timer);
    const q = input.value.trim();
    if (q.length < 2) { hideSuggestions(); return; }
    timer = setTimeout(() => fetchSuggestions(q), 250);
  });

  document.addEventListener('click', e => {
    if (!e.target.closest('#search-form') && !e.target.closest('#suggestions')) {
      hideSuggestions();
    }
  });

  async function fetchSuggestions(q) {
    try {
      const res  = await fetch(`api/search.php?q=${encodeURIComponent(q)}&limit=6`);
      const data = await res.json();
      renderSuggestions(data.results || []);
    } catch { hideSuggestions(); }
  }

  function renderSuggestions(items) {
    let box = document.getElementById('suggestions');
    if (!box) {
      box = document.createElement('div');
      box.id = 'suggestions';
      box.style.cssText = 'position:absolute;top:100%;left:0;right:0;background:white;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,.1);z-index:100;overflow:hidden;margin-top:4px';
      form.style.position = 'relative';
      form.appendChild(box);
    }
    if (!items.length) { hideSuggestions(); return; }
    box.innerHTML = items.map(p => `
      <a href="product.php?slug=${p.slug}" style="display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;border-bottom:1px solid #f3f4f6;transition:background .1s;font-size:.875rem;color:#1f2937;text-decoration:none" onmouseenter="this.style.background='#f9fafb'" onmouseleave="this.style.background=''">
        <img src="${p.image || 'assets/img/placeholder.svg'}" alt="" style="width:40px;height:40px;border-radius:6px;object-fit:cover;background:#f3f4f6;flex-shrink:0">
        <div style="flex:1;min-width:0">
          <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${p.name}</div>
          <div style="color:#6b7280;font-size:.78rem">${p.price}</div>
        </div>
      </a>
    `).join('');
    box.style.display = 'block';
  }

  function hideSuggestions() {
    const box = document.getElementById('suggestions');
    if (box) box.style.display = 'none';
  }
})();

// ─── MODAL ───────────────────────────────────────────
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
  const opener = e.target.closest('[data-modal]');
  if (opener) {
    const modal = document.getElementById(opener.dataset.modal);
    if (modal) modal.classList.add('open');
  }
  const closer = e.target.closest('[data-modal-close]');
  if (closer) {
    const modal = closer.closest('.modal-overlay');
    if (modal) modal.classList.remove('open');
  }
});

// ─── FILTER FORM AUTO-SUBMIT ───────────────────────────
(function() {
  const filterForm = document.getElementById('filter-form');
  if (!filterForm) return;
  filterForm.querySelectorAll('select').forEach(sel => {
    sel.addEventListener('change', () => filterForm.submit());
  });
})();

// ─── SMOOTH SCROLL FOR ANCHORS ────────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});

// ─── LAZY LOADING IMAGES ──────────────────────────────
if ('IntersectionObserver' in window) {
  const io = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const img = entry.target;
        if (img.dataset.src) {
          img.src = img.dataset.src;
          img.removeAttribute('data-src');
        }
        io.unobserve(img);
      }
    });
  }, { rootMargin: '50px' });
  document.querySelectorAll('img[data-src]').forEach(img => io.observe(img));
}

// ─── FORM VALIDATION ──────────────────────────────────
document.querySelectorAll('form[data-validate]').forEach(form => {
  form.addEventListener('submit', e => {
    let valid = true;
    form.querySelectorAll('[required]').forEach(field => {
      if (!field.value.trim()) {
        field.classList.add('is-invalid');
        valid = false;
      } else {
        field.classList.remove('is-invalid');
      }
    });
    const pw1 = form.querySelector('[name="password"]');
    const pw2 = form.querySelector('[name="password_confirm"]');
    if (pw1 && pw2 && pw1.value !== pw2.value) {
      pw2.classList.add('is-invalid');
      valid = false;
    }
    if (!valid) e.preventDefault();
  });
});

// Init Toast on load
Toast.init();
