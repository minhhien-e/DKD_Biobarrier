document.addEventListener('DOMContentLoaded', () => {
    const activeLang = (document.documentElement.lang || 'vi').slice(0, 2).toLowerCase();
    const toggle = document.querySelector('[data-cart-toggle]');
    const panel = document.querySelector('[data-site-cart]');
    const close = document.querySelector('[data-cart-close]');
    const count = document.querySelector('[data-cart-count]');
    const countLabel = document.querySelector('[data-cart-count-label]');
    const list = document.querySelector('[data-cart-items]');
    const empty = document.querySelector('[data-cart-empty]');
    const subtotalWrap = document.querySelector('[data-cart-subtotal-wrap]');
    const subtotalEl = document.querySelector('[data-cart-subtotal]');
    const clearBtn = document.querySelector('[data-cart-clear]');

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const cartRequest = async (url, payload = null) => {
        const options = {
            method: payload ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Accept-Language': activeLang,
            },
        };
        if (payload) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(url, options);
        const data = await response.json();
        if (!response.ok || !data.ok) {
            throw new Error(data.message || 'Không thể cập nhật giỏ hàng.');
        }
        return data;
    };

    const renderCart = (summary) => {
        const notice = document.querySelector('[data-cart-warnings]');
        if (notice && summary?.warnings?.length) {
            notice.textContent = summary.warnings.join(' ');
            notice.hidden = false;
        }
        const items = Array.isArray(summary?.items) ? summary.items : [];
        const total = Number(summary?.totalQuantity || 0);
        if (count) count.textContent = String(total);
        if (countLabel) countLabel.textContent = String(total);
        if (empty) empty.hidden = items.length > 0;
        if (clearBtn) clearBtn.hidden = items.length === 0;
        if (subtotalWrap) subtotalWrap.hidden = items.length === 0;
        if (subtotalEl) subtotalEl.textContent = String(summary?.formattedSubtotal || '');
        if (!list) return;

        list.innerHTML = items.map((item) => {
            const gid = Number(item.product_group_id || 0);
            const vgid = item.variant_group_id ? Number(item.variant_group_id) : '';
            const name = escapeHtml(item.name);
            const volume = item.volume ? `${escapeHtml(item.volume)} · ` : '';
            const price = escapeHtml(item.formatted_unit_price || '');
            const img = item.image ? `<img src="${escapeHtml(item.image)}" alt="${name}">` : '';
            const qty = Math.max(1, Number(item.quantity) || 1);
            const variants = Array.isArray(item.variants) ? item.variants : [];
            const variantSelect = variants.length > 1
                ? `<select data-cart-variant class="mt-1 mb-1 text-xs border border-border rounded px-2 py-1 bg-white text-dark">${variants.map((v) => `<option value="${Number(v.variant_group_id)}" ${Number(v.variant_group_id) === Number(vgid) ? 'selected' : ''}>${escapeHtml(v.volume)}</option>`).join('')}</select>`
                : '';
            return `<div class="site-cart-item" data-product-group="${gid}" data-variant-group="${vgid}">
                <div class="site-cart-item-image">${img}</div>
                <div class="site-cart-item-info">
                    <strong>${name}</strong>
                    <span>${variants.length <= 1 ? volume : ''}${price}</span>
                    ${variantSelect}
                    <div class="site-cart-quantity">
                        <button type="button" data-cart-minus="${gid}">−</button>
                        <input type="text" inputmode="numeric" pattern="[1-9][0-9]*" value="${qty}" data-cart-quantity="${gid}" aria-label="Số lượng">
                        <button type="button" data-cart-plus="${gid}">+</button>
                    </div>
                </div>
                <button class="site-cart-remove" type="button" data-cart-remove="${gid}" aria-label="Xóa sản phẩm">×</button>
            </div>`;
        }).join('');
    };

    const loadCart = async () => {
        try {
            const data = await cartRequest(`/api/cart?lang=${encodeURIComponent(activeLang)}`);
            renderCart(data);
        } catch {
            // ignore network errors on background load
        }
    };

    const syncPurchaseButton = (button) => {
        button.dataset.originalText ??= button.textContent.trim();
        const soldOut = button.dataset.productStock !== undefined && Number(button.dataset.productStock) <= 0;
        button.disabled = soldOut;
        button.textContent = soldOut ? 'Hết hàng' : button.dataset.originalText;
    };
    const detailQtyInput = document.querySelector('[data-detail-quantity]');
    const detailStockEl = document.querySelector('[data-product-stock-display]');
    document.querySelector('[data-detail-minus]')?.addEventListener('click', () => {
        if (!detailQtyInput) return;
        const cur = Math.max(1, parseInt(detailQtyInput.value || '1', 10) || 1);
        detailQtyInput.value = String(Math.max(1, cur - 1));
    });
    document.querySelector('[data-detail-plus]')?.addEventListener('click', () => {
        if (!detailQtyInput) return;
        const cur = Math.max(1, parseInt(detailQtyInput.value || '1', 10) || 1);
        detailQtyInput.value = String(cur + 1);
    });
    detailQtyInput?.addEventListener('input', () => {
        detailQtyInput.value = detailQtyInput.value.replace(/\D/g, '');
    });

    document.querySelectorAll('[data-variant-selector]').forEach((selector) => {
        const priceEl = document.querySelector('[data-product-price-display]');
        const origPriceEl = document.querySelector('[data-product-original-price-display]');
        const discountBadgeEl = document.querySelector('[data-product-discount-badge]');
        const actionBtns = document.querySelectorAll('[data-cart-action]');

        selector.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-variant-option]');
            if (!btn) return;

            selector.querySelectorAll('[data-variant-option]').forEach((opt) => {
                const active = opt === btn;
                opt.classList.toggle('bg-secondary', active);
                opt.classList.toggle('text-white', active);
                opt.classList.toggle('border-secondary', active);
                opt.classList.toggle('bg-white', !active);
                opt.classList.toggle('text-dark', !active);
                opt.classList.toggle('border-border', !active);
            });

            const image = document.querySelector('[data-gallery-main]');
            if (image) {
                image.hidden = !btn.dataset.variantImage;
                if (btn.dataset.variantImage) image.src = btn.dataset.variantImage;
            }
            if (priceEl && btn.dataset.variantPrice) priceEl.textContent = btn.dataset.variantPrice;
            const discount = Number(btn.dataset.variantDiscount || 0);
            if (origPriceEl) {
                origPriceEl.textContent = btn.dataset.variantOriginalPrice || '';
                origPriceEl.classList.toggle('hidden', discount <= 0);
            }
            if (discountBadgeEl) {
                discountBadgeEl.textContent = `-${discount}%`;
                discountBadgeEl.classList.toggle('hidden', discount <= 0);
            }
            if (detailStockEl) {
                const stock = Number(btn.dataset.variantStock || 0);
                detailStockEl.textContent = stock > 0 ? `Còn ${stock} sản phẩm` : 'Hết hàng';
            }
            actionBtns.forEach((actionBtn) => {
                actionBtn.dataset.variantGroup = btn.dataset.variantGroupId || '';
                actionBtn.dataset.productImage = btn.dataset.variantImage || '';
                actionBtn.dataset.productStock = btn.dataset.variantStock || '0';
                syncPurchaseButton(actionBtn);
            });
        });
    });

    document.querySelectorAll('[data-cart-action]').forEach((button) => {
        syncPurchaseButton(button);
        button.addEventListener('click', async () => {
            if (button.disabled || (button.dataset.productStock !== undefined && Number(button.dataset.productStock) <= 0)) {
                return;
            }
            const groupId = Number(button.dataset.productGroup || 0);
            const variantGroupId = Number(button.dataset.variantGroup || 0) || null;
            const qty = detailQtyInput ? Math.max(1, parseInt(detailQtyInput.value || '1', 10) || 1) : 1;
            if (!groupId) return;

            if (button.dataset.cartAction === 'buy') {
                const base = button.dataset.checkoutUrl || `/${activeLang}/thanh-toan`;
                const params = new URLSearchParams({
                    buy_now: '1',
                    product_group: String(groupId),
                    qty: String(qty),
                });
                if (variantGroupId) params.set('variant_group', String(variantGroupId));
                window.location.assign(`${base}?${params.toString()}`);
                return;
            }

            const flyToCart = (sourceEl) => {
                if (!toggle) return;
                const targetRect = toggle.getBoundingClientRect();
                if (!targetRect.width && !targetRect.height) return;
                const imgEl = document.querySelector('[data-product-main-image], .product-detail-main-image img, main img');
                const startRect = (imgEl || sourceEl).getBoundingClientRect();
                const flyer = document.createElement('div');
                flyer.style.cssText = 'position:fixed;z-index:99999;pointer-events:none;border-radius:12px;overflow:hidden;box-shadow:0 10px 25px rgba(0,0,0,0.18);border:2px solid #0d9488;background:#0d9488;';
                const size = imgEl ? 56 : 18;
                flyer.style.width = `${size}px`;
                flyer.style.height = `${size}px`;
                flyer.style.left = `${startRect.left + startRect.width / 2 - size / 2}px`;
                flyer.style.top = `${startRect.top + startRect.height / 2 - size / 2}px`;
                if (imgEl && imgEl.src) {
                    const cloneImg = document.createElement('img');
                    cloneImg.src = imgEl.src;
                    cloneImg.style.cssText = 'width:100%;height:100%;object-fit:cover;display:block;';
                    flyer.appendChild(cloneImg);
                }
                document.body.appendChild(flyer);
                const dx = (targetRect.left + targetRect.width / 2) - (startRect.left + startRect.width / 2);
                const dy = (targetRect.top + targetRect.height / 2) - (startRect.top + startRect.height / 2);
                const anim = flyer.animate([
                    { transform: 'translate(0, 0) scale(1)', opacity: 1 },
                    { transform: `translate(${dx * 0.5}px, ${dy * 0.5 - 48}px) scale(0.75)`, opacity: 0.9, offset: 0.55 },
                    { transform: `translate(${dx}px, ${dy}px) scale(0.2)`, opacity: 0.15 }
                ], { duration: 560, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
                anim.onfinish = () => {
                    flyer.remove();
                    toggle.animate([
                        { transform: 'scale(1)' },
                        { transform: 'scale(1.22)' },
                        { transform: 'scale(0.94)' },
                        { transform: 'scale(1)' }
                    ], { duration: 340, easing: 'ease-out' });
                };
            };

            const showCartToast = (message, isError = false, openCartCallback = null) => {
                let container = document.getElementById('dkd-cart-toast-container');
                if (!container) {
                    container = document.createElement('div');
                    container.id = 'dkd-cart-toast-container';
                    container.style.cssText = 'position:fixed;top:84px;right:20px;z-index:99998;display:flex;flex-direction:column;gap:8px;max-width:340px;width:calc(100vw - 32px);';
                    document.body.appendChild(container);
                }
                const toast = document.createElement('div');
                toast.setAttribute('role', 'status');
                toast.style.cssText = `display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:14px;background:#fff;border:1px solid ${isError ? '#fecaca' : '#99f6e4'};box-shadow:0 12px 30px rgba(15,23,42,0.12);font-size:13px;color:#0f172a;`;
                const icon = isError
                    ? '<span style="width:24px;height:24px;border-radius:999px;background:#fee2e2;color:#dc2626;display:inline-flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">!</span>'
                    : '<span style="width:24px;height:24px;border-radius:999px;background:#ccfbf1;color:#0f766e;display:inline-flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">✓</span>';
                toast.innerHTML = `<div style="display:flex;align-items:center;gap:10px;min-width:0;">${icon}<span style="line-height:1.35;font-weight:600;">${escapeHtml(message)}</span></div>`
                    + (!isError && openCartCallback ? '<button type="button" data-toast-open-cart style="border:0;background:#0f766e;color:#fff;font-size:12px;font-weight:600;padding:6px 10px;border-radius:8px;cursor:pointer;white-space:nowrap;">Xem giỏ</button>' : '');
                container.appendChild(toast);
                toast.animate([
                    { transform: 'translateX(24px)', opacity: 0 },
                    { transform: 'translateX(0)', opacity: 1 }
                ], { duration: 240, easing: 'ease-out' });
                toast.querySelector('[data-toast-open-cart]')?.addEventListener('click', () => {
                    toast.remove();
                    openCartCallback();
                });
                window.setTimeout(() => {
                    const out = toast.animate([{ opacity: 1, transform: 'translateX(0)' }, { opacity: 0, transform: 'translateX(24px)' }], { duration: 220 });
                    out.onfinish = () => toast.remove();
                }, isError ? 3600 : 3200);
            };

            button.disabled = true;
            button.dataset.originalText ??= button.textContent.trim();
            button.textContent = 'Đang thêm...';
            try {
                const data = await cartRequest('/api/cart/add', {
                    product_group_id: groupId,
                    variant_group_id: variantGroupId,
                    quantity: qty,
                });
                flyToCart(button);
                renderCart(data);
                button.textContent = '✓ Đã thêm vào giỏ';
                showCartToast('Đã thêm sản phẩm vào giỏ hàng!', false, () => {
                    if (toggle && panel && panel.hidden) toggle.click();
                });
                window.setTimeout(() => { syncPurchaseButton(button); }, 1400);
            } catch (error) {
                showCartToast(error.message || 'Không thể thêm vào giỏ hàng.', true);
                syncPurchaseButton(button);
            } finally {
                button.disabled = button.dataset.productStock !== undefined && Number(button.dataset.productStock) <= 0;
            }
        });
    });

    if (toggle && panel) {
        const setOpen = (open) => {
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
            if (open) loadCart();
        };

        toggle.addEventListener('click', () => setOpen(panel.hidden));
        let clearConfirmTimer = null;
        panel.addEventListener('click', async (event) => {
            const btn = event.target.closest('[data-cart-clear]');
            if (!btn) return;
            event.preventDefault();
            event.stopPropagation();
            const labelEl = btn.querySelector('[data-cart-clear-label]');
            const resetBtn = () => {
                btn.dataset.confirming = '0';
                if (labelEl) labelEl.textContent = 'Xóa tất cả';
                btn.style.background = '#fef2f2';
                btn.style.color = '#dc2626';
                btn.style.borderColor = '#fecaca';
            };
            if (btn.dataset.confirming !== '1') {
                btn.dataset.confirming = '1';
                if (labelEl) labelEl.textContent = 'Xác nhận xóa?';
                btn.style.background = '#dc2626';
                btn.style.color = '#ffffff';
                btn.style.borderColor = '#dc2626';
                if (clearConfirmTimer) window.clearTimeout(clearConfirmTimer);
                clearConfirmTimer = window.setTimeout(resetBtn, 3000);
                return;
            }
            if (clearConfirmTimer) window.clearTimeout(clearConfirmTimer);
            resetBtn();
            try {
                const data = await cartRequest('/api/cart/clear', {});
                renderCart(data);
                if (document.querySelector('[data-checkout-summary]')) {
                    window.location.reload();
                }
            } catch (e) {}
        });
        close?.addEventListener('click', () => setOpen(false));
        document.addEventListener('click', (event) => {
            if (!panel.hidden && !panel.contains(event.target) && !toggle.contains(event.target)) {
                setOpen(false);
            }
        });
    }

    list?.addEventListener('click', async (event) => {
        const removeBtn = event.target.closest('[data-cart-remove]');
        if (removeBtn) {
            const row = removeBtn.closest('.site-cart-item');
            const groupId = Number(row?.dataset.productGroup || removeBtn.dataset.cartRemove || 0);
            const variantGroupId = Number(row?.dataset.variantGroup || 0) || null;
            if (!groupId) return;
            try {
                renderCart(await cartRequest('/api/cart/remove', { product_group_id: groupId, variant_group_id: variantGroupId }));
            } catch {
                // ignore
            }
            return;
        }

        const minusBtn = event.target.closest('[data-cart-minus]');
        const plusBtn = event.target.closest('[data-cart-plus]');
        if (!minusBtn && !plusBtn) return;

        const row = (minusBtn || plusBtn).closest('.site-cart-item');
        const groupId = Number(row?.dataset.productGroup || 0);
        const variantGroupId = Number(row?.dataset.variantGroup || 0) || null;
        const input = row?.querySelector('[data-cart-quantity]');
        const currentQty = Math.max(1, parseInt(input?.value || '1', 10) || 1);
        const nextQty = minusBtn ? Math.max(1, currentQty - 1) : currentQty + 1;
        if (!groupId || nextQty === currentQty) return;

        try {
            renderCart(await cartRequest('/api/cart/update', {
                product_group_id: groupId,
                variant_group_id: variantGroupId,
                quantity: nextQty,
            }));
        } catch {
            // ignore
        }
    });

    list?.addEventListener('input', (event) => {
        const input = event.target.closest('[data-cart-quantity]');
        if (!input) return;
        input.value = input.value.replace(/\D/g, '');
    });

    list?.addEventListener('change', async (event) => {
        const variantSelect = event.target.closest('[data-cart-variant]');
        if (variantSelect) {
            const row = variantSelect.closest('.site-cart-item');
            const groupId = Number(row?.dataset.productGroup || 0);
            const oldVariantGroupId = Number(row?.dataset.variantGroup || 0) || null;
            const newVariantGroupId = Number(variantSelect.value || 0);
            if (!groupId || !newVariantGroupId || newVariantGroupId === oldVariantGroupId) return;
            try {
                renderCart(await cartRequest('/api/cart/update', {
                    product_group_id: groupId,
                    variant_group_id: oldVariantGroupId,
                    new_variant_group_id: newVariantGroupId,
                }));
            } catch {
                // ignore
            }
            return;
        }

        const input = event.target.closest('[data-cart-quantity]');
        if (!input) return;
        const row = input.closest('.site-cart-item');
        const groupId = Number(row?.dataset.productGroup || input.dataset.cartQuantity || 0);
        const variantGroupId = Number(row?.dataset.variantGroup || 0) || null;
        const parsed = parseInt(input.value.replace(/\D/g, ''), 10);
        const safeQty = Number.isInteger(parsed) && parsed > 0 ? parsed : 1;
        input.value = String(safeQty);
        if (!groupId) return;

        try {
            renderCart(await cartRequest('/api/cart/update', {
                product_group_id: groupId,
                variant_group_id: variantGroupId,
                quantity: safeQty,
            }));
        } catch {
            // ignore
        }
    });

    const checkoutSummary = document.querySelector('[data-checkout-summary]');
    if (checkoutSummary) {
        const checkoutList = checkoutSummary.querySelector('[data-checkout-items]');
        const qtyEl1 = checkoutSummary.querySelector('[data-checkout-total-qty]');
        const qtyEl2 = checkoutSummary.querySelector('[data-checkout-total-qty-2]');
        const subEl = checkoutSummary.querySelector('[data-checkout-subtotal]');
        const totEl = checkoutSummary.querySelector('[data-checkout-total]');

        const renderCheckout = (summary) => {
            renderCart(summary);
            const items = Array.isArray(summary?.items) ? summary.items : [];
            if (items.length === 0) {
                window.location.reload();
                return;
            }
            const totalQty = Number(summary?.totalQuantity || 0);
            if (qtyEl1) qtyEl1.textContent = String(totalQty);
            if (qtyEl2) qtyEl2.textContent = String(totalQty);
            if (subEl) subEl.textContent = String(summary?.formattedSubtotal || '');
            if (totEl) totEl.textContent = String(summary?.formattedSubtotal || '');
            document.dispatchEvent(new CustomEvent('checkout:items', {detail: items}));
            if (!checkoutList) return;

            checkoutList.innerHTML = items.map((item) => {
                const gid = Number(item.product_group_id || 0);
                const vgid = item.variant_group_id ? Number(item.variant_group_id) : '';
                const name = escapeHtml(item.name);
                const img = item.image ? `<img src="${escapeHtml(item.image)}" alt="${name}" class="w-16 h-16 rounded-xl object-cover border border-border block shrink-0">` : '';
                const variants = Array.isArray(item.variants) ? item.variants : [];
                const variantControl = variants.length > 1
                    ? `<select data-checkout-variant class="mt-1.5 text-xs border border-border rounded-lg px-2 py-1 bg-white text-dark outline-none focus:border-secondary">${variants.map((v) => `<option value="${Number(v.variant_group_id)}" ${Number(v.variant_group_id) === Number(vgid) ? 'selected' : ''}>${escapeHtml(v.volume)}</option>`).join('')}</select>`
                    : (item.volume ? `<span class="inline-block mt-1 px-2 py-0.5 rounded bg-surface text-[11px] font-medium text-paragraph">${escapeHtml(item.volume)}</span>` : '');
                const qty = Math.max(1, Number(item.quantity) || 1);
                return `<div data-checkout-item data-product-group="${gid}" data-variant-group="${vgid}" class="py-3.5 flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0 flex-1">
                        ${img}
                        <div class="min-w-0 flex-1">
                            <strong class="block text-sm font-semibold text-dark leading-snug line-clamp-2">${name}</strong>
                            ${variantControl}
                            <div class="mt-1 text-xs text-paragraph">${escapeHtml(item.formatted_unit_price || '')}</div>
                            <div class="mt-2 inline-flex items-center border border-border rounded-lg bg-white overflow-hidden">
                                <button type="button" data-checkout-minus class="w-7 h-7 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">−</button>
                                <input type="text" inputmode="numeric" value="${qty}" data-checkout-qty aria-label="Số lượng" class="w-11 h-7 text-center text-xs font-semibold text-dark border-0 border-x border-border outline-none">
                                <button type="button" data-checkout-plus class="w-7 h-7 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">+</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2 shrink-0">
                        <button type="button" data-checkout-remove title="Xóa sản phẩm" aria-label="Xóa sản phẩm" class="text-xs text-paragraph hover:text-red-600 bg-transparent border-0 cursor-pointer font-bold">×</button>
                        <strong class="text-sm font-bold text-dark whitespace-nowrap">${escapeHtml(item.formatted_line_total || '')}</strong>
                    </div>
                </div>`;
            }).join('');
        };

        const isBuyNow = checkoutSummary.dataset.buyNow === '1';
        const reloadBuyNow = (gid, vgid, qty) => {
            const params = new URLSearchParams({
                buy_now: '1',
                product_group: String(gid),
                qty: String(Math.max(1, qty)),
            });
            if (vgid) params.set('variant_group', String(vgid));
            window.location.assign(`${window.location.pathname}?${params.toString()}`);
        };

        checkoutSummary.addEventListener('click', async (event) => {
            const removeBtn = event.target.closest('[data-checkout-remove]');
            if (removeBtn) {
                if (isBuyNow) {
                    window.location.assign(activeLang === 'vi' ? '/san-pham' : `/${activeLang}/san-pham`);
                    return;
                }
                const row = removeBtn.closest('[data-checkout-item]');
                const gid = Number(row?.dataset.productGroup || 0);
                const vgid = Number(row?.dataset.variantGroup || 0) || null;
                if (!gid) return;
                try {
                    renderCheckout(await cartRequest('/api/cart/remove', { product_group_id: gid, variant_group_id: vgid }));
                } catch {}
                return;
            }

            const minusBtn = event.target.closest('[data-checkout-minus]');
            const plusBtn = event.target.closest('[data-checkout-plus]');
            if (!minusBtn && !plusBtn) return;

            const row = (minusBtn || plusBtn).closest('[data-checkout-item]');
            const gid = Number(row?.dataset.productGroup || 0);
            const vgid = Number(row?.dataset.variantGroup || 0) || null;
            const input = row?.querySelector('[data-checkout-qty]');
            const cur = Math.max(1, parseInt(input?.value || '1', 10) || 1);
            const next = minusBtn ? Math.max(1, cur - 1) : cur + 1;
            if (!gid || next === cur) return;

            if (isBuyNow) {
                reloadBuyNow(gid, vgid, next);
                return;
            }

            try {
                renderCheckout(await cartRequest('/api/cart/update', { product_group_id: gid, variant_group_id: vgid, quantity: next }));
            } catch {}
        });

        checkoutSummary.addEventListener('input', (event) => {
            const input = event.target.closest('[data-checkout-qty]');
            if (input) input.value = input.value.replace(/\D/g, '');
        });

        checkoutSummary.addEventListener('change', async (event) => {
            const variantSel = event.target.closest('[data-checkout-variant]');
            if (variantSel) {
                const row = variantSel.closest('[data-checkout-item]');
                const gid = Number(row?.dataset.productGroup || 0);
                const oldVgid = Number(row?.dataset.variantGroup || 0) || null;
                const newVgid = Number(variantSel.value || 0);
                const qty = Math.max(1, parseInt(row?.querySelector('[data-checkout-qty]')?.value || '1', 10) || 1);
                if (!gid || !newVgid || newVgid === oldVgid) return;
                if (isBuyNow) {
                    reloadBuyNow(gid, newVgid, qty);
                    return;
                }
                try {
                    renderCheckout(await cartRequest('/api/cart/update', { product_group_id: gid, variant_group_id: oldVgid, new_variant_group_id: newVgid }));
                } catch {}
                return;
            }

            const input = event.target.closest('[data-checkout-qty]');
            if (!input) return;
            const row = input.closest('[data-checkout-item]');
            const gid = Number(row?.dataset.productGroup || 0);
            const vgid = Number(row?.dataset.variantGroup || 0) || null;
            const parsed = parseInt(input.value.replace(/\D/g, ''), 10);
            const safeQty = Number.isInteger(parsed) && parsed > 0 ? parsed : 1;
            input.value = String(safeQty);
            if (!gid) return;

            if (isBuyNow) {
                reloadBuyNow(gid, vgid, safeQty);
                return;
            }

            try {
                renderCheckout(await cartRequest('/api/cart/update', { product_group_id: gid, variant_group_id: vgid, quantity: safeQty }));
            } catch {}
        });
    }

    loadCart();
});

