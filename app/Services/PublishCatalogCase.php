<?php

namespace App\Services;

use App\Models\BookPage;
use App\Models\PublicCatalogCase;
use App\Models\PublicCatalogRevision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PublishCatalogCase
{
    public function publish(PublicCatalogCase $case): PublicCatalogRevision
    {
        return DB::transaction(function () use ($case): PublicCatalogRevision {
            $locked = PublicCatalogCase::lockForUpdate()->findOrFail($case->id);
            $edition = $locked->edition()->lockForUpdate()->firstOrFail();
            abort_unless($edition->status === 'practice' && !$edition->assignable, 409);
            $draft = $edition->catalog['drafts'][$locked->case_key] ?? null;
            abort_if(!$draft, 404);
            $data = app(CatalogDraft::class)->validate($draft, $edition);
            $pages = $edition->pages()->get()->keyBy('number');
            foreach ($data['pages'] as $i => $page) {
                $source = $pages->get($page['number']);
                $data['pages'][$i]['image'] = $source ? $this->snapshot($source) : null;
            }
            $data = ['id' => $locked->case_key, 'book_version' => $edition->slug] + $data;
            $hash = hash('sha256', json_encode($this->canonical($data), JSON_THROW_ON_ERROR));
            $last = $locked->revisions()->latest('revision')->first();
            if ($last?->content_hash !== $hash) {
                $number = ($last?->revision ?? 0) + 1;
                $data['revision'] = $number;
                foreach ($data['pages'] as $i => $page) {
                    if ($page['image']) {
                        $data['pages'][$i]['image']['url'] = route('api.catalog.image', [$locked->case_key, $number, $page['id']], false);
                    }
                }
                $last = $locked->revisions()->create([
                    'book_version_id' => $edition->id, 'revision' => $number,
                    'content_hash' => $hash, 'payload' => $data, 'published_at' => now(),
                ]);
            }
            $locked->current()->associate($last);
            $locked->save();

            return $last;
        });
    }

    private function canonical(array $items): array
    {
        if (!array_is_list($items)) {
            ksort($items);
        }

        return array_map(fn (mixed $v): mixed => is_array($v) ? $this->canonical($v) : $v, $items);
    }

    private function snapshot(BookPage $page): array
    {
        $disk = Storage::disk('local');
        $path = $page->image_path;
        if (!$disk->exists($path) || $disk->size($path) > 20 * 1024 * 1024) {
            throw ValidationException::withMessages(['image' => "Gambar p{$page->number} hilang atau melebihi 20 MiB."]);
        }
        $bytes = $disk->get($path);
        $size = $bytes ? getimagesizefromstring($bytes) : false;
        if (!$size || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['image' => "Format gambar p{$page->number} tidak sesuai."]);
        }
        $hash = hash('sha256', $bytes);
        $target = 'catalog-media/'.$hash;
        if (!$disk->exists($target) && !$disk->put($target, $bytes)) {
            throw new RuntimeException("Gagal menyimpan snapshot p{$page->number}.");
        }

        return ['sha256' => $hash, 'byte_length' => strlen($bytes), 'width' => $size[0], 'height' => $size[1]];
    }
}
