<?php

namespace Platform\Media\Livewire\Upload;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Validate;
use Platform\Media\Contracts\MediaServiceInterface;

class Index extends Component
{
    use WithFileUploads;

    #[Validate('file|max:51200')] // 50MB max
    public $uploadedFile;

    #[Validate(['uploadedFiles.*' => 'file|max:51200'])]
    public $uploadedFiles = [];

    public $uploadProgress = 0;
    public $isUploading = false;
    public $uploadType = 'pool'; // 'pool' oder 'context'
    public $context = '';

    protected MediaServiceInterface $mediaService;

    public function boot(MediaServiceInterface $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    public function render()
    {
        return view('media::livewire.upload.index')->layout('platform::layouts.app');
    }

    public function uploadToPool()
    {
        // Verschiedene Logging-Methoden testen
        \Log::info('UploadComponent: uploadToPool started');
        \Log::debug('UploadComponent: Debug message');
        \Log::warning('UploadComponent: Warning message');
        
        // Auch direkt in die Datei schreiben
        file_put_contents(storage_path('logs/media-upload.log'), 
            date('Y-m-d H:i:s') . ' - UploadComponent: uploadToPool started' . PHP_EOL, 
            FILE_APPEND
        );

        $this->validate([
            'uploadedFile' => 'required|file|max:51200',
        ]);

        file_put_contents(storage_path('logs/media-upload.log'), 
            date('Y-m-d H:i:s') . ' - UploadComponent: Validation passed - ' . 
            $this->uploadedFile->getClientOriginalName() . PHP_EOL, 
            FILE_APPEND
        );

        \Log::info('UploadComponent: Validation passed', [
            'filename' => $this->uploadedFile->getClientOriginalName(),
            'size' => $this->uploadedFile->getSize(),
            'mime_type' => $this->uploadedFile->getMimeType()
        ]);

        try {
            $this->isUploading = true;
            
            file_put_contents(storage_path('logs/media-upload.log'), 
                date('Y-m-d H:i:s') . ' - UploadComponent: Starting upload to pool' . PHP_EOL, 
                FILE_APPEND
            );
            
            \Log::info('UploadComponent: Starting upload to pool');
            
            // Datei in Pool hochladen
            $mediaFile = $this->mediaService->storeToPool($this->uploadedFile);
            
            file_put_contents(storage_path('logs/media-upload.log'), 
                date('Y-m-d H:i:s') . ' - UploadComponent: Upload successful - ID: ' . $mediaFile->id . PHP_EOL, 
                FILE_APPEND
            );
            
            \Log::info('UploadComponent: Upload to pool successful', [
                'media_file_id' => $mediaFile->id,
                'path' => $mediaFile->path
            ]);
            
            $this->uploadedFile = null;
            $this->isUploading = false;
            
            // Erfolg-Message
            session()->flash('message', 'Datei erfolgreich in den Media Pool hochgeladen!');
            
            \Log::info('UploadComponent: Redirecting to dashboard');
            
            // Zurück zum Dashboard
            return $this->redirect(route('media.dashboard'));
            
        } catch (\Exception $e) {
            file_put_contents(storage_path('logs/media-upload.log'), 
                date('Y-m-d H:i:s') . ' - UploadComponent: ERROR - ' . $e->getMessage() . PHP_EOL, 
                FILE_APPEND
            );
            
            \Log::error('UploadComponent: Upload to pool failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            $this->isUploading = false;
            session()->flash('error', 'Fehler beim Upload: ' . $e->getMessage());
        }
    }

    public function uploadToContext()
    {
        $this->validate([
            'uploadedFile' => 'required|file|max:51200',
            'context' => 'required|string|min:2',
        ]);

        try {
            $this->isUploading = true;
            
            // Datei in Kontext hochladen
            $mediaFile = $this->mediaService->uploadToContext($this->uploadedFile, $this->context);
            
            $this->uploadedFile = null;
            $this->context = '';
            $this->isUploading = false;
            
            // Erfolg-Message
            session()->flash('message', 'Datei erfolgreich in Kontext hochgeladen!');
            
            // Zurück zum Dashboard
            return $this->redirect(route('media.dashboard'));
            
        } catch (\Exception $e) {
            $this->isUploading = false;
            session()->flash('error', 'Fehler beim Upload: ' . $e->getMessage());
        }
    }

    public function uploadMultipleToPool()
    {
        $this->validate([
            'uploadedFiles' => 'required|array|min:1',
            'uploadedFiles.*' => 'file|max:51200',
        ]);

        try {
            $this->isUploading = true;
            $uploadedCount = 0;
            
            foreach ($this->uploadedFiles as $file) {
                $this->mediaService->storeToPool($file);
                $uploadedCount++;
            }
            
            $this->uploadedFiles = [];
            $this->isUploading = false;
            
            // Erfolg-Message
            session()->flash('message', "{$uploadedCount} Dateien erfolgreich in den Media Pool hochgeladen!");
            
            // Zurück zum Dashboard
            return $this->redirect(route('media.dashboard'));
            
        } catch (\Exception $e) {
            $this->isUploading = false;
            session()->flash('error', 'Fehler beim Upload: ' . $e->getMessage());
        }
    }

    public function updatedUploadedFile()
    {
        file_put_contents(storage_path('logs/media-upload.log'), 
            date('Y-m-d H:i:s') . ' - UploadComponent: File selected - ' . 
            ($this->uploadedFile ? $this->uploadedFile->getClientOriginalName() : 'null') . PHP_EOL, 
            FILE_APPEND
        );
        
        $this->resetErrorBag();
    }

    public function updatedUploadedFiles()
    {
        file_put_contents(storage_path('logs/media-upload.log'), 
            date('Y-m-d H:i:s') . ' - UploadComponent: Multiple files selected - Count: ' . count($this->uploadedFiles) . PHP_EOL, 
            FILE_APPEND
        );
        
        $this->resetErrorBag();
    }

    public function testLogging()
    {
        file_put_contents(storage_path('logs/media-upload.log'), 
            date('Y-m-d H:i:s') . ' - UploadComponent: Test logging method called' . PHP_EOL, 
            FILE_APPEND
        );
        
        \Log::info('UploadComponent: Test logging method called');
        
        session()->flash('message', 'Test logging erfolgreich!');
    }
}
