<?php

namespace Platform\Media\Database\Seeders;

use Illuminate\Database\Seeder;
use Platform\Media\Models\MediaMimeType;

class MediaMimeTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $mimeTypes = [
            // Bilder
            ['mime_type' => 'image/jpeg', 'description' => 'JPEG Image', 'extension' => 'jpg', 'is_image' => true],
            ['mime_type' => 'image/png', 'description' => 'PNG Image', 'extension' => 'png', 'is_image' => true],
            ['mime_type' => 'image/gif', 'description' => 'GIF Image', 'extension' => 'gif', 'is_image' => true],
            ['mime_type' => 'image/webp', 'description' => 'WebP Image', 'extension' => 'webp', 'is_image' => true],
            ['mime_type' => 'image/svg+xml', 'description' => 'SVG Image', 'extension' => 'svg', 'is_image' => true],
            ['mime_type' => 'image/bmp', 'description' => 'BMP Image', 'extension' => 'bmp', 'is_image' => true],
            ['mime_type' => 'image/tiff', 'description' => 'TIFF Image', 'extension' => 'tiff', 'is_image' => true],
            
            // Videos
            ['mime_type' => 'video/mp4', 'description' => 'MP4 Video', 'extension' => 'mp4', 'is_video' => true],
            ['mime_type' => 'video/avi', 'description' => 'AVI Video', 'extension' => 'avi', 'is_video' => true],
            ['mime_type' => 'video/mov', 'description' => 'MOV Video', 'extension' => 'mov', 'is_video' => true],
            ['mime_type' => 'video/wmv', 'description' => 'WMV Video', 'extension' => 'wmv', 'is_video' => true],
            ['mime_type' => 'video/webm', 'description' => 'WebM Video', 'extension' => 'webm', 'is_video' => true],
            
            // Dokumente
            ['mime_type' => 'application/pdf', 'description' => 'PDF Document', 'extension' => 'pdf', 'is_document' => true],
            ['mime_type' => 'application/msword', 'description' => 'Word Document', 'extension' => 'doc', 'is_document' => true],
            ['mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'description' => 'Word Document (DOCX)', 'extension' => 'docx', 'is_document' => true],
            ['mime_type' => 'application/vnd.ms-excel', 'description' => 'Excel Spreadsheet', 'extension' => 'xls', 'is_document' => true],
            ['mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'description' => 'Excel Spreadsheet (XLSX)', 'extension' => 'xlsx', 'is_document' => true],
            ['mime_type' => 'application/vnd.ms-powerpoint', 'description' => 'PowerPoint Presentation', 'extension' => 'ppt', 'is_document' => true],
            ['mime_type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'description' => 'PowerPoint Presentation (PPTX)', 'extension' => 'pptx', 'is_document' => true],
            ['mime_type' => 'text/plain', 'description' => 'Plain Text', 'extension' => 'txt', 'is_document' => true],
            ['mime_type' => 'text/csv', 'description' => 'CSV File', 'extension' => 'csv', 'is_document' => true],
            ['mime_type' => 'text/html', 'description' => 'HTML Document', 'extension' => 'html', 'is_document' => true],
            
            // Audio
            ['mime_type' => 'audio/mpeg', 'description' => 'MP3 Audio', 'extension' => 'mp3', 'is_audio' => true],
            ['mime_type' => 'audio/wav', 'description' => 'WAV Audio', 'extension' => 'wav', 'is_audio' => true],
            ['mime_type' => 'audio/ogg', 'description' => 'OGG Audio', 'extension' => 'ogg', 'is_audio' => true],
            ['mime_type' => 'audio/aac', 'description' => 'AAC Audio', 'extension' => 'aac', 'is_audio' => true],
            ['mime_type' => 'audio/flac', 'description' => 'FLAC Audio', 'extension' => 'flac', 'is_audio' => true],
            
            // Archive
            ['mime_type' => 'application/zip', 'description' => 'ZIP Archive', 'extension' => 'zip', 'is_document' => true],
            ['mime_type' => 'application/x-rar-compressed', 'description' => 'RAR Archive', 'extension' => 'rar', 'is_document' => true],
            ['mime_type' => 'application/x-7z-compressed', 'description' => '7-Zip Archive', 'extension' => '7z', 'is_document' => true],
        ];

        foreach ($mimeTypes as $mimeType) {
            MediaMimeType::firstOrCreate(
                ['mime_type' => $mimeType['mime_type']],
                $mimeType
            );
        }
    }
}
