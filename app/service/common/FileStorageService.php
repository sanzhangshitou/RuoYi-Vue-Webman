<?php

declare(strict_types=1);

namespace app\service\common;

use RuntimeException;
use support\exception\BusinessException;
use Webman\Http\UploadFile;

final class FileStorageService
{
    /**
     * @param list<string>|null $allowedExtensions
     *
     * @return array{path: string, url: string, name: string, originalName: string}
     */
    public function store(UploadFile $file, string $directory, ?array $allowedExtensions = null): array
    {
        if (!$file->isValid()) {
            throw new BusinessException('文件上传失败');
        }
        $maxSize = (int) config('ruoyi.storage.max_size', 10 * 1024 * 1024);
        if ($file->getSize() > $maxSize) {
            throw new BusinessException('上传文件大小不能超过' . intdiv($maxSize, 1024 * 1024) . 'MB');
        }

        $extension = strtolower($file->getUploadExtension());
        $allowed = $allowedExtensions ?? (array) config('ruoyi.storage.extensions', []);
        if (!in_array($extension, array_map('strtolower', $allowed), true)) {
            throw new BusinessException('不允许上传该类型文件');
        }

        $directory = trim(str_replace(['..', '\\'], '', $directory), '/');
        if (!preg_match('/^[a-z0-9_\/-]+$/i', $directory)) {
            throw new BusinessException('上传目录不合法');
        }
        $targetDirectory = $this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directory);
        if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0775, true) && !is_dir($targetDirectory)) {
            throw new RuntimeException('Unable to create upload directory');
        }

        $name = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $file->move($targetDirectory . DIRECTORY_SEPARATOR . $name);
        $url = rtrim((string) config('ruoyi.storage.url_prefix', '/uploads'), '/')
            . '/' . ($directory !== '' ? $directory . '/' : '') . $name;

        return [
            'path' => $targetDirectory . DIRECTORY_SEPARATOR . $name,
            'url' => $url,
            'name' => $name,
            'originalName' => (string) $file->getUploadName(),
        ];
    }

    /**
     * @return array{path: string, url: string, name: string, originalName: string}
     */
    public function storeImage(UploadFile $file, string $directory = 'avatar'): array
    {
        $result = $this->store(
            $file,
            $directory,
            (array) config('ruoyi.storage.image_extensions', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']),
        );
        $imageInfo = @getimagesize($result['path']);
        if ($imageInfo === false) {
            @unlink($result['path']);
            throw new BusinessException('上传文件不是有效图片');
        }

        return $result;
    }

    public function deleteByUrl(?string $url): void
    {
        if ($url === null || $url === '') {
            return;
        }
        $prefix = rtrim((string) config('ruoyi.storage.url_prefix', '/uploads'), '/') . '/';
        if (!str_starts_with($url, $prefix)) {
            return;
        }
        $relative = substr($url, strlen($prefix));
        $path = realpath($this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        $root = realpath($this->root());
        if ($path !== false && $root !== false && str_starts_with($path, $root)) {
            @unlink($path);
        }
    }

    public function resolveDownload(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $prefix = trim((string) config('ruoyi.storage.url_prefix', '/uploads'), '/') . '/';
        if (str_starts_with($relativePath, $prefix)) {
            $relativePath = substr($relativePath, strlen($prefix));
        }
        $path = realpath($this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
        $root = realpath($this->root());
        if ($path === false || $root === false || !str_starts_with($path, $root) || !is_file($path)) {
            throw new BusinessException('文件不存在或路径不合法');
        }

        return $path;
    }

    private function root(): string
    {
        $root = rtrim((string) config('ruoyi.storage.root'), DIRECTORY_SEPARATOR);
        if (!is_dir($root) && !mkdir($root, 0775, true) && !is_dir($root)) {
            throw new RuntimeException('Unable to create upload root');
        }

        return $root;
    }
}