document.addEventListener('DOMContentLoaded', () => {
    const activeLanguage = document.documentElement.lang;
    const formMessages = document.querySelector('#main-content')?.dataset;
    const searchToggle = document.querySelector('[data-search-toggle]');
    const searchForm = document.querySelector('[data-site-search]');
    const searchInput = document.querySelector('#site-search-input');
    searchToggle?.addEventListener('click', () => {
        const open = searchForm?.hasAttribute('hidden');
        if (!searchForm) return;
        searchForm.toggleAttribute('hidden', !open);
        searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) searchInput?.focus();
    });

    document.querySelectorAll('form[action*="/tu-van-san-pham"], form[action*="/dang-ky-nhan-tin"]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            try {
                const response = await fetch(form.action, {
                    method: form.method || 'POST',
                    body: new FormData(form),
                    headers: {
                        Accept: 'application/problem+json, text/html',
                        'Accept-Language': activeLanguage,
                    },
                });

                if (!response.ok) {
                    const problem = await response.json();
                    const error = form.querySelector('[data-form-error]') || document.createElement('p');
                    error.dataset.formError = 'true';
                    error.className = 'form-error';
                    error.textContent = problem.detail || formMessages?.invalidFormMessage || '';
                    form.prepend(error);
                    return;
                }

                window.location.assign(response.url);
            } catch (error) {
                const message = document.createElement('p');
                message.className = 'form-error';
                message.textContent = formMessages?.networkErrorMessage || '';
                form.prepend(message);
            }
        });
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.documentElement.classList.add('motion-ready');

    if (!reduceMotion && 'IntersectionObserver' in window) {
        const revealItems = document.querySelectorAll('main > section, .product-card');
        revealItems.forEach((item) => item.classList.add('motion-reveal'));

        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -32px' });

        revealItems.forEach((item) => revealObserver.observe(item));
    }
});

