<?php

namespace Platform\Media\Livewire;

use Livewire\Component;

class Sidebar extends Component
{
    public function render()
    {
        return view('media::livewire.sidebar')->layout('platform::layouts.app');
    }
}