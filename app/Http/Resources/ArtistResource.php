<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArtistResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'stage_name'          => $this->stage_name,
            'verification_status' => $this->verification_status,
            'rejection_reason'    => $this->rejection_reason,
            'albums_count'        => $this->whenCounted('albums'),
            'albums'              => AlbumResource::collection($this->whenLoaded('albums')),
        ];
    }
}