// Header elevation while scrolling.
document.addEventListener('scroll', () => {
    document.querySelector('.site-header')?.classList.toggle('is-scrolled', window.scrollY > 12);
}, { passive: true });




// Mobile & Tablet Header Drawer
document.addEventListener('DOMContentLoaded', () => {
    const openBtn = document.querySelector('[data-menu-open]');
    const closeBtn = document.querySelector('[data-menu-close]');
    const drawer = document.querySelector('[data-menu-drawer]');
    const overlay = document.querySelector('[data-menu-overlay]');

    if (!openBtn || !drawer || !overlay) return;

    const setOpen = (isOpen) => {
        drawer.classList.toggle('is-open', isOpen);
        overlay.classList.toggle('is-open', isOpen);
        openBtn.setAttribute('aria-expanded', String(isOpen));
        document.body.style.overflow = isOpen ? 'hidden' : '';
    };

    openBtn.addEventListener('click', () => setOpen(true));
    closeBtn?.addEventListener('click', () => setOpen(false));
    overlay.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
            setOpen(false);
        }
    });
});


// About Journey Timeline
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-timeline]').forEach((root) => {
        const items = JSON.parse(root.getAttribute('data-timeline-items') || '[]');
        if (!items.length) return;

        let current = 0;
        const yearEl = root.querySelector('[data-timeline-year]');
        const titleEl = root.querySelector('[data-timeline-title]');
        const paraWrap = root.querySelector('[data-timeline-paragraphs]');
        const imgEl = root.querySelector('[data-timeline-image]');
        const dots = Array.from(root.querySelectorAll('[data-timeline-dot]'));
        const prevBtn = root.querySelector('[data-timeline-prev]');
        const nextBtn = root.querySelector('[data-timeline-next]');

        const animatedEls = [yearEl, titleEl, paraWrap, imgEl].filter(Boolean);
        animatedEls.forEach((el) => {
            el.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
        });

        const applyContent = (item) => {
            if (yearEl) yearEl.textContent = item.year || '';
            if (titleEl) titleEl.textContent = item.title || '';
            if (imgEl && item.image) {
                imgEl.src = item.image;
                imgEl.alt = item.title || root.dataset.timelineImageLabel;
            }
            if (paraWrap) {
                paraWrap.innerHTML = '';
                (item.paragraphs || []).forEach((text) => {
                    const p = document.createElement('p');
                    p.className = 'm-0 text-white leading-relaxed';
                    p.textContent = text;
                    paraWrap.appendChild(p);
                });
            }

            dots.forEach((dot, idx) => {
                const isActive = idx === current;
                dot.classList.toggle('opacity-100', isActive);
                dot.classList.toggle('font-bold', isActive);
                dot.classList.toggle('opacity-80', !isActive);
                dot.classList.toggle('font-medium', !isActive);

                const tick = dot.querySelector('[data-timeline-tick]');
                if (tick) {
                    tick.classList.toggle('w-1', isActive);
                    tick.classList.toggle('w-[1px]', !isActive);
                    tick.classList.toggle('opacity-75', !isActive);
                }
            });
        };

        let switchTimer = null;
        const render = (index, direction = 1) => {
            const nextIndex = (index + items.length) % items.length;
            const dir = direction >= 0 ? 1 : -1;
            current = nextIndex;
            const item = items[current];

            // Trượt nội dung cũ ra theo hướng chuyển (trái <-> phải)
            animatedEls.forEach((el) => {
                el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
                el.style.opacity = '0';
                el.style.transform = `translateX(${-dir * 32}px)`;
            });

            clearTimeout(switchTimer);
            switchTimer = setTimeout(() => {
                applyContent(item);

                // Đặt nội dung mới ở phía đối diện rồi trượt mượt vào giữa
                animatedEls.forEach((el) => {
                    el.style.transition = 'none';
                    el.style.transform = `translateX(${dir * 32}px)`;
                });

                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        animatedEls.forEach((el) => {
                            el.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
                            el.style.opacity = '1';
                            el.style.transform = 'translateX(0)';
                        });
                    });
                });
            }, 240);
        };

        let autoTimer = null;
        const startAuto = () => {
            clearInterval(autoTimer);
            autoTimer = setInterval(() => render(current + 1, 1), 4500);
        };
        const stopAuto = () => clearInterval(autoTimer);

        dots.forEach((dot, idx) => dot.addEventListener('click', () => {
            if (idx === current) return;
            render(idx, idx > current ? 1 : -1);
            startAuto();
        }));
        prevBtn?.addEventListener('click', () => {
            render(current - 1, -1);
            startAuto();
        });
        nextBtn?.addEventListener('click', () => {
            render(current + 1, 1);
            startAuto();
        });

        root.addEventListener('mouseenter', stopAuto);
        root.addEventListener('mouseleave', startAuto);

        startAuto();
    });
});


