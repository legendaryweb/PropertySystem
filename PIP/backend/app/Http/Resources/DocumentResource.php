<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'original_filename' => $this->original_filename, 'mime_type' => $this->mime_type, 'checksum' => $this->checksum, 'document_type' => $this->document_type?->value, 'ocr_text' => $this->ocr_text, 'ingested_at' => $this->ingested_at, 'created_at' => $this->created_at, 'updated_at' => $this->updated_at];
    }
}
