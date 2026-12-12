<?php

namespace App\Services\Library;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class MoveImages
{
    public function execute(User $user, array $ids, int $destination): bool
    {
        return DB::transaction(function () use ($user, $ids, $destination) {
            // A selection in the full library may span multiple source albums.
            $images = $user->images()->whereKey($ids)->orderBy('id')->lockForUpdate()->get(['id', 'album_id']);
            $affected = $images->pluck('album_id')->push($destination)->filter()->unique();
            $albums = $user->albums()->whereKey($affected)->orderBy('id')->lockForUpdate()->get();
            if ($destination && ! $albums->contains('id', $destination)) {
                return false;
            }

            $user->images()->whereKey($images->modelKeys())->update(['album_id' => $destination ?: null]);
            foreach ($albums as $album) {
                $album->image_num = $album->images()->count();
                $album->saveOrFail();
            }

            return true;
        }, 3);
    }
}
