document.querySelectorAll('[data-voucher-filter]').forEach(root => {
    const search = root.querySelector('[data-search]');
    const cards = [...root.querySelectorAll('[data-filter-text]')];
    const fold = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/đ/g, 'd');
    search.addEventListener('input', () => {
        const term = fold(search.value.trim());
        cards.forEach(card => { card.hidden = !fold(card.dataset.filterText).includes(term); });
        root.querySelector('[data-empty]').hidden = cards.some(card => !card.hidden);
    });
    if (!root.dataset.lines) return;

    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') event.preventDefault();
    });
    let items = JSON.parse(root.dataset.lines);
    const shippingFee = Number(root.dataset.shippingFee);
    const currency = JSON.parse(root.dataset.currency);
    const format = amount => new Intl.NumberFormat(document.documentElement.lang || 'vi', {
        style: 'currency', currency: currency.code, maximumFractionDigits: currency.decimals,
        minimumFractionDigits: currency.decimals
    }).format(amount * currency.rate_from_vnd);
    const slots = [...root.querySelectorAll('[data-slot]')];
    const shippingSlot = root.querySelector('[data-slot="shipping"]');
    const total = document.querySelector('[data-checkout-total]');
    const description = document.querySelector('[data-voucher-summary]');
    const refresh = () => {
        const subtotal = items.reduce((sum, item) => sum + Number(item.line_total), 0);
        let discount = 0;
        let shippingDiscount = 0;
        const combined = root.querySelector('[data-slot="items"] input:checked')?.closest('[data-rule]');
        const coversShipping = combined && JSON.parse(combined.dataset.rule).discount_target === 'both';
        if (coversShipping) shippingSlot.querySelector('[value=""]').checked = true;
        shippingSlot.disabled = Boolean(coversShipping);
        for (const card of cards) {
            const rule = JSON.parse(card.dataset.rule);
            const eligible = items.filter(item => rule.scope_mode === 'all'
                || rule.targets.product_group.includes(Number(item.product_group_id)))
                .reduce((sum, item) => sum + Number(item.line_total), 0);
            const shippingBase = rule.discount_target === 'items' ? 0 : shippingFee;
            const base = (rule.discount_target === 'shipping' ? 0 : eligible) + shippingBase;
            const amount = Math.min(base, rule.max_discount_amount ?? base,
                rule.type === 'percent' ? Math.round(base * rule.value / 100) : Number(rule.value));
            const reason = (rule.minimum_basis === 'eligible' ? eligible : subtotal) < Number(rule.min_order_amount) ? 'Chưa đủ giá trị đơn tối thiểu'
                : eligible <= 0 ? 'Không áp dụng cho sản phẩm trong đơn'
                : rule.discount_target === 'shipping' && !shippingFee ? 'Đơn đã được miễn phí vận chuyển'
                : rule.discount_target === 'shipping' && !amount ? 'Phí vận chuyển chưa đủ để áp dụng' : '';
            const radio = card.querySelector('input');
            radio.disabled = Boolean(reason);
            if (reason && radio.checked) radio.closest('fieldset').querySelector('[value=""]').checked = true;
            card.querySelector('[data-estimate]').textContent = reason || 'Giảm dự kiến ' + format(amount);
            if (radio.checked) {
                discount += amount;
                shippingDiscount += base ? Math.round(amount * (shippingBase / base)) : 0;
            }
        }
        const choices = slots.map(slot => slot.querySelector(':checked')?.value).filter(Boolean);
        root.querySelector('[data-selection]').textContent = choices.join(' + ') || 'Chọn voucher';
        description.hidden = !discount;
        description.textContent = discount ? 'Giảm dự kiến: −' + format(discount) : '';
        if (shippingDiscount > 0) {
            description.textContent += ' (giảm phí vận chuyển ' + format(shippingDiscount) + ')';
        }
        if (total) total.textContent = format(subtotal + shippingFee - discount);
    };
    root.addEventListener('change', refresh);
    document.addEventListener('checkout:items', event => { items = event.detail; refresh(); });
    refresh();
});
