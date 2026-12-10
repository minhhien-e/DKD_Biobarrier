<?php

class UploadService implements ImageUploader
{
    /** @var string[] */
    private array $allowedExtensions;
    private int $maxBytes;

    public function __construct()
    {
        $this->allowedExtensions = UPLOAD_ALLOWED_EXTENSIONS;
        $this->maxBytes = UPLOAD_MAX_BYTES;
    }

    /**
     * Upload 1 file ảnh vào assets/uploads/ và trả về đường dẫn tương đối (assets/uploads/...).
     *
     * @param array<string, mixed>|null $file
     */
    public function upload(?array $file): ?string
    {
        if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        if (($file['size'] ?? 0) > $this->maxBytes) {
            $maxMegabytes = rtrim(rtrim(number_format($this->maxBytes / 1024 / 1024, 2, '.', ''), '0'), '.');
            throw new ValidationException("Ảnh vượt quá dung lượng tối đa {$maxMegabytes}MB.", [
                'image' => 'Dung lượng ảnh vượt quá giới hạn cho phép.',
            ]);
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions, true)) {
            throw new InvalidDataException(
                'Định dạng ảnh không hợp lệ (chỉ hỗ trợ ' . implode(', ', $this->allowedExtensions) . ').'
            );
        }

        $uploadDir = ROOT_PATH . '/assets/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $uploadDir . '/' . $filename;

        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new InvalidDataException('Không thể lưu file tải lên.');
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
