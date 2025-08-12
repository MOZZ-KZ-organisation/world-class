<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;
use Illuminate\Support\Facades\Storage;
use App\Models\NewsImage;

class VoyagerNewsController extends VoyagerBaseController
{
    public function store(Request $request)
    {
        $news = parent::store($request);
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('news', 'public');
                NewsImage::create([
                    'news_id' => $news->id,
                    'path' => $path
                ]);
            }
        }
        return $news;
    }

    public function update(Request $request, $id)
    {
        $news = parent::update($request, $id);
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('news', 'public');
                NewsImage::create([
                    'news_id' => $news->id,
                    'path' => $path
                ]);
            }
        }
        if ($request->has('delete_images')) {
            foreach ($request->delete_images as $imageId) {
                $image = NewsImage::find($imageId);
                if ($image) {
                    Storage::disk('public')->delete($image->path);
                    $image->delete();
                }
            }
        }
        return $news;
    }
}
