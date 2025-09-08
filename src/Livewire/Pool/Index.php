<?php

namespace Platform\Media\Livewire\Pool;

use Livewire\Component;
use Livewire\WithPagination;
use Platform\Media\Models\MediaFile;
use Platform\Media\Contracts\MediaServiceInterface;

class Index extends Component
{
    use WithPagination;

    // Tabs für Dateitypen
    public $activeTab = 'all';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';
    public $search = '';

    protected MediaServiceInterface $mediaService;

    public function boot(MediaServiceInterface $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    public function render()
    {
        $query = MediaFile::poolFiles()->currentTeam();

        // Tab-Filter
        if ($this->activeTab !== 'all') {
            $query = match($this->activeTab) {
                'images' => $query->images(),
                'videos' => $query->videos(),
                'documents' => $query->documents(),
                'audio' => $query->audio(),
                'archives' => $query->whereHas('mimeType', function($q) {
                    $q->where('mime_type', 'like', '%zip%')
                      ->orWhere('mime_type', 'like', '%rar%')
                      ->orWhere('mime_type', 'like', '%tar%')
                      ->orWhere('mime_type', 'like', '%7z%');
                }),
                default => $query
            };
        }

        // Suche
        if ($this->search) {
            $query->where('original_name', 'like', '%' . $this->search . '%');
        }

        // Sortierung
        $query->orderBy($this->sortBy, $this->sortDirection);

        $files = $query->paginate(config('media.pagination.pool_per_page', 50));

        return view('media::livewire.pool.index', [
            'files' => $files,
            'tabs' => [
                ['value' => 'all', 'label' => 'Alle', 'count' => MediaFile::poolFiles()->currentTeam()->count()],
                ['value' => 'images', 'label' => 'Bilder', 'count' => MediaFile::poolFiles()->currentTeam()->images()->count()],
                ['value' => 'videos', 'label' => 'Videos', 'count' => MediaFile::poolFiles()->currentTeam()->videos()->count()],
                ['value' => 'documents', 'label' => 'Dokumente', 'count' => MediaFile::poolFiles()->currentTeam()->documents()->count()],
                ['value' => 'audio', 'label' => 'Audio', 'count' => MediaFile::poolFiles()->currentTeam()->audio()->count()],
                ['value' => 'archives', 'label' => 'Archive', 'count' => MediaFile::poolFiles()->currentTeam()->whereHas('mimeType', function($q) {
                    $q->where('mime_type', 'like', '%zip%')
                      ->orWhere('mime_type', 'like', '%rar%')
                      ->orWhere('mime_type', 'like', '%tar%')
                      ->orWhere('mime_type', 'like', '%7z%');
                })->count()],
            ],
            'sortOptions' => [
                ['value' => 'created_at', 'label' => 'Hochgeladen'],
                ['value' => 'original_name', 'label' => 'Name'],
                ['value' => 'file_size', 'label' => 'Größe'],
                ['value' => 'updated_at', 'label' => 'Geändert'],
            ]
        ])->layout('platform::layouts.app');
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function setSort($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }
}
