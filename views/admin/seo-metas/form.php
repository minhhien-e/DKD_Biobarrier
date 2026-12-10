<?php $isEdit = $item !== null;
$action = APP_URL . '/admin/seo-metas/' . ($isEdit ? 'update/' . $item->id : 'store'); ?>
<div class="admin-card p-6">
    <form method="POST" action="<?= $action ?>"><input type="hidden" name="_csrf"
            value="<?= e($csrfToken) ?>"><?php foreach (['page_key', 'title', 'description', 'keywords', 'canonical_url', 'robots', 'og_title', 'og_description', 'og_image'] as $name): ?><label
                class="admin-label"><?= e($name) ?><input class="admin-input" name="<?= e($name) ?>"
                    value="<?= e($isEdit ? ($item->{$name === 'page_key' ? 'pageKey' : (str_contains($name, '_') ? lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $name)))) : $name)} ?? '') : '') ?>"></label><?php endforeach; ?><label><input
                type="checkbox" name="is_active" value="1" <?= (!$isEdit || $item->isActive) ? 'checked' : '' ?>> Kích
            hoạt</label><button class="btn" type="submit">Lưu</button></form>
</div>