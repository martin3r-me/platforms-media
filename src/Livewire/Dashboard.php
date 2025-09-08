<?php

namespace Platform\Media\Livewire;

use Livewire\Component;
use Platform\Media\Models\MediaFile;

class Dashboard extends Component
{
    public $perspective = 'overview';

    public function render()
    {
        // Statistiken für Dashboard
        $totalFiles = MediaFile::currentTeam()->count();
        $totalImages = MediaFile::currentTeam()->images()->count();
        $totalVideos = MediaFile::currentTeam()->videos()->count();
        $totalDocuments = MediaFile::currentTeam()->documents()->count();
        $totalAudio = MediaFile::currentTeam()->audio()->count();
        $poolFiles = MediaFile::currentTeam()->poolFiles()->count();
        
        // Neueste Dateien
        $recentFiles = MediaFile::with('mimeType')
            ->currentTeam()
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('media::livewire.dashboard', [
            'perspective' => $this->perspective,
            'totalFiles' => $totalFiles,
            'totalImages' => $totalImages,
            'totalVideos' => $totalVideos,
            'totalDocuments' => $totalDocuments,
            'totalAudio' => $totalAudio,
            'poolFiles' => $poolFiles,
            'recentFiles' => $recentFiles,
        ])->layout('platform::layouts.app');
    }
}