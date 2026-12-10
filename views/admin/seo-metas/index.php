<div class="admin-card p-6">
    <a class="admin-btn-primary" href="<?= APP_URL ?>/admin/seo-metas/create">Thêm SEO</a>
    <table class="admin-table mt-4">
        <thead>
            <tr>
                <th>Page key</th>
                <th>Title</th>
                <th>Trạng thái</th>
                <th></th>
            </tr>
        </thead>
        <tbody><?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item->pageKey) ?></td>
                    <td><?= e($item->title) ?></td>
                    <td><?= $item->isActive ? 'Bật' : 'Tắt' ?></td>
                    <td><a class="admin-btn-edit" href="<?= APP_URL ?>/admin/seo-metas/edit/<?= $item->id ?>">Sửa</a></td>
                </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>