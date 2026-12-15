<?php
/**
 * Reusable cascading administrative address picker (Quốc gia -> Tỉnh/TP -> Phường/Xã)
 * Syncs combined value into hidden input `shipping_admin_address`.
 * Params:
 *   $adminAddressValue (string, optional)
 *   $adminAddressIdPrefix (string, optional)
 */
$adminAddressValue = (string) ($adminAddressValue ?? '');
$idPrefix = (string) ($adminAddressIdPrefix ?? 'addr');
?>
<div data-address-picker class="flex flex-col gap-3">
    <input type="hidden" name="shipping_admin_address" data-addr-hidden value="<?= e($adminAddressValue) ?>">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label for="<?= e($idPrefix) ?>-country" class="block text-xs font-semibold text-dark mb-1">Quốc gia <span class="text-red-600">*</span></label>
            <select id="<?= e($idPrefix) ?>-country" data-addr-country required
                class="w-full px-3 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                <option value="">Chọn quốc gia</option>
            </select>
        </div>
        <div>
            <label for="<?= e($idPrefix) ?>-province" class="block text-xs font-semibold text-dark mb-1">Tỉnh / Thành phố <span class="text-red-600">*</span></label>
            <select id="<?= e($idPrefix) ?>-province" data-addr-province required
                class="w-full px-3 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                <option value="">Chọn tỉnh / thành phố</option>
            </select>
        </div>
        <div>
            <label for="<?= e($idPrefix) ?>-ward" class="block text-xs font-semibold text-dark mb-1">Phường / Xã <span class="text-red-600">*</span></label>
            <select id="<?= e($idPrefix) ?>-ward" data-addr-ward required
                class="w-full px-3 py-2.5 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary">
                <option value="">Chọn phường / xã</option>
            </select>
        </div>
    </div>
</div>
