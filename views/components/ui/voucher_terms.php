<?php if ($v['discount_target'] === 'shipping'): ?>Giảm phí vận chuyển ·
<?php elseif ($v['discount_target'] === 'both'): ?>Giảm tiền hàng và phí vận chuyển · <?php endif; ?>
<?php if ((float)$v['min_order_amount'] > 0): ?>
    <?= $v['minimum_basis'] === 'eligible' ? 'Sản phẩm hợp lệ từ' : 'Đơn từ' ?> <?= e(CurrencyConverter::formatVnd($v['min_order_amount'])) ?>
<?php else: ?>Không yêu cầu đơn tối thiểu<?php endif; ?>
<?php if ($v['max_discount_amount'] !== null): ?> · Giảm tối đa <?= e(CurrencyConverter::formatVnd($v['max_discount_amount'])) ?><?php endif; ?>
<?php if ($v['scope_mode'] === 'selected'): ?> · Áp dụng cho sản phẩm được chọn<?php endif; ?>
