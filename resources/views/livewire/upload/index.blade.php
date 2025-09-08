<div class="h-full overflow-y-auto p-6">
    <!-- Header -->
    <div class="mb-6">
        <div class="d-flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Dateien hochladen</h1>
                <p class="text-gray-600">Lade Dateien in den Media Pool oder direkt in einen Kontext hoch</p>
            </div>
            <div>
                <button 
                    type="button"
                    wire:click="testLogging"
                    class="btn btn-secondary"
                >
                    Test Logging
                </button>
            </div>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session()->has('message'))
        <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
            <div class="d-flex items-center gap-2">
                @svg('heroicon-o-check-circle', 'w-5 h-5 text-green-600')
                <p class="text-green-800">{{ session('message') }}</p>
            </div>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="d-flex items-center gap-2">
                @svg('heroicon-o-exclamation-triangle', 'w-5 h-5 text-red-600')
                <p class="text-red-800">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    <!-- Upload Tabs -->
    <div class="mb-6">
        <div class="d-flex bg-gray-100 rounded-lg p-1">
            <button 
                wire:click="$set('uploadType', 'pool')"
                class="px-4 py-2 rounded-md text-sm font-medium transition"
                :class="'{{ $uploadType }}' === 'pool' 
                    ? 'bg-primary text-on-primary shadow-sm' 
                    : 'text-gray-600 hover:text-gray-900'"
            >
                <div class="d-flex items-center gap-2">
                    @svg('heroicon-o-archive-box', 'w-4 h-4')
                    <span>Media Pool</span>
                </div>
            </button>
            <button 
                wire:click="$set('uploadType', 'context')"
                class="px-4 py-2 rounded-md text-sm font-medium transition"
                :class="'{{ $uploadType }}' === 'context' 
                    ? 'bg-primary text-on-primary shadow-sm' 
                    : 'text-gray-600 hover:text-gray-900'"
            >
                <div class="d-flex items-center gap-2">
                    @svg('heroicon-o-folder', 'w-4 h-4')
                    <span>Kontext</span>
                </div>
            </button>
        </div>
    </div>

    <!-- Upload Forms -->
    @if($uploadType === 'pool')
        <!-- Media Pool Upload -->
        <div class="space-y-6">
            <!-- Single File Upload -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Einzelne Datei hochladen</h3>
                
                <div
                    x-data="{ 
                        uploading: false, 
                        progress: 0,
                        dragOver: false
                    }"
                    x-on:livewire-upload-start="uploading = true"
                    x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-error="uploading = false"
                    x-on:livewire-upload-progress="progress = $event.detail.progress"
                    x-on:dragover.prevent="dragOver = true"
                    x-on:dragleave.prevent="dragOver = false"
                    x-on:drop.prevent="dragOver = false"
                >
                    <!-- Drag & Drop Zone -->
                    <div 
                        class="border-2 border-dashed rounded-lg p-8 text-center transition"
                        :class="dragOver ? 'border-primary bg-primary-50' : 'border-gray-300 hover:border-gray-400'"
                    >
                        <div class="d-flex flex-col items-center gap-4">
                            @svg('heroicon-o-arrow-up-tray', 'w-12 h-12 text-gray-400')
                            <div>
                                <p class="text-lg font-medium text-gray-900">Datei hier ablegen</p>
                                <p class="text-sm text-gray-600">oder klicken um Datei auszuwählen</p>
                            </div>
                            
                            <!-- File Input -->
                            <input 
                                type="file" 
                                wire:model="uploadedFile"
                                class="hidden"
                                accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
                            >
                            <button 
                                type="button"
                                onclick="document.querySelector('input[type=file]').click()"
                                class="btn btn-primary"
                            >
                                Datei auswählen
                            </button>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div x-show="uploading" class="mt-4">
                        <div class="d-flex items-center gap-2 mb-2">
                            <span class="text-sm font-medium text-gray-700">Upload läuft...</span>
                            <span class="text-sm text-gray-500" x-text="progress + '%'"></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div 
                                class="bg-primary h-2 rounded-full transition-all duration-300"
                                :style="'width: ' + progress + '%'"
                            ></div>
                        </div>
                    </div>

                    <!-- File Preview -->
                    @if($uploadedFile)
                        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                            <div class="d-flex items-center gap-3">
                                @if($uploadedFile->getMimeType() && str_starts_with($uploadedFile->getMimeType(), 'image/'))
                                    <img 
                                        src="{{ $uploadedFile->temporaryUrl() }}" 
                                        alt="Preview" 
                                        class="w-16 h-16 object-cover rounded"
                                    >
                                @else
                                    <div class="w-16 h-16 bg-gray-200 rounded d-flex items-center justify-center">
                                        @svg('heroicon-o-document', 'w-8 h-8 text-gray-400')
                                    </div>
                                @endif
                                <div class="flex-1">
                                    <p class="font-medium text-gray-900">{{ $uploadedFile->getClientOriginalName() }}</p>
                                    <p class="text-sm text-gray-600">{{ number_format($uploadedFile->getSize() / 1024, 1) }} KB</p>
                                </div>
                                <button 
                                    type="button"
                                    wire:click="$set('uploadedFile', null)"
                                    class="text-gray-400 hover:text-gray-600"
                                >
                                    @svg('heroicon-o-x-mark', 'w-5 h-5')
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Upload Button -->
                    @if($uploadedFile)
                        <div class="mt-4 d-flex gap-3">
                            <button 
                                type="button"
                                wire:click="uploadToPool"
                                wire:loading.attr="disabled"
                                class="btn btn-primary"
                                :disabled="uploading"
                            >
                                <div class="d-flex items-center gap-2">
                                    @svg('heroicon-o-arrow-up-tray', 'w-4 h-4')
                                    <span>In Pool hochladen</span>
                                </div>
                            </button>
                            <button 
                                type="button"
                                wire:click="$cancelUpload('uploadedFile')"
                                class="btn btn-secondary"
                                :disabled="uploading"
                            >
                                Abbrechen
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Validation Errors -->
                @error('uploadedFile') 
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Multiple Files Upload -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Mehrere Dateien hochladen</h3>
                
                <div
                    x-data="{ 
                        uploading: false, 
                        progress: 0,
                        dragOver: false
                    }"
                    x-on:livewire-upload-start="uploading = true"
                    x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-error="uploading = false"
                    x-on:livewire-upload-progress="progress = $event.detail.progress"
                    x-on:dragover.prevent="dragOver = true"
                    x-on:dragleave.prevent="dragOver = false"
                    x-on:drop.prevent="dragOver = false"
                >
                    <!-- Drag & Drop Zone -->
                    <div 
                        class="border-2 border-dashed rounded-lg p-8 text-center transition"
                        :class="dragOver ? 'border-primary bg-primary-50' : 'border-gray-300 hover:border-gray-400'"
                    >
                        <div class="d-flex flex-col items-center gap-4">
                            @svg('heroicon-o-archive-box', 'w-12 h-12 text-gray-400')
                            <div>
                                <p class="text-lg font-medium text-gray-900">Dateien hier ablegen</p>
                                <p class="text-sm text-gray-600">oder klicken um Dateien auszuwählen</p>
                            </div>
                            
                            <!-- File Input -->
                            <input 
                                type="file" 
                                wire:model="uploadedFiles"
                                multiple
                                class="hidden"
                                accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
                            >
                            <button 
                                type="button"
                                onclick="document.querySelector('input[multiple]').click()"
                                class="btn btn-primary"
                            >
                                Dateien auswählen
                            </button>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div x-show="uploading" class="mt-4">
                        <div class="d-flex items-center gap-2 mb-2">
                            <span class="text-sm font-medium text-gray-700">Upload läuft...</span>
                            <span class="text-sm text-gray-500" x-text="progress + '%'"></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div 
                                class="bg-primary h-2 rounded-full transition-all duration-300"
                                :style="'width: ' + progress + '%'"
                            ></div>
                        </div>
                    </div>

                    <!-- Files Preview -->
                    @if(count($uploadedFiles) > 0)
                        <div class="mt-4 space-y-2">
                            @foreach($uploadedFiles as $index => $file)
                                <div class="p-3 bg-gray-50 rounded-lg">
                                    <div class="d-flex items-center gap-3">
                                        @if($file->getMimeType() && str_starts_with($file->getMimeType(), 'image/'))
                                            <img 
                                                src="{{ $file->temporaryUrl() }}" 
                                                alt="Preview" 
                                                class="w-12 h-12 object-cover rounded"
                                            >
                                        @else
                                            <div class="w-12 h-12 bg-gray-200 rounded d-flex items-center justify-center">
                                                @svg('heroicon-o-document', 'w-6 h-6 text-gray-400')
                                            </div>
                                        @endif
                                        <div class="flex-1">
                                            <p class="font-medium text-gray-900">{{ $file->getClientOriginalName() }}</p>
                                            <p class="text-sm text-gray-600">{{ number_format($file->getSize() / 1024, 1) }} KB</p>
                                        </div>
                                        <button 
                                            type="button"
                                            wire:click="removeUpload('uploadedFiles', {{ $index }})"
                                            class="text-gray-400 hover:text-gray-600"
                                        >
                                            @svg('heroicon-o-x-mark', 'w-5 h-5')
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Upload Button -->
                        <div class="mt-4 d-flex gap-3">
                            <button 
                                type="button"
                                wire:click="uploadMultipleToPool"
                                wire:loading.attr="disabled"
                                class="btn btn-primary"
                                :disabled="uploading"
                            >
                                <div class="d-flex items-center gap-2">
                                    @svg('heroicon-o-arrow-up-tray', 'w-4 h-4')
                                    <span>{{ count($uploadedFiles) }} Dateien in Pool hochladen</span>
                                </div>
                            </button>
                            <button 
                                type="button"
                                wire:click="$cancelUpload('uploadedFiles')"
                                class="btn btn-secondary"
                                :disabled="uploading"
                            >
                                Abbrechen
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Validation Errors -->
                @error('uploadedFiles.*') 
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @else
        <!-- Context Upload -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Datei in Kontext hochladen</h3>
            
            <div class="space-y-4">
                <!-- Context Input -->
                <div>
                    <label for="context" class="block text-sm font-medium text-gray-700 mb-2">
                        Kontext (z.B. hcm, food-service, okr)
                    </label>
                    <input 
                        type="text" 
                        id="context"
                        wire:model="context"
                        class="form-input w-full"
                        placeholder="Kontext eingeben..."
                    >
                    @error('context') 
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- File Upload -->
                <div
                    x-data="{ 
                        uploading: false, 
                        progress: 0,
                        dragOver: false
                    }"
                    x-on:livewire-upload-start="uploading = true"
                    x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-error="uploading = false"
                    x-on:livewire-upload-progress="progress = $event.detail.progress"
                    x-on:dragover.prevent="dragOver = true"
                    x-on:dragleave.prevent="dragOver = false"
                    x-on:drop.prevent="dragOver = false"
                >
                    <!-- Drag & Drop Zone -->
                    <div 
                        class="border-2 border-dashed rounded-lg p-8 text-center transition"
                        :class="dragOver ? 'border-primary bg-primary-50' : 'border-gray-300 hover:border-gray-400'"
                    >
                        <div class="d-flex flex-col items-center gap-4">
                            @svg('heroicon-o-folder', 'w-12 h-12 text-gray-400')
                            <div>
                                <p class="text-lg font-medium text-gray-900">Datei hier ablegen</p>
                                <p class="text-sm text-gray-600">oder klicken um Datei auszuwählen</p>
                            </div>
                            
                            <!-- File Input -->
                            <input 
                                type="file" 
                                wire:model="uploadedFile"
                                class="hidden"
                                accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar"
                            >
                            <button 
                                type="button"
                                onclick="document.querySelector('input[type=file]').click()"
                                class="btn btn-primary"
                            >
                                Datei auswählen
                            </button>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div x-show="uploading" class="mt-4">
                        <div class="d-flex items-center gap-2 mb-2">
                            <span class="text-sm font-medium text-gray-700">Upload läuft...</span>
                            <span class="text-sm text-gray-500" x-text="progress + '%'"></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div 
                                class="bg-primary h-2 rounded-full transition-all duration-300"
                                :style="'width: ' + progress + '%'"
                            ></div>
                        </div>
                    </div>

                    <!-- File Preview -->
                    @if($uploadedFile)
                        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                            <div class="d-flex items-center gap-3">
                                @if($uploadedFile->getMimeType() && str_starts_with($uploadedFile->getMimeType(), 'image/'))
                                    <img 
                                        src="{{ $uploadedFile->temporaryUrl() }}" 
                                        alt="Preview" 
                                        class="w-16 h-16 object-cover rounded"
                                    >
                                @else
                                    <div class="w-16 h-16 bg-gray-200 rounded d-flex items-center justify-center">
                                        @svg('heroicon-o-document', 'w-8 h-8 text-gray-400')
                                    </div>
                                @endif
                                <div class="flex-1">
                                    <p class="font-medium text-gray-900">{{ $uploadedFile->getClientOriginalName() }}</p>
                                    <p class="text-sm text-gray-600">{{ number_format($uploadedFile->getSize() / 1024, 1) }} KB</p>
                                </div>
                                <button 
                                    type="button"
                                    wire:click="$set('uploadedFile', null)"
                                    class="text-gray-400 hover:text-gray-600"
                                >
                                    @svg('heroicon-o-x-mark', 'w-5 h-5')
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Upload Button -->
                    @if($uploadedFile && $context)
                        <div class="mt-4 d-flex gap-3">
                            <button 
                                type="button"
                                wire:click="uploadToContext"
                                wire:loading.attr="disabled"
                                class="btn btn-primary"
                                :disabled="uploading"
                            >
                                <div class="d-flex items-center gap-2">
                                    @svg('heroicon-o-arrow-up-tray', 'w-4 h-4')
                                    <span>In Kontext "{{ $context }}" hochladen</span>
                                </div>
                            </button>
                            <button 
                                type="button"
                                wire:click="$cancelUpload('uploadedFile')"
                                class="btn btn-secondary"
                                :disabled="uploading"
                            >
                                Abbrechen
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Validation Errors -->
                @error('uploadedFile') 
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @endif
</div>
