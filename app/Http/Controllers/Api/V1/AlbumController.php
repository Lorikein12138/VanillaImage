<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\User;
use App\Services\Library\DeleteAlbum;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AlbumController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $albums = $user->albums()->filter($request)->paginate(40, Album::LIST_COLUMNS);

        return $this->success('success', $albums);
    }

    public function destroy(Request $request, DeleteAlbum $deleteAlbum): Response
    {
        $deleteAlbum->execute($request->user(), $request->route('id'));

        return $this->success('删除成功');
    }
}
