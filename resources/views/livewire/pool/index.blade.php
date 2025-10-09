<div class="p-3" x-data="{ activeTab: '{{ $activeTab ?? 'all' }}' }">
    <h1 class="text-2xl font-bold mb-4">Media Pool</h1>

    <div class="d-flex justify-between mb-4">
        <div class="d-flex items-center gap-4">
            {{-- Tabs für Dateitypen --}}
            <x-ui-tab 
                :tabs="$tabs" 
                model="activeTab"
                wire:model="activeTab"
                :showCounts="true"
            />
            
            {{-- Suche --}}
            <x-ui-input-text 
                name="search" 
                placeholder="Dateien durchsuchen..." 
                class="w-64"
                wire:model.live.debounce.300ms="search"
            />
        </div>
        
        <div class="d-flex items-center gap-2">
            {{-- Sortierung --}}
            <span class="text-sm text-gray-600">Sortieren:</span>
            <select 
                wire:model.live="sortBy"
                class="text-sm border border-gray-300 rounded-md px-3 py-1 focus:ring-2 focus:ring-primary focus:border-primary"
            >
                @foreach($sortOptions as $option)
                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                @endforeach
            </select>
            <x-ui-button
                wire:click="setSort('{{ $sortBy }}')"
                variant="secondary-outline"
                size="sm"
                iconOnly
            >
                <x-heroicon-o-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} class="w-4 h-4"/>
            </x-ui-button>
            
            {{-- Upload Button --}}
            <x-ui-button variant="primary" href="{{ route('media.upload') }}" wire:navigate>
                <x-heroicon-o-plus class="w-4 h-4 mr-2"/>
                Upload
            </x-ui-button>
        </div>
    </div>
    
    @if($files->count() > 0)
        <x-ui-table compact="true">
            <x-ui-table-header>
                <x-ui-table-header-cell compact="true" sortable="true" sortField="original_name" :currentSort="$sortBy" :sortDirection="$sortDirection">Datei</x-ui-table-header-cell>
                <x-ui-table-header-cell compact="true">Typ & Größe</x-ui-table-header-cell>
                <x-ui-table-header-cell compact="true">Kontext</x-ui-table-header-cell>
                <x-ui-table-header-cell compact="true" sortable="true" sortField="created_at" :currentSort="$sortBy" :sortDirection="$sortDirection">Hochgeladen</x-ui-table-header-cell>
                <x-ui-table-header-cell compact="true">Pfad</x-ui-table-header-cell>
                <x-ui-table-header-cell compact="true" align="right">Aktionen</x-ui-table-header-cell>
            </x-ui-table-header>
            
            <x-ui-table-body>
                @foreach($files as $file)
                    <x-ui-table-row 
                        compact="true"
                        clickable="true" 
                        :href="route('media.files.show', ['mediaFile' => $file->id])"
                    >
                        <x-ui-table-cell compact="true">
                            <div class="d-flex items-center gap-3">
                                @if($file->isImage())
                                    <img src="{{ $file->small_thumbnail_url }}" alt="{{ $file->original_name }}" class="w-8 h-8 object-cover rounded">
                                @elseif($file->isVideo())
                                    <div class="relative w-8 h-8">
                                        <img src="{{ $file->small_thumbnail_url }}" alt="{{ $file->original_name }}" class="w-8 h-8 object-cover rounded">
                                        <div class="absolute inset-0 flex items-center justify-center">
                                            <x-heroicon-o-play class="w-3 h-3 text-white bg-black bg-opacity-50 rounded-full p-0.5"/>
                                        </div>
                                    </div>
                                @elseif($file->isAudio())
                                    <x-heroicon-o-musical-note class="w-8 h-8 text-red-500"/>
                                @elseif($file->isDocument())
                                    <x-heroicon-o-document class="w-8 h-8 text-yellow-500"/>
                                @else
                                    <x-heroicon-o-document class="w-8 h-8 text-gray-400"/>
                                @endif
                                <div>
                                    <div class="font-medium">{{ $file->original_name }}</div>
                                    @if($file->width && $file->height)
                                        <div class="text-xs text-muted">{{ $file->width }} × {{ $file->height }}</div>
                                    @endif
                                </div>
                            </div>
                        </x-ui-table-cell>
                        <x-ui-table-cell compact="true">
                            <div class="space-y-1">
                                <div class="text-xs d-flex items-center gap-1">
                                    @if($file->isImage())
                                        <x-heroicon-o-photo class="w-3 h-3 text-green-500"/>
                                    @elseif($file->isVideo())
                                        <x-heroicon-o-video-camera class="w-3 h-3 text-purple-500"/>
                                    @elseif($file->isAudio())
                                        <x-heroicon-o-musical-note class="w-3 h-3 text-red-500"/>
                                    @elseif($file->isDocument())
                                        <x-heroicon-o-document class="w-3 h-3 text-yellow-500"/>
                                    @else
                                        <x-heroicon-o-document class="w-3 h-3 text-gray-500"/>
                                    @endif
                                    {{ $file->mimeType->description ?? $file->mimeType->mime_type }}
                                </div>
                                <div class="text-xs text-muted">{{ $file->formatted_size }}</div>
                            </div>
                        </x-ui-table-cell>
                        <x-ui-table-cell compact="true">
                            <div class="space-y-1">
                                @if($file->is_pool_file)
                                    <div class="text-xs d-flex items-center gap-1">
                                        <x-heroicon-o-archive-box class="w-3 h-3 text-blue-500"/>
                                        <span class="text-blue-600 font-medium">Pool-Datei</span>
                                    </div>
                                    <div class="text-xs text-muted">Zentrale Datei</div>
                                @elseif($file->hasContext())
                                    <div class="text-xs d-flex items-center gap-1">
                                        @if($file->context['model_type'] === 'Task')
                                            <x-heroicon-o-check-circle class="w-3 h-3 text-green-500"/>
                                        @elseif($file->context['model_type'] === 'Contact')
                                            <x-heroicon-o-user class="w-3 h-3 text-purple-500"/>
                                        @elseif($file->context['model_type'] === 'Company')
                                            <x-heroicon-o-building-office class="w-3 h-3 text-orange-500"/>
                                        @elseif($file->context['model_type'] === 'ActivityLogActivity')
                                            <x-heroicon-o-chat-bubble-left class="w-3 h-3 text-indigo-500"/>
                                        @else
                                            <x-heroicon-o-link class="w-3 h-3 text-gray-500"/>
                                        @endif
                                        <span class="font-medium">{{ $file->context['display_name'] }}</span>
                                    </div>
                                    <div class="text-xs text-muted truncate max-w-xs" title="{{ $file->context['description'] }}">
                                        {{ $file->context['description'] }}
                                    </div>
                                @else
                                    <div class="text-xs d-flex items-center gap-1">
                                        <x-heroicon-o-question-mark-circle class="w-3 h-3 text-gray-400"/>
                                        <span class="text-gray-500">Unbekannt</span>
                                    </div>
                                    <div class="text-xs text-muted">Kein Kontext</div>
                                @endif
                            </div>
                        </x-ui-table-cell>
                        <x-ui-table-cell compact="true">
                            <div class="text-xs">
                                {{ $file->created_at->format('d.m.Y') }}
                            </div>
                            <div class="text-xs text-muted">
                                {{ $file->created_at->format('H:i') }}
                            </div>
                        </x-ui-table-cell>
                        <x-ui-table-cell compact="true">
                            <div class="text-xs text-muted truncate max-w-xs" title="{{ $file->path }}">
                                {{ $file->path }}
                            </div>
                        </x-ui-table-cell>
                        <x-ui-table-cell compact="true" align="right">
                            <div class="d-flex items-center gap-1">
                                <x-ui-button 
                                    size="sm" 
                                    variant="secondary-outline" 
                                    href="{{ route('media.files.show', ['mediaFile' => $file->id]) }}" 
                                    wire:navigate
                                    iconOnly
                                >
                                    <x-heroicon-o-eye class="w-4 h-4"/>
                                </x-ui-button>
                                <x-ui-button 
                                    size="sm" 
                                    variant="secondary-outline" 
                                    href="{{ $file->download_url }}"
                                    iconOnly
                                >
                                    <x-heroicon-o-arrow-down-tray class="w-4 h-4"/>
                                </x-ui-button>
                            </div>
                        </x-ui-table-cell>
                    </x-ui-table-row>
                @endforeach
            </x-ui-table-body>
        </x-ui-table>

        {{-- Pagination --}}
        <div class="mt-4">
            {{ $files->links() }}
        </div>

    @else
        {{-- Empty State --}}
        <div class="text-center py-12">
            <x-heroicon-o-photo class="w-16 h-16 text-gray-400 mx-auto mb-4"/>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Keine Dateien gefunden</h3>
            <p class="text-gray-600 mb-4">
                @if($search)
                    Keine Dateien entsprechen Ihrer Suche "{{ $search }}"
                @elseif($activeTab !== 'all')
                    Keine {{ $tabs[array_search($activeTab, array_column($tabs, 'value'))]['label'] }} im Media Pool
                @else
                    Der Media Pool ist noch leer
                @endif
            </p>
            <x-ui-button href="{{ route('media.upload') }}" variant="primary">
                <x-heroicon-o-plus class="w-4 h-4 mr-2"/>
                Erste Datei hochladen
            </x-ui-button>
        </div>
    @endif
</div>
