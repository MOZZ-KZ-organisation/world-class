<?php

namespace App\Http\Controllers;

use App\Models\LockerPriceDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LockerPriceDocumentController extends Controller
{
    public function myClubDocument(Request $request)
    {
        $user = $request->user();
        $club = $user->club();
        if (!$club) {
            return response()->json([
                'message' => 'Клуб не найден'
            ], 404);
        }
        $document = LockerPriceDocument::where('onec_club_uid',$club->onec_uid)->first();
        if (!$document) {
            return response()->json([
                'message' => 'Документ с ценами не найден'
            ], 404);
        }
         $files = json_decode($document->file_path, true);
        if (!$files || !isset($files[0]['download_link'])) {
            return response()->json([
                'message' => 'Неверный формат файла'
            ], 500);
        }
        $fileUrl = url(Storage::url($files[0]['download_link']));
        return response()->json(['file_url' => $fileUrl]);
    }
}
