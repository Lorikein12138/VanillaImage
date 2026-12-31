<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Models\Image;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        $images = Image::query()
            ->publicGallery()
            ->with(['user', 'group', 'strategy'])
            ->latest()->orderByDesc('id')
            ->simplePaginate(40);
        return view('common.gallery', compact('images'));
    }
}
