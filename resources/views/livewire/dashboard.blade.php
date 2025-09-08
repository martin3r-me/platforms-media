<div class="h-full overflow-y-auto p-6">
    <!-- Header mit Datum -->
    <div class="mb-6">
        <div class="d-flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Media Service Dashboard</h1>
                <p class="text-gray-600">{{ now()->format('l, d.m.Y') }}</p>
            </div>
            <div class="d-flex items-center gap-4">
                <!-- Perspektive-Toggle -->
                <div class="d-flex bg-gray-100 rounded-lg p-1">
                    <button 
                        wire:click="$set('perspective', 'overview')"
                        class="px-4 py-2 rounded-md text-sm font-medium transition"
                        :class="'{{ $perspective ?? 'overview' }}' === 'overview' 
                            ? 'bg-success text-on-success shadow-sm' 
                            : 'text-gray-600 hover:text-gray-900'"
                    >
                        <div class="d-flex items-center gap-2">
                            @svg('heroicon-o-photo', 'w-4 h-4')
                            <span>Übersicht</span>
                        </div>
                    </button>
                    <button 
                        wire:click="$set('perspective', 'pool')"
                        class="px-4 py-2 rounded-md text-sm font-medium transition"
                        :class="'{{ $perspective ?? 'overview' }}' === 'pool' 
                            ? 'bg-success text-on-success shadow-sm' 
                            : 'text-gray-600 hover:text-gray-900'"
                    >
                        <div class="d-flex items-center gap-2">
                            @svg('heroicon-o-archive-box', 'w-4 h-4')
                            <span>Media Pool</span>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Perspektive-spezifische Statistiken -->
    @if(($perspective ?? 'overview') === 'overview')
        <!-- Übersicht-Perspektive -->
        <div class="mb-4">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="d-flex items-center gap-2 mb-2">
                    @svg('heroicon-o-photo', 'w-5 h-5 text-blue-600')
                    <h3 class="text-lg font-semibold text-blue-900">Media Service Übersicht</h3>
                </div>
                <p class="text-blue-700 text-sm">Alle Medien und Dateien im System, einschließlich Pool und kontextuelle Verwendung.</p>
            </div>
        </div>
    @else
        <!-- Pool-Perspektive -->
        <div class="mb-4">
            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="d-flex items-center gap-2 mb-2">
                    @svg('heroicon-o-archive-box', 'w-5 h-5 text-green-600')
                    <h3 class="text-lg font-semibold text-green-900">Media Pool Übersicht</h3>
                </div>
                <p class="text-green-700 text-sm">Zentrale Dateiverwaltung für wiederverwendbare Medien.</p>
            </div>
        </div>
    @endif

    <!-- Wichtige Statistiken (2er Grid) -->
    <div class="grid grid-cols-2 gap-4 mb-8">
        <!-- Pool-Dateien -->
        <x-ui-dashboard-tile
            title="Media Pool"
            :count="$poolFiles"
            subtitle="zentrale Dateien"
            icon="archive-box"
            variant="primary"
            size="lg"
        />
        
        <!-- Kontext-Dateien -->
        <x-ui-dashboard-tile
            title="Verwendete Dateien"
            :count="$totalFiles - $poolFiles"
            subtitle="in Kontexten"
            icon="document"
            variant="success"
            size="lg"
        />
    </div>

    <!-- Dateityp-Statistiken (4er Grid) -->
    <div class="grid grid-cols-4 gap-4 mb-8">
        <!-- Bilder -->
        <x-ui-dashboard-tile
            title="Bilder"
            :count="$totalImages"
            subtitle="Fotos & Grafiken"
            icon="photo"
            variant="success"
            size="lg"
        />
        
        <!-- Videos -->
        <x-ui-dashboard-tile
            title="Videos"
            :count="$totalVideos"
            subtitle="Film & Animation"
            icon="video-camera"
            variant="danger"
            size="lg"
        />
        
        <!-- Dokumente -->
        <x-ui-dashboard-tile
            title="Dokumente"
            :count="$totalDocuments"
            subtitle="PDFs & Office"
            icon="document"
            variant="warning"
            size="lg"
        />
        
        <!-- Audio -->
        <x-ui-dashboard-tile
            title="Audio"
            :count="$totalAudio"
            subtitle="Musik & Sound"
            icon="musical-note"
            variant="info"
            size="lg"
        />
    </div>

    <!-- Speicher-Übersicht -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <div class="d-flex items-center gap-2">
                <x-heroicon-o-server class="w-5 h-5 text-blue-600"/>
                <h3 class="text-lg font-semibold text-gray-900">Speicher-Übersicht</h3>
                <x-ui-badge variant="primary" size="sm">{{ $totalFiles }} Dateien</x-ui-badge>
            </div>
            <p class="text-sm text-gray-600 mt-1">Verteilung der Dateien nach Typ und Verwendung</p>
        </div>
        
        <div class="p-6">
            <div class="grid grid-cols-4 gap-4">
                <x-ui-dashboard-tile
                    title="Pool"
                    :count="$poolFiles"
                    icon="archive-box"
                    variant="primary"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Kontext"
                    :count="$totalFiles - $poolFiles"
                    icon="document"
                    variant="success"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Bilder"
                    :count="$totalImages"
                    icon="photo"
                    variant="success"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Andere"
                    :count="$totalFiles - $totalImages"
                    icon="document"
                    variant="neutral"
                    size="sm"
                />
            </div>
        </div>
    </div>

    <!-- Detaillierte Statistiken (2x2 Grid) -->
    <div class="grid grid-cols-2 gap-6 mb-8">
        <!-- Linke Spalte: Datei-Details -->
        <div class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Datei-Übersicht</h3>
            
            <div class="grid grid-cols-2 gap-3">
                <x-ui-dashboard-tile
                    title="Pool-Dateien"
                    :count="$poolFiles"
                    icon="archive-box"
                    variant="primary"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Kontext-Dateien"
                    :count="$totalFiles - $poolFiles"
                    icon="document"
                    variant="success"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Bilder"
                    :count="$totalImages"
                    icon="photo"
                    variant="success"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Videos"
                    :count="$totalVideos"
                    icon="video-camera"
                    variant="danger"
                    size="sm"
                />
            </div>
        </div>

        <!-- Rechte Spalte: Verwendung -->
        <div class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Verwendung</h3>
            
            <div class="grid grid-cols-2 gap-3">
                <x-ui-dashboard-tile
                    title="Dokumente"
                    :count="$totalDocuments"
                    icon="document"
                    variant="warning"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Audio"
                    :count="$totalAudio"
                    icon="musical-note"
                    variant="info"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Gesamt"
                    :count="$totalFiles"
                    icon="server"
                    variant="neutral"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Pool"
                    :count="$poolFiles"
                    icon="archive-box"
                    variant="primary"
                    size="sm"
                />
            </div>
        </div>
    </div>

    <!-- Neueste Dateien -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Neueste Dateien</h3>
            <p class="text-sm text-gray-600 mt-1">Zuletzt hochgeladene oder verwendete Medien</p>
        </div>
        
        <div class="p-6">
            @if($recentFiles->count() > 0)
                <div class="space-y-4">
                    @foreach($recentFiles as $file)
                        <div class="d-flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            <div class="d-flex items-center gap-4">
                                <div class="w-10 h-10 rounded-lg d-flex items-center justify-center
                                    @if($file->isImage()) bg-green-100 text-green-600
                                    @elseif($file->isVideo()) bg-red-100 text-red-600
                                    @elseif($file->isDocument()) bg-yellow-100 text-yellow-600
                                    @elseif($file->isAudio()) bg-blue-100 text-blue-600
                                    @else bg-gray-100 text-gray-600
                                    @endif">
                                    @if($file->isImage())
                                        <x-heroicon-o-photo class="w-5 h-5"/>
                                    @elseif($file->isVideo())
                                        <x-heroicon-o-video-camera class="w-5 h-5"/>
                                    @elseif($file->isDocument())
                                        <x-heroicon-o-document class="w-5 h-5"/>
                                    @elseif($file->isAudio())
                                        <x-heroicon-o-musical-note class="w-5 h-5"/>
                                    @else
                                        <x-heroicon-o-document class="w-5 h-5"/>
                                    @endif
                                </div>
                                <div>
                                    <h4 class="font-medium text-gray-900">{{ $file->original_name }}</h4>
                                    <p class="text-sm text-gray-600">
                                        {{ $file->formatted_size }} • {{ $file->mimeType->description }}
                                        @if($file->is_pool_file)
                                            • Pool-Datei
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="d-flex items-center gap-2">
                                <span class="text-sm text-gray-500">{{ $file->created_at->diffForHumans() }}</span>
                                <a href="{{ route('media.files.show', $file) }}" 
                                   class="inline-flex items-center gap-2 px-3 py-2 bg-primary text-on-primary rounded-md hover:bg-primary-dark transition text-sm"
                                   wire:navigate>
                                    <div class="d-flex items-center gap-2">
                                        @svg('heroicon-o-arrow-right', 'w-4 h-4')
                                        <span>Anzeigen</span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8">
                    <x-heroicon-o-photo class="w-12 h-12 text-gray-400 mx-auto mb-4"/>
                    <h4 class="text-lg font-medium text-gray-900 mb-2">Keine Dateien vorhanden</h4>
                    <p class="text-gray-600">Du hast noch keine Dateien hochgeladen oder verwendet.</p>
                    <a href="{{ route('media.upload') }}" class="btn btn-primary mt-4" wire:navigate>
                        <x-heroicon-o-arrow-up-tray class="w-4 h-4 mr-2"/>
                        Erste Datei hochladen
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>