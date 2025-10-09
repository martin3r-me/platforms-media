{{-- resources/views/vendor/media/livewire/sidebar-content.blade.php --}}
<div>
    {{-- Service Header --}}
    <x-sidebar-module-header module-name="Media Service" />
    
    {{-- Abschnitt: Allgemein --}}
    <div>
        <h4 x-show="!collapsed" class="p-3 text-sm italic text-secondary uppercase">Allgemein</h4>

        {{-- Dashboard --}}
        <a href="{{ route('media.dashboard') }}"
           class="relative d-flex items-center p-2 my-1 rounded-md font-medium transition"
           :class="[
               window.location.pathname === '/' || 
               window.location.pathname.endsWith('/media') || 
               window.location.pathname.endsWith('/media/') ||
               (window.location.pathname.split('/').length === 1 && window.location.pathname === '/')
                   ? 'bg-primary text-on-primary shadow-md'
                   : 'text-black hover:bg-primary-10 hover:text-primary hover:shadow-md',
               collapsed ? 'justify-center' : 'gap-3'
           ]"
           wire:navigate>
            <x-heroicon-o-photo class="w-6 h-6 flex-shrink-0"/>
            <span x-show="!collapsed" class="truncate">Dashboard</span>
        </a>

        {{-- Media Pool --}}
        <a href="{{ route('media.pool') }}"
           class="relative d-flex items-center p-2 my-1 rounded-md font-medium transition"
           :class="[
               window.location.pathname.includes('/pool') || 
               window.location.pathname.endsWith('/pool') ||
               window.location.pathname.endsWith('/pool/')
                   ? 'bg-primary text-on-primary shadow-md'
                   : 'text-black hover:bg-primary-10 hover:text-primary hover:shadow-md',
               collapsed ? 'justify-center' : 'gap-3'
           ]"
           wire:navigate>
            <x-heroicon-o-archive-box class="w-6 h-6 flex-shrink-0"/>
            <span x-show="!collapsed" class="truncate">Media Pool</span>
        </a>

        {{-- Upload --}}
        <a href="{{ route('media.upload') }}"
           class="relative d-flex items-center p-2 my-1 rounded-md font-medium transition"
           :class="[
               window.location.pathname.includes('/upload') || 
               window.location.pathname.endsWith('/upload') ||
               window.location.pathname.endsWith('/upload/')
                   ? 'bg-primary text-on-primary shadow-md'
                   : 'text-black hover:bg-primary-10 hover:text-primary hover:shadow-md',
               collapsed ? 'justify-center' : 'gap-3'
           ]"
           wire:navigate>
            <x-heroicon-o-arrow-up-tray class="w-6 h-6 flex-shrink-0"/>
            <span x-show="!collapsed" class="truncate">Upload</span>
        </a>
    </div>
</div>