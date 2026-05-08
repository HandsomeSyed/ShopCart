document.addEventListener('DOMContentLoaded', function() {
    initNavbar();
    initScrollToTop();
    initQuantitySelector();
    initImageGallery();
    initToastNotifications();
    initSmoothScroll();
    initDarkMode();
});

function initNavbar() {
    const navbar = document.querySelector('.navbar');
    if (!navbar) return;

    window.addEventListener('scroll', () => {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
}

function initScrollToTop() {
    const btn = document.getElementById('scrollTop');
    if (!btn) return;

    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            btn.classList.add('show');
        } else {
            btn.classList.remove('show');
        }
    });

    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

function initQuantitySelector() {
    document.querySelectorAll('.quantity-selector').forEach(selector => {
        const minus = selector.querySelector('.qty-minus');
        const plus = selector.querySelector('.qty-plus');
        const input = selector.querySelector('.qty-input');

        if (!minus || !plus || !input) return;

        minus.addEventListener('click', () => {
            let val = parseInt(input.value) || 1;
            if (val > 1) {
                input.value = val - 1;
                input.dispatchEvent(new Event('change'));
            }
        });

        plus.addEventListener('click', () => {
            let val = parseInt(input.value) || 1;
            const max = parseInt(input.getAttribute('max')) || 99;
            if (val < max) {
                input.value = val + 1;
                input.dispatchEvent(new Event('change'));
            }
        });

        input.addEventListener('change', function() {
            let val = parseInt(this.value) || 1;
            const min = parseInt(this.getAttribute('min')) || 1;
            const max = parseInt(this.getAttribute('max')) || 99;
            if (val < min) this.value = min;
            if (val > max) this.value = max;
        });
    });
}

function initImageGallery() {
    const mainImage = document.querySelector('.main-image');
    const thumbs = document.querySelectorAll('.thumb-image');

    if (!mainImage || !thumbs.length) return;

    thumbs.forEach(thumb => {
        thumb.addEventListener('click', function() {
            const src = this.getAttribute('data-image') || this.src;
            mainImage.src = src;
            thumbs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        info: 'fa-info-circle'
    };

    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    toast.innerHTML = `
        <i class="fas ${icons[type] || icons.info} toast-icon"></i>
        <span>${message}</span>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 4000);
}

function initToastNotifications() {
    const urlParams = new URLSearchParams(window.location.search);
    const toastMsg = urlParams.get('toast');
    const toastType = urlParams.get('type') || 'success';

    if (toastMsg) {
        showToast(decodeURIComponent(toastMsg), toastType);
        const url = new URL(window.location);
        url.searchParams.delete('toast');
        url.searchParams.delete('type');
        window.history.replaceState({}, '', url);
    }
}

function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
}

function initDarkMode() {
    const toggle = document.getElementById('darkModeToggle');
    if (!toggle) return;

    const isDark = localStorage.getItem('darkMode') === 'true';
    if (isDark) {
        document.body.classList.add('dark-mode');
        toggle.checked = true;
    }

    toggle.addEventListener('change', function() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('darkMode', this.checked);
    });
}

function addToCart(productId, quantity = 1) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);

    fetch('cart-ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            if (data.cart_count !== undefined) {
                updateCartBadge(data.cart_count);
            }
        } else {
            showToast(data.message || 'Failed to add to cart', 'error');
        }
    })
    .catch(error => {
        showToast('An error occurred. Please try again.', 'error');
    });
}

function updateCartBadge(count) {
    const badges = document.querySelectorAll('.cart-badge');
    badges.forEach(badge => {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline';
        } else {
            badge.style.display = 'none';
        }
    });
}

function removeCartItem(cartId) {
    if (!confirm('Remove this item from your cart?')) return;

    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('action', 'remove');

    fetch('cart-ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showToast(data.message || 'Failed to remove item', 'error');
        }
    })
    .catch(error => {
        showToast('An error occurred. Please try again.', 'error');
    });
}
