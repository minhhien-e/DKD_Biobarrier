<?php

class UploadService
{
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];
    private const MAX_BYTES = 5 * 1024 * 1024; // 5MB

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

        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new RuntimeException('Ảnh vượt quá dung lượng tối đa 5MB.');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            throw new RuntimeException('Định dạng ảnh không hợp lệ (chỉ hỗ trợ jpg, png, webp, svg, gif).');
        }

        $uploadDir = ROOT_PATH . '/assets/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $uploadDir . '/' . $filename;

        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new RuntimeException('Không thể lưu file tải lên.');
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
