<div class="h-full overflow-y-auto p-6">
    <!-- Header mit Datum -->
    <div class="mb-6">
        <div class="d-flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $mediaFile->original_name }}</h1>
                <p class="text-gray-600">{{ now()->format('l, d.m.Y') }}</p>
            </div>
            <div class="d-flex items-center gap-4">
                <!-- Action-Buttons -->
                <div class="d-flex gap-2">
                    <!-- Zurück-Navigation -->
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">
                        @svg('heroicon-o-arrow-left', 'w-4 h-4 mr-2')
                        Zurück
                    </a>

                    <!-- Share Button -->
                    <button onclick="shareFile()" class="btn btn-outline">
                        @svg('heroicon-o-share', 'w-4 h-4 mr-2')
                        Teilen
                    </button>

                    <!-- Download Button -->
                    @if($mediaFile->is_pool_file)
                        <a href="{{ route('media.files.download', $mediaFile) }}" class="btn btn-primary">
                            @svg('heroicon-o-arrow-down-tray', 'w-4 h-4 mr-2')
                            Herunterladen
                        </a>
                    @endif

                    <!-- Delete Button -->
                    <button onclick="deleteFile()" class="btn btn-danger">
                        @svg('heroicon-o-trash', 'w-4 h-4 mr-2')
                        Löschen
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Wichtige Statistiken (2er Grid) -->
    <div class="grid grid-cols-2 gap-4 mb-8">
        <!-- Datei-Info -->
        <x-ui-dashboard-tile
            title="Datei-Info"
            :count="$mediaFile->total_size_in_mb"
            subtitle="{{ $mediaFile->total_formatted_size }} • {{ $mediaFile->mimeType->description }}"
            icon="document"
            variant="primary"
            size="lg"
        />
        
        <!-- Kategorie -->
        <x-ui-dashboard-tile
            title="Kontext"
            :count="1"
            subtitle="{{ $mediaFile->context_display_name }} • {{ $mediaFile->context_description }}"
            icon="archive-box"
            variant="success"
            size="lg"
        />
    </div>

    <!-- File Preview -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Vorschau</h3>
            <p class="text-sm text-gray-600 mt-1">Direkte Vorschau der Datei</p>
        </div>
        
        <div class="p-6">
            @if($mediaFile->isImage())
                <!-- Bild-Vorschau mit Original und Medium -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Original -->
                    <div class="text-center">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Original</h4>
                        <img 
                            src="{{ route('media.images.show', $mediaFile) }}" 
                            alt="{{ $mediaFile->original_name }} (Original)"
                            class="max-w-full h-auto rounded-lg shadow-sm"
                            style="max-height: 300px;"
                        >
                        <p class="text-xs text-gray-500 mt-2">
                            @if($mediaFile->width && $mediaFile->height)
                                {{ $mediaFile->width }}×{{ $mediaFile->height }} px
                            @else
                                Unbekannte Dimensionen
                            @endif
                            • {{ $mediaFile->formatted_size }}
                        </p>
                        
                        <!-- Download-Buttons für Original -->
                        <div class="mt-4">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                <!-- Original-Datei Download -->
                                @php
                                    // Original-Dimensionen aus Meta-Daten
                                    $originalMeta = is_string($mediaFile->meta) ? json_decode($mediaFile->meta, true) : $mediaFile->meta;
                                    $originalWidth = $originalMeta['original_width'] ?? $mediaFile->width ?? '?';
                                    $originalHeight = $originalMeta['original_height'] ?? $mediaFile->height ?? '?';
                                @endphp
                                <a href="{{ route('media.files.download', $mediaFile) }}" 
                                   class="inline-flex items-center gap-2 px-3 py-2 bg-primary text-on-primary rounded-md hover:bg-primary-dark transition text-sm w-full justify-center"
                                   title="Download Original ({{ $originalWidth }}×{{ $originalHeight }} px)">
                                    <div class="d-flex items-center gap-2">
                                        @svg('heroicon-o-arrow-down-tray', 'w-4 h-4')
                                        <span>{{ $originalWidth }}×{{ $originalHeight }}</span>
                                    </div>
                                </a>
                                
                                @php
                                    // Filtere Original-Varianten
                                    $originalVariants = $mediaFile->imageVariants->filter(function($variant) {
                                        return strpos($variant->variant_name, 'original_') === 0;
                                    });
                                    
                                    $sizeNames = [
                                        'thumbnail' => 'Thumbnail',
                                        'medium' => 'Medium',
                                        'large' => 'Large',
                                        'high_resolution' => 'High Resolution'
                                    ];
                                @endphp
                                
                                @foreach($originalVariants as $variant)
                                    @php
                                        // Debug: Zeige den Varianten-Namen
                                        echo "<!-- Debug: " . $variant->variant_name . " -->";
                                        
                                        // Korrekte Parsing-Logik für original_thumbnail, original_medium, etc.
                                        if (strpos($variant->variant_name, 'original_thumbnail') === 0) {
                                            $displayName = 'Thumbnail';
                                        } elseif (strpos($variant->variant_name, 'original_medium') === 0) {
                                            $displayName = 'Medium';
                                        } elseif (strpos($variant->variant_name, 'original_large') === 0) {
                                            $displayName = 'Large';
                                        } elseif (strpos($variant->variant_name, 'original_high_resolution') === 0) {
                                            $displayName = 'High Resolution';
                                        } else {
                                            $displayName = 'Unknown';
                                        }
                                    @endphp
                                    
                                    <a href="{{ $variant->download_url }}" 
                                       class="inline-flex items-center gap-2 px-3 py-2 bg-primary text-on-primary rounded-md hover:bg-primary-dark transition text-sm w-full justify-center"
                                       title="Download {{ $displayName }} ({{ $variant->width }}×{{ $variant->height }} px)">
                                        <div class="d-flex items-center gap-2">
                                            @svg('heroicon-o-arrow-down-tray', 'w-4 h-4')
                                            <span>{{ $variant->width }}×{{ $variant->height }}</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    
                    <!-- Medium Variante -->
                    @php
                        $mediumVariant = $mediaFile->imageVariants->where('variant_name', 'like', '%_medium')->first();
                    @endphp
                    @if($mediumVariant)
                    <div class="text-center">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Medium (optimiert)</h4>
                        <img 
                            src="{{ $mediumVariant->signed_url }}" 
                            alt="{{ $mediaFile->original_name }} (Medium)"
                            class="max-w-full h-auto rounded-lg shadow-sm"
                            style="max-height: 300px;"
                        >
                        <p class="text-xs text-gray-500 mt-2">{{ $mediumVariant->width }}×{{ $mediumVariant->height }} px • {{ $mediumVariant->formatted_size }}</p>
                    </div>
                    @endif
                </div>
            @elseif($mediaFile->isVideo())
                <!-- Video-Vorschau -->
                <div class="text-center">
                    <video controls class="max-w-full h-auto rounded-lg shadow-sm" style="max-height: 500px;">
                        <source src="{{ route('media.files.download', $mediaFile) }}" type="{{ $mediaFile->mimeType->mime_type }}">
                        Dein Browser unterstützt keine Video-Wiedergabe.
                    </video>
                </div>
            @elseif($mediaFile->isAudio())
                <!-- Audio-Vorschau -->
                <div class="text-center">
                    <audio controls class="w-full">
                        <source src="{{ route('media.files.download', $mediaFile) }}" type="{{ $mediaFile->mimeType->mime_type }}">
                        Dein Browser unterstützt keine Audio-Wiedergabe.
                    </audio>
                </div>
            @else
                <!-- Dokument-Vorschau -->
                <div class="text-center py-12">
                    <div class="w-32 h-32 bg-gray-100 rounded-lg d-flex items-center justify-center mx-auto mb-4">
                        @svg('heroicon-o-document', 'w-16 h-16 text-gray-400')
                    </div>
                    <p class="text-gray-600">Vorschau nicht verfügbar</p>
                    <a href="{{ route('media.files.download', $mediaFile) }}" class="btn btn-primary mt-4">
                        @svg('heroicon-o-arrow-down-tray', 'w-4 h-4 mr-2')
                        Herunterladen
                    </a>
                </div>
            @endif
        </div>
    </div>

    <!-- Dateityp-Statistiken (4er Grid) -->
    <div class="grid grid-cols-4 gap-4 mb-8">
        <!-- Dateityp -->
        <x-ui-dashboard-tile
            title="Typ"
            :count="1"
            subtitle="{{ $mediaFile->mimeType->description }} • {{ $mediaFile->mimeType->mime_type }}"
            icon="{{ $mediaFile->isImage() ? 'photo' : ($mediaFile->isVideo() ? 'video-camera' : ($mediaFile->isAudio() ? 'musical-note' : 'document')) }}"
            variant="{{ $mediaFile->isImage() ? 'success' : ($mediaFile->isVideo() ? 'danger' : ($mediaFile->isAudio() ? 'info' : 'warning')) }}"
            size="lg"
        />
        
        <!-- Abmessungen -->
        @if($mediaFile->isImage() && $mediaFile->width && $mediaFile->height)
        <x-ui-dashboard-tile
            title="Abmessungen"
            :count="$mediaFile->width"
            subtitle="{{ $mediaFile->width }} × {{ $mediaFile->height }} Pixel"
            icon="arrows-pointing-out"
            variant="success"
            size="lg"
        />
        @else
        <x-ui-dashboard-tile
            title="Hash"
            :count="1"
            subtitle="{{ substr($mediaFile->hash, 0, 8) }}... • SHA256"
            icon="finger-print"
            variant="neutral"
            size="lg"
        />
        @endif
        
        <!-- Varianten -->
        @if($mediaFile->isImage())
        <x-ui-dashboard-tile
            title="Varianten"
            :count="$mediaFile->imageVariants->count()"
            subtitle="Bildvarianten"
            icon="squares-2x2"
            variant="purple"
            size="lg"
        />
        @else
        <x-ui-dashboard-tile
            title="Pfad"
            :count="1"
            subtitle="{{ basename($mediaFile->path) }} • Dateiname"
            icon="folder"
            variant="neutral"
            size="lg"
        />
        @endif
        
        <!-- Upload-Datum -->
        <x-ui-dashboard-tile
            title="Hochgeladen"
            :count="1"
            subtitle="{{ $mediaFile->created_at->format('d.m.Y') }} • {{ $mediaFile->created_at->format('H:i') }}"
            icon="calendar"
            variant="orange"
            size="lg"
        />
    </div>

    <!-- Speicher-Übersicht -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <div class="d-flex items-center gap-2">
                @svg('heroicon-o-server', 'w-5 h-5 text-blue-600')
                <h3 class="text-lg font-semibold text-gray-900">Datei-Übersicht</h3>
                <x-ui-badge variant="primary" size="sm">{{ $mediaFile->formatted_size }}</x-ui-badge>
            </div>
            <p class="text-sm text-gray-600 mt-1">Detaillierte Informationen zur Datei</p>
        </div>
        
        <div class="p-6">
            <div class="grid grid-cols-4 gap-4">
                <x-ui-dashboard-tile
                    title="Gesamtspeicher"
                    :count="$mediaFile->total_size_in_mb"
                    subtitle="{{ $mediaFile->total_formatted_size }} (inkl. Varianten)"
                    icon="archive-box"
                    variant="primary"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="MIME-Type"
                    :count="1"
                    subtitle="{{ $mediaFile->mimeType->mime_type }}"
                    icon="document"
                    variant="success"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Hash"
                    :count="1"
                    subtitle="{{ substr($mediaFile->hash, 0, 12) }}..."
                    icon="finger-print"
                    variant="neutral"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Status"
                    :count="1"
                    subtitle="{{ $mediaFile->variants_generated ? 'Varianten erstellt' : 'In Bearbeitung' }}"
                    icon="{{ $mediaFile->variants_generated ? 'check-circle' : 'clock' }}"
                    variant="{{ $mediaFile->variants_generated ? 'success' : 'warning' }}"
                    size="sm"
                />
            </div>
        </div>
    </div>

    <!-- Detaillierte Statistiken (2x2 Grid) -->
    <div class="grid grid-cols-2 gap-6 mb-8">
        <!-- Linke Spalte: Datei-Details -->
        <div class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Datei-Details</h3>
            
            <div class="grid grid-cols-2 gap-3">
                <x-ui-dashboard-tile
                    title="Originalname"
                    :count="1"
                    subtitle="{{ $mediaFile->original_name }}"
                    icon="document"
                    variant="primary"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Speicher-Pfad"
                    :count="1"
                    subtitle="{{ basename($mediaFile->path) }}"
                    icon="folder"
                    variant="success"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Disk"
                    :count="1"
                    subtitle="{{ $mediaFile->disk }}"
                    icon="server"
                    variant="neutral"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Kategorie"
                    :count="1"
                    subtitle="{{ $mediaFile->is_pool_file ? 'Pool' : $mediaFile->category }}"
                    icon="archive-box"
                    variant="info"
                    size="sm"
                />
            </div>
        </div>

        <!-- Rechte Spalte: Metadaten -->
        <div class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Metadaten</h3>
            
            <div class="grid grid-cols-2 gap-3">
                @if($mediaFile->isImage() && $mediaFile->width && $mediaFile->height)
                <x-ui-dashboard-tile
                    title="Breite"
                    :count="$mediaFile->width"
                    subtitle="{{ $mediaFile->width }} px"
                    icon="arrows-pointing-out"
                    variant="success"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Höhe"
                    :count="$mediaFile->height"
                    subtitle="{{ $mediaFile->height }} px"
                    icon="arrows-pointing-out"
                    variant="success"
                    size="sm"
                />
                @endif
                
                <x-ui-dashboard-tile
                    title="Upload-Datum"
                    :count="1"
                    subtitle="{{ $mediaFile->created_at->format('d.m.Y') }}"
                    icon="calendar"
                    variant="orange"
                    size="sm"
                />
                
                <x-ui-dashboard-tile
                    title="Upload-Zeit"
                    :count="1"
                    subtitle="{{ $mediaFile->created_at->format('H:i') }}"
                    icon="clock"
                    variant="neutral"
                    size="sm"
                />
            </div>
        </div>
    </div>

    <!-- Bildvarianten (nur für Bilder) -->
    @if($mediaFile->isImage() && $mediaFile->imageVariants->count() > 0)
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Bildvarianten ({{ $mediaFile->imageVariants->count() }})</h3>
            <p class="text-sm text-gray-600 mt-1">Alle verfügbaren Bildvarianten mit Download-Option</p>
        </div>
        
        <div class="p-6">
            @php
                // Varianten nach Formaten gruppieren
                $groupedVariants = $mediaFile->imageVariants->groupBy(function($variant) {
                    $parts = explode('_', $variant->variant_name);
                    return $parts[0] . '_' . $parts[1]; // z.B. "4_3", "16_9", etc.
                });
                
                // Format-Namen für bessere Anzeige
                $formatNames = [
                    '4_3' => '4:3 Format',
                    '16_9' => '16:9 Format', 
                    '1_1' => '1:1 Format (Quadrat)',
                    '9_16' => '9:16 Format (Stories)',
                    '3_1' => '3:1 Format (Panorama)',
                    'original' => 'Original-Seitenverhältnis'
                ];
                
                // Größen-Namen für bessere Anzeige
                $sizeNames = [
                    'thumbnail' => 'Thumbnail',
                    'medium' => 'Medium',
                    'large' => 'Large',
                    'high_resolution' => 'High Resolution'
                ];
                
                // Nur die wichtigsten Formate anzeigen (nicht alle)
                $importantFormats = ['original', '4_3', '16_9', '1_1', '3_1'];
            @endphp
            
            @foreach($groupedVariants as $formatKey => $variants)
                @if(in_array($formatKey, $importantFormats))
                    @php
                        // Mittlere Variante (medium) für Vorschau
                        $previewVariant = $variants->where('variant_name', 'like', '%_medium')->first();
                        if (!$previewVariant) {
                            $previewVariant = $variants->first(); // Fallback
                        }
                    @endphp
                    
                    <div class="mb-8 last:mb-0">
                        <h4 class="text-md font-semibold text-gray-800 mb-4 d-flex items-center gap-2">
                            @svg('heroicon-o-photo', 'w-5 h-5 text-blue-500')
                            {{ $formatNames[$formatKey] ?? $formatKey }}
                        </h4>
                        
                        <!-- Vorschau (mittlere Variante) -->
                        <div class="mb-4">
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                <div class="text-center mb-3">
                                    <img 
                                        src="{{ $previewVariant->signed_url }}" 
                                        alt="{{ $formatNames[$formatKey] ?? $formatKey }}"
                                        class="max-w-full h-auto rounded shadow-sm"
                                        style="max-height: 200px;"
                                    >
                                </div>
                                <div class="text-center">
                                    <p class="text-sm font-medium text-gray-900 mb-1">{{ $formatNames[$formatKey] ?? $formatKey }}</p>
                                    <p class="text-xs text-gray-600 mb-2">{{ $previewVariant->width }}×{{ $previewVariant->height }} px</p>
                                    <p class="text-xs text-gray-500 mb-3">{{ $previewVariant->formatted_size }}</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Download-Optionen für alle Größen -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            @foreach($variants as $variant)
                                @php
                                    $parts = explode('_', $variant->variant_name);
                                    $sizeName = $parts[2] ?? 'unknown';
                                    $displayName = $sizeNames[$sizeName] ?? ucfirst($sizeName);
                                @endphp
                                
                                <a href="{{ $variant->download_url }}" 
                                   class="inline-flex items-center gap-2 px-3 py-2 bg-primary text-on-primary rounded-md hover:bg-primary-dark transition text-sm w-full justify-center"
                                   title="Download {{ $displayName }} ({{ $variant->width }}×{{ $variant->height }} px)">
                                    <div class="d-flex items-center gap-2">
                                        @svg('heroicon-o-arrow-down-tray', 'w-4 h-4')
                                        <span>{{ $variant->width }}×{{ $variant->height }}</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
    @endif

    <!-- Neueste verwandte Dateien -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Ähnliche Dateien</h3>
            <p class="text-sm text-gray-600 mt-1">Andere Dateien mit ähnlichem Typ oder aus dem gleichen Zeitraum</p>
        </div>
        
        <div class="p-6">
            @php
                $similarFiles = \Platform\Media\Models\MediaFile::where('id', '!=', $mediaFile->id)
                    ->currentTeam()
                    ->where('mime_type_id', $mediaFile->mime_type_id)
                    ->orWhere('created_at', '>=', $mediaFile->created_at->subDays(7))
                    ->limit(5)
                    ->get();
            @endphp
            
            @if($similarFiles->count() > 0)
                <div class="space-y-4">
                    @foreach($similarFiles as $file)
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
                                        @svg('heroicon-o-photo', 'w-5 h-5')
                                    @elseif($file->isVideo())
                                        @svg('heroicon-o-video-camera', 'w-5 h-5')
                                    @elseif($file->isDocument())
                                        @svg('heroicon-o-document', 'w-5 h-5')
                                    @elseif($file->isAudio())
                                        @svg('heroicon-o-musical-note', 'w-5 h-5')
                                    @else
                                        @svg('heroicon-o-document', 'w-5 h-5')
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
                    @svg('heroicon-o-photo', 'w-12 h-12 text-gray-400 mx-auto mb-4')
                    <h4 class="text-lg font-medium text-gray-900 mb-2">Keine ähnlichen Dateien</h4>
                    <p class="text-gray-600">Es wurden keine ähnlichen Dateien gefunden.</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- JavaScript für erweiterte Funktionen -->
<script>
function shareFile() {
    const url = window.location.href;
    const title = '{{ $mediaFile->original_name }}';
    
    if (navigator.share) {
        navigator.share({
            title: title,
            url: url
        });
    } else {
        // Fallback: URL kopieren
        navigator.clipboard.writeText(url).then(() => {
            alert('Link wurde in die Zwischenablage kopiert!');
        });
    }
}

function deleteFile() {
    if (confirm('Möchtest du diese Datei wirklich löschen? Diese Aktion kann nicht rückgängig gemacht werden.')) {
        @this.deleteFile();
    }
}
</script>
