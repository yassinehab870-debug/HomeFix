<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use Closure;
use RuntimeException;

/**
 * Stores request photos (D4): at most 3 per request, JPG/PNG/WebP up to 5 MB, type checked
 * from the file contents with finfo, saved under a random 32-hex name. Validation runs
 * before this class is called (Validator rules image|max_file_size).
 */
final class UploadService
{
    public const MAX_FILES = 3;
    public const MAX_ID_FILES = 2;
    public const MAX_KB = 5120;

    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private Closure $mover;

    /** @param Closure(string, string): bool|null $mover moves a file; tests replace move_uploaded_file */
    public function __construct(private string $directory, ?Closure $mover = null)
    {
        $this->mover = $mover ?? static fn (string $from, string $to): bool => move_uploaded_file($from, $to);
    }

    /** Public URL path of a stored file, relative to the app root. */
    public static function publicPath(string $fileName): string
    {
        return 'uploads/requests/' . rawurlencode($fileName);
    }

    /** Public URL path of a stored technician ID photo, relative to the app root. */
    public static function technicianIdPublicPath(string $fileName): string
    {
        return 'uploads/technician-ids/' . rawurlencode($fileName);
    }

    /**
     * Move validated uploads into the directory. If one fails, the ones already moved are removed.
     *
     * @param array<int, array{name: string, tmp_name: string, size: int}> $files as from Validator::normalizeFiles
     * @return array<int, array{file_path: string, original_name: string, mime: string, size_bytes: int}>
     */
    public function store(array $files): array
    {
        $stored = [];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        try {
            foreach ($files as $file) {
                $mime = (string) $finfo->file($file['tmp_name']);
                if (!isset(self::EXTENSIONS[$mime]) || !in_array($mime, Validator::IMAGE_MIME_TYPES, true)) {
                    throw new RuntimeException('Unsupported upload type ' . $mime);
                }
                $name = bin2hex(random_bytes(16)) . '.' . self::EXTENSIONS[$mime];
                if (!($this->mover)($file['tmp_name'], $this->directory . DIRECTORY_SEPARATOR . $name)) {
                    throw new RuntimeException('Could not save the uploaded file.');
                }
                $stored[] = [
                    'file_path'     => $name,
                    'original_name' => mb_substr(basename($file['name']), 0, 255),
                    'mime'          => $mime,
                    'size_bytes'    => (int) $file['size'],
                ];
            }
        } catch (\Throwable $e) {
            $this->delete(array_column($stored, 'file_path'));
            throw $e;
        }
        return $stored;
    }

    /** @param string[] $fileNames stored names; anything that is not a plain stored name is ignored */
    public function delete(array $fileNames): void
    {
        foreach ($fileNames as $name) {
            if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) !== 1) {
                continue;
            }
            $path = $this->directory . DIRECTORY_SEPARATOR . $name;
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
