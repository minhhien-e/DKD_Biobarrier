<?php

class UploadService implements ImageUploader
{
    /** @var string[]|null */
    private ?array $pendingFiles = null;

    public function uploadOrKeep(?array $file, mixed $existing): string
    {
        if (!is_string($existing)) {
            throw new ValidationException(Translator::translate('validation.image_path'), ['image' => Translator::translate('validation.image_text')]);
        }
        return $this->upload($file) ?? trim($existing);
    }

    public function withRollback(callable $operation): mixed
    {
        if ($this->pendingFiles !== null) {
            return $operation();
        }
        $this->pendingFiles = [];
        try {
            return $operation();
        } catch (Throwable $exception) {
            foreach ($this->pendingFiles as $path) {
                if (is_file($path) && !unlink($path)) {
                    error_log('Could not remove failed image upload: ' . $path);
                }
            }
            throw $exception;
        } finally {
            $this->pendingFiles = null;
        }
    }

    /**
     * Upload 1 file ảnh vào assets/uploads/ và trả về đường dẫn tương đối (assets/uploads/...).
     *
     * @param array<string, mixed>|null $file
     */
    public function upload(?array $file): ?string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new ValidationException(Translator::translate('validation.receive_image'), ['image' => Translator::translate('validation.check_file')]);
        }

        if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
            $maxMegabytes = round(UPLOAD_MAX_BYTES / 1048576, 2);
            throw new ValidationException(Translator::translate('validation.image_too_large', ['size' => $maxMegabytes]), [
                'image' => Translator::translate('validation.image_size'),
            ]);
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $source = (string) ($file['tmp_name'] ?? '');
        if (!isset(UPLOAD_IMAGE_TYPES[$ext]) || !is_uploaded_file($source)
            || (new finfo(FILEINFO_MIME_TYPE))->file($source) !== UPLOAD_IMAGE_TYPES[$ext]) {
            throw new InvalidDataException(
                Translator::translate('validation.image_format', ['types' => implode(', ', array_keys(UPLOAD_IMAGE_TYPES))])
            );
        }

        if (!is_dir(UPLOAD_PATH) && !mkdir(UPLOAD_PATH, 0775, true) && !is_dir(UPLOAD_PATH)) {
            throw new InvalidDataException(Translator::translate('validation.create_image_directory'));
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = UPLOAD_PATH . '/' . $filename;

        if (!move_uploaded_file($source, $target)) {
            throw new InvalidDataException(Translator::translate('validation.save_image'));
        }

        if ($this->pendingFiles !== null) {
            $this->pendingFiles[] = $target;
        }
        return 'assets/uploads/' . $filename;
    }

    /**
     * Upload nhiều file từ input multiple (gallery[]).
     *
     * @param array<string, mixed>|null $files
     * @return string[]
     */
    public function uploadMultiple(?array $files): array
    {
        if (empty($files) || !is_array($files['name'] ?? null)) {
            return [];
        }

        $paths = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $single = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];
            $uploaded = $this->upload($single);
            if ($uploaded !== null) {
                $paths[] = $uploaded;
            }
        }

        return $paths;
    }
}
