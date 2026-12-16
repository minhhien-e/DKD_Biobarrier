<section class="mx-auto px-4 py-10" style="max-width: 32rem">
    <?php if (isset($errors['form'])): ?>
        <p role="alert"><?= e($errors['form']) ?></p>
    <?php endif; ?>
        <h1 class="text-2xl font-bold text-dark"><?= e($pageTitle) ?></h1>
        <form method="post" action="<?= e(public_url($action)) ?>" class="flex flex-col gap-4"
              onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Đang gửi…'">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <?php foreach ($fields as $key => [$label, $type, $autocomplete, $value]): ?>
                <div>
                    <label for="auth-<?= e($key) ?>"><?= e($label) ?></label>
                    <input id="auth-<?= e($key) ?>" class="block w-full border rounded px-4 py-2"
                           name="<?= e($key) ?>" type="<?= e($type) ?>" autocomplete="<?= e($autocomplete) ?>"
                           <?php if ($type !== 'password'): ?>value="<?= e($value) ?>"<?php endif; ?>
                           <?php if (isset($errors[$key])): ?>aria-invalid="true" aria-describedby="error-<?= e($key) ?>"<?php endif; ?> required>
                    <?php if (isset($errors[$key])): ?>
                        <small id="error-<?= e($key) ?>" role="alert"><?= e($errors[$key]) ?></small>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <button type="submit" class="bg-primary text-white rounded px-4 py-2"><?= e($pageTitle) ?></button>
        </form>
        <p><a href="<?= e(public_url($other)) ?>"><?= e($otherLabel) ?></a></p>
</section>
