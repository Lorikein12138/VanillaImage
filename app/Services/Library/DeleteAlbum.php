<?php

namespace App\Services\Library;

use App\Models\Strategy;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteAlbum
{
    public function execute(User $user, string $id): bool
    {
        if (! ctype_digit($id)) {
            return false;
        }

        return DB::transaction(function () use ($user, $id) {
            Strategy::lockStorage();
            $album = $user->albums()->lockForUpdate()->find($id);
            if (! $album) {
                return false;
            }

            $user->images()->where('album_id', $album->id)->update(['album_id' => null]);
            $album->delete();
            $user->album_num = $user->albums()->count();
            $user->saveOrFail();

            return true;
        }, 3);
    }
}
