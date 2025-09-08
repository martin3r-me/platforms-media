<?php

namespace Platform\Media\Livewire\Pool;

use Livewire\Component;
use Platform\Media\Models\MediaFile;

class Show extends Component
{
    public MediaFile $mediaFile;

    public function mount(MediaFile $mediaFile)
    {
        $this->mediaFile = $mediaFile;
    }

    public function render()
    {
        return view('media::livewire.pool.show', [
            'mediaFile' => $this->mediaFile,
        ])->layout('platform::layouts.app');
    }
}
