<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AppReleaseStore
{
    private const META_PATH = 'app_releases/releases.json';
    private const FILES_DIR = 'app_releases/files';

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $data = $this->readMetadata();

        return $data['releases'];
    }

    /** @return array<string, mixed>|null */
    public function active(): ?array
    {
        $data = $this->readMetadata();
        $activeId = $data['active_id'] ?? null;
        if (!$activeId) {
            return null;
        }
        foreach ($data['releases'] as $release) {
            if (($release['id'] ?? null) === $activeId) {
                return $release;
            }
        }

        return null;
    }

    public function activeId(): ?string
    {
        return $this->readMetadata()['active_id'] ?? null;
    }

    /** @return array<string, mixed> */
    public function addUpload(string $version, UploadedFile $file, ?string $notes, string $uploader, bool $activate = true): array
    {
        $id = (string) Str::ulid();
        $safeVersion = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($version)), '.-') ?: 'release';
        $storedName = "{$id}-molecular-seal-{$safeVersion}.apk";
        $storedPath = $file->storeAs(self::FILES_DIR, $storedName, 'local');
        if (!$storedPath) {
            throw new RuntimeException('Berkas APK gagal disimpan ke penyimpanan server.');
        }

        $absolute = Storage::disk('local')->path($storedPath);
        $size = is_file($absolute) ? (int) filesize($absolute) : (int) $file->getSize();
        $sha256 = is_file($absolute) ? hash_file('sha256', $absolute) : null;

        $release = [
            'id' => $id,
            'version' => trim($version),
            'source' => 'upload',
            'file_path' => $storedPath,
            'download_filename' => "MolecularSeal-{$safeVersion}.apk",
            'external_url' => null,
            'size_bytes' => $size,
            'size_label' => self::formatBytes($size),
            'sha256' => $sha256,
            'notes' => trim((string) $notes),
            'downloads' => 0,
            'uploaded_by' => $uploader,
            'published_at' => now()->toIso8601String(),
        ];

        $this->mutate(function (array $data) use ($release, $activate): array {
            array_unshift($data['releases'], $release);
            if ($activate || empty($data['active_id'])) {
                $data['active_id'] = $release['id'];
            }

            return $data;
        });

        return $release;
    }

    /** @return array<string, mixed> */
    public function addExternal(string $version, string $url, ?string $notes, ?string $sizeLabel, string $uploader, bool $activate = true): array
    {
        $id = (string) Str::ulid();
        $safeVersion = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($version)), '.-') ?: 'release';

        $release = [
            'id' => $id,
            'version' => trim($version),
            'source' => 'external',
            'file_path' => null,
            'download_filename' => "MolecularSeal-{$safeVersion}.apk",
            'external_url' => trim($url),
            'size_bytes' => null,
            'size_label' => trim((string) $sizeLabel) !== '' ? trim((string) $sizeLabel) : 'Tautan eksternal',
            'sha256' => null,
            'notes' => trim((string) $notes),
            'downloads' => 0,
            'uploaded_by' => $uploader,
            'published_at' => now()->toIso8601String(),
        ];

        $this->mutate(function (array $data) use ($release, $activate): array {
            array_unshift($data['releases'], $release);
            if ($activate || empty($data['active_id'])) {
                $data['active_id'] = $release['id'];
            }

            return $data;
        });

        return $release;
    }

    public function activate(string $id): bool
    {
        $found = false;
        $this->mutate(function (array $data) use ($id, &$found): array {
            foreach ($data['releases'] as $release) {
                if (($release['id'] ?? null) === $id) {
                    $data['active_id'] = $id;
                    $found = true;
                    break;
                }
            }

            return $data;
        });

        return $found;
    }

    public function delete(string $id): bool
    {
        $removed = null;
        $this->mutate(function (array $data) use ($id, &$removed): array {
            $kept = [];
            foreach ($data['releases'] as $release) {
                if (($release['id'] ?? null) === $id) {
                    $removed = $release;
                    continue;
                }
                $kept[] = $release;
            }
            $data['releases'] = $kept;
            if (($data['active_id'] ?? null) === $id) {
                $data['active_id'] = $kept[0]['id'] ?? null;
            }

            return $data;
        });

        if ($removed && !empty($removed['file_path'])) {
            Storage::disk('local')->delete($removed['file_path']);
        }

        return $removed !== null;
    }

    public function recordDownload(string $id): void
    {
        $this->mutate(function (array $data) use ($id): array {
            foreach ($data['releases'] as &$release) {
                if (($release['id'] ?? null) === $id) {
                    $release['downloads'] = (int) ($release['downloads'] ?? 0) + 1;
                    break;
                }
            }

            return $data;
        });
    }

    public static function formatBytes(?int $bytes): string
    {
        if ($bytes === null || $bytes <= 0) {
            return '-';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return number_format($value, $i >= 2 ? 1 : 0).' '.$units[$i];
    }

    /** @return array{active_id: ?string, releases: list<array<string, mixed>>} */
    private function readMetadata(): array
    {
        if (!Storage::disk('local')->exists(self::META_PATH)) {
            return ['active_id' => null, 'releases' => []];
        }
        $raw = Storage::disk('local')->get(self::META_PATH);
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded) || !isset($decoded['releases']) || !is_array($decoded['releases'])) {
            return ['active_id' => null, 'releases' => []];
        }

        return [
            'active_id' => is_string($decoded['active_id'] ?? null) ? $decoded['active_id'] : null,
            'releases' => array_values($decoded['releases']),
        ];
    }

    /** @param callable(array{active_id: ?string, releases: list<array<string, mixed>>}): array{active_id: ?string, releases: list<array<string, mixed>>} $mutator */
    private function mutate(callable $mutator): void
    {
        Storage::disk('local')->makeDirectory('app_releases');
        $path = Storage::disk('local')->path(self::META_PATH);
        $handle = fopen($path, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka berkas metadata rilis aplikasi.');
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Gagal mengunci berkas metadata rilis aplikasi.');
            }
            $raw = stream_get_contents($handle);
            $decoded = $raw !== false && $raw !== '' ? json_decode($raw, true) : null;
            $state = is_array($decoded) && is_array($decoded['releases'] ?? null)
                ? [
                    'active_id' => is_string($decoded['active_id'] ?? null) ? $decoded['active_id'] : null,
                    'releases' => array_values($decoded['releases']),
                ]
                : ['active_id' => null, 'releases' => []];

            $next = $mutator($state);
            $encoded = json_encode($next, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, (string) $encoded);
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }
}