// Product Detail Gallery Switcher
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-product-gallery]').forEach((gallery) => {
        const mainImg = gallery.querySelector('[data-gallery-main]');
        const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
        if (!mainImg || !thumbs.length) return;

        thumbs.forEach((btn) => {
            btn.addEventListener('click', () => {
                const src = btn.getAttribute('data-gallery-thumb');
                if (src && src !== mainImg.src) {
                    mainImg.classList.add('is-changing');
                    const showImage = () => {
                        mainImg.src = src;
                        mainImg.classList.remove('is-changing');
                    };
                    mainImg.addEventListener('transitionend', showImage, { once: true });
                    window.setTimeout(showImage, 220);
                }

                thumbs.forEach((t) => {
                    const isActive = t === btn;
                    t.classList.toggle('border-gray-900', isActive);
                    t.classList.toggle('ring-1', isActive);
                    t.classList.toggle('ring-gray-900', isActive);
                    t.classList.toggle('border-gray-300', !isActive);
                    t.classList.toggle('opacity-80', !isActive);
                });
            });
        });
    });
});


// Expandable Product Description (Xem thêm / Thu gọn)
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-expandable]').forEach((wrap) => {
        const btn = wrap.querySelector('[data-expandable-btn]');
        const label = wrap.querySelector('[data-expandable-label]');
        if (!btn) return;

        btn.addEventListener('click', () => {
            const expanded = wrap.classList.toggle('is-expanded');
            btn.setAttribute('aria-expanded', String(expanded));
            if (label) {
                label.textContent = expanded ? btn.dataset.collapseLabel : btn.dataset.expandLabel;
            }
        });
    });
});


