<?php

use Illuminate\Support\Facades\Route;
use Platform\Media\Livewire\Dashboard;
use Platform\Media\Livewire\Sidebar;
use Platform\Media\Livewire\Pool\Index as PoolIndex;
use Platform\Media\Livewire\Pool\Show as PoolShow;
use Platform\Media\Livewire\Upload\Index as UploadIndex;
use Platform\Media\Livewire\Files\Show as FilesShow;
use Platform\Media\Models\MediaFile;
use Illuminate\Support\Facades\Storage;

// Dashboard
Route::get('/', Dashboard::class)->name('media.dashboard');

// Media Pool
Route::get('/pool', PoolIndex::class)->name('media.pool');

// Upload
Route::get('/upload', UploadIndex::class)->name('media.upload');

// File Details (eine Route für alle Dateien)
Route::get('/files/{mediaFile}', FilesShow::class)->name('media.files.show');

// Public File Access (nur für Pool-Dateien)
Route::get('/files/{mediaFile}/download', function (MediaFile $mediaFile) {
    // Nur Pool-Dateien können heruntergeladen werden
    if (!$mediaFile->is_pool_file) {
        abort(403, 'Nur Pool-Dateien können heruntergeladen werden');
    }
    
    // Prüfe ob Datei existiert
    if (!Storage::disk($mediaFile->disk)->exists($mediaFile->path)) {
        abort(404, 'Datei nicht gefunden');
    }
    
    // Download mit originalem Namen
    return Storage::disk($mediaFile->disk)->download(
        $mediaFile->path, 
        $mediaFile->original_name
    );
})->name('media.files.download');

// Public Image Access (nur für Pool-Bilder)
Route::get('/images/{mediaFile}', function (MediaFile $mediaFile) {
    // Nur Pool-Bilder können öffentlich angezeigt werden
    if (!$mediaFile->is_pool_file || !$mediaFile->isImage()) {
        abort(403, 'Nur Pool-Bilder können öffentlich angezeigt werden');
    }
    
    // Prüfe ob Datei existiert
    if (!Storage::disk($mediaFile->disk)->exists($mediaFile->path)) {
        abort(404, 'Bild nicht gefunden');
    }
    
    // Lade Datei und sende als Response
    $file = Storage::disk($mediaFile->disk)->get($mediaFile->path);
    $mimeType = $mediaFile->mimeType->mime_type;
    
    return response($file, 200, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=3600', // 1 Stunde Cache
    ]);
})->name('media.images.show');

// Public Variant Access (nur für Pool-Bildvarianten)
Route::get('/variants/{mediaFile}/{variant}', function (MediaFile $mediaFile, string $variant) {
    // Nur Pool-Bildvarianten können heruntergeladen werden
    if (!$mediaFile->is_pool_file || !$mediaFile->isImage()) {
        abort(403, 'Nur Pool-Bildvarianten können heruntergeladen werden');
    }
    
    // Variante finden
    $imageVariant = $mediaFile->imageVariants()->where('variant_name', $variant)->first();
    if (!$imageVariant) {
        abort(404, 'Bildvariante nicht gefunden');
    }
    
    // Prüfe ob Variante-Datei existiert
    if (!Storage::disk($mediaFile->disk)->exists($imageVariant->file_path)) {
        abort(404, 'Bildvariante-Datei nicht gefunden');
    }
    
    // Download mit beschreibendem Namen
    $downloadName = $mediaFile->original_name . '_' . $variant . '.' . $imageVariant->format;
    
    return Storage::disk($mediaFile->disk)->download(
        $imageVariant->file_path, 
        $downloadName
    );
})->name('media.variants.download');



