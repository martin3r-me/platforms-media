<?php

namespace Platform\Media\Livewire\Files;

use Livewire\Component;
use Platform\Media\Models\MediaFile;
use Platform\Media\Services\MediaService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class Show extends Component
{
    public MediaFile $mediaFile;

    public function mount(MediaFile $mediaFile)
    {
        $this->mediaFile = $mediaFile;
    }

    public function deleteFile()
    {
        try {
            // Datei vom Storage löschen
            if (Storage::disk($this->mediaFile->disk)->exists($this->mediaFile->path)) {
                Storage::disk($this->mediaFile->disk)->delete($this->mediaFile->path);
            }

            // Alle Bildvarianten löschen
            foreach ($this->mediaFile->imageVariants as $variant) {
                if (Storage::disk($this->mediaFile->disk)->exists($variant->file_path)) {
                    Storage::disk($this->mediaFile->disk)->delete($variant->file_path);
                }
                $variant->delete();
            }

            // Alle Attachments löschen
            $this->mediaFile->attachments()->delete();

            // MediaFile löschen
            $this->mediaFile->delete();

            // Erfolgsmeldung und Weiterleitung
            session()->flash('success', 'Datei wurde erfolgreich gelöscht.');
            
            // Zurück zum Media Pool mit wire:navigate
            return $this->redirect(route('media.pool'), navigate: true);

        } catch (\Exception $e) {
            Log::error('Fehler beim Löschen der Datei', [
                'media_file_id' => $this->mediaFile->id,
                'error' => $e->getMessage()
            ]);
            
            session()->flash('error', 'Fehler beim Löschen der Datei: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('media::livewire.files.show', [
            'mediaFile' => $this->mediaFile,
        ])->layout('platform::layouts.app');
    }
}