// Cascading Administrative Address Picker (Quốc gia -> Tỉnh/TP -> Phường/Xã)
document.addEventListener('DOMContentLoaded', () => {
    const ADDRESS_DATA = {
        'Việt Nam': {
            'TP. Hồ Chí Minh': ['Phường Bến Thành', 'Phường Bến Nghé', 'Phường Tân Định', 'Phường Đa Kao', 'Phường Thảo Điền', 'Phường An Phú', 'Phường Tân Phong', 'Phường Phú Mỹ', 'Phường 1', 'Phường 2', 'Phường 3'],
            'Hà Nội': ['Phường Hoàn Kiếm', 'Phường Tràng Tiền', 'Phường Hàng Bài', 'Phường Ba Đình', 'Phường Ngọc Khánh', 'Phường Dịch Vọng', 'Phường Mỹ Đình 1', 'Phường Trung Hòa'],
            'Đà Nẵng': ['Phường Hải Châu 1', 'Phường Thạch Thang', 'Phường Phước Mỹ', 'Phường An Hải Bắc', 'Phường Mỹ An', 'Phường Hòa Cường Bắc'],
            'Cần Thơ': ['Phường Tân An', 'Phường An Cư', 'Phường Xuân Khánh', 'Phường Hưng Lợi', 'Phường An Khánh'],
            'Hải Phòng': ['Phường Hoàng Văn Thụ', 'Phường Minh Khai', 'Phường Lạch Tray', 'Phường Đằng Giang'],
            'Bình Dương': ['Phường Phú Cường', 'Phường Chánh Nghĩa', 'Phường Dĩ An', 'Phường Lái Thiêu'],
            'Đồng Nai': ['Phường Quyết Thắng', 'Phường Tân Mai', 'Phường Trảng Dài', 'Phường Tam Hiệp'],
            'Khánh Hòa': ['Phường Lộc Thọ', 'Phường Tân Lập', 'Phường Vĩnh Hải', 'Phường Phước Long'],
        },
        'Nhật Bản': {
            'Tokyo': ['Shibuya', 'Shinjuku', 'Minato', 'Chiyoda', 'Setagaya', 'Shinagawa'],
            'Osaka': ['Chuo', 'Kita', 'Naniwa', 'Tennoji', 'Nishinari'],
            'Kyoto': ['Nakagyo', 'Shimogyo', 'Higashiyama', 'Fushimi'],
            'Kanagawa': ['Yokohama', 'Kawasaki', 'Kamakura', 'Fujisawa'],
        },
        'Hoa Kỳ': {
            'California': ['Los Angeles', 'San Francisco', 'San Jose', 'San Diego', 'Orange County'],
            'New York': ['Manhattan', 'Brooklyn', 'Queens', 'Bronx'],
            'Texas': ['Houston', 'Dallas', 'Austin', 'San Antonio'],
            'Washington': ['Seattle', 'Bellevue', 'Tacoma'],
        },
    };

    const activeLang = (document.documentElement.lang || 'vi').slice(0, 2).toLowerCase();
    const defaultCountry = activeLang === 'ja' ? 'Nhật Bản' : (activeLang === 'en' ? 'Hoa Kỳ' : 'Việt Nam');

    const fillSelect = (select, items, placeholder, selected = '') => {
        select.innerHTML = `<option value="">${placeholder}</option>` +
            items.map((name) => `<option value="${name}" ${name === selected ? 'selected' : ''}>${name}</option>`).join('');
    };

    document.querySelectorAll('[data-address-picker]').forEach((picker) => {
        const hiddenInput = picker.querySelector('[data-addr-hidden]');
        const countrySel = picker.querySelector('[data-addr-country]');
        const provinceSel = picker.querySelector('[data-addr-province]');
        const wardSel = picker.querySelector('[data-addr-ward]');
        if (!hiddenInput || !countrySel || !provinceSel || !wardSel) return;

        const provinceWrap = provinceSel.closest('div');
        const wardWrap = wardSel.closest('div');

        const toggleVietnamFields = () => {
            const isVn = countrySel.value === 'Việt Nam';
            if (provinceWrap) provinceWrap.hidden = !isVn;
            if (wardWrap) wardWrap.hidden = !isVn;
            provinceSel.required = isVn;
            wardSel.required = isVn;
            if (!isVn) {
                provinceSel.value = '';
                wardSel.value = '';
            }
        };

        const syncHidden = () => {
            const isVn = countrySel.value === 'Việt Nam';
            const parts = isVn
                ? [countrySel.value, provinceSel.value, wardSel.value].filter(Boolean)
                : [];
            hiddenInput.value = parts.join(', ');
        };

        const populateProvinces = (country, selectedProvince = '') => {
            const provinces = country && ADDRESS_DATA[country] ? Object.keys(ADDRESS_DATA[country]) : [];
            fillSelect(provinceSel, provinces, 'Chọn tỉnh / thành phố', selectedProvince);
        };

        const populateWards = (country, province, selectedWard = '') => {
            const wards = (country && province && ADDRESS_DATA[country]?.[province]) || [];
            fillSelect(wardSel, wards, 'Chọn phường / xã', selectedWard);
        };

        const applyValue = (rawValue) => {
            const parts = String(rawValue || '').split(',').map((s) => s.trim()).filter(Boolean);
            let country = defaultCountry;
            let province = '';
            let ward = '';

            if (parts.length >= 3 && ADDRESS_DATA[parts[0]]) {
                [country, province, ward] = parts;
            } else if (parts.length === 2) {
                [province, ward] = parts;
            }

            fillSelect(countrySel, Object.keys(ADDRESS_DATA), 'Chọn quốc gia', country);
            populateProvinces(country, province);
            populateWards(country, province, ward);
            toggleVietnamFields();
            syncHidden();
        };

        picker.setAdminAddress = applyValue;

        countrySel.addEventListener('change', () => {
            populateProvinces(countrySel.value);
            populateWards(countrySel.value, '');
            toggleVietnamFields();
            syncHidden();
        });

        provinceSel.addEventListener('change', () => {
            populateWards(countrySel.value, provinceSel.value);
            syncHidden();
        });

        wardSel.addEventListener('change', syncHidden);

        applyValue(hiddenInput.value);
    });
});
