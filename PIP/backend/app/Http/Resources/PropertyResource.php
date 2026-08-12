<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class PropertyResource extends JsonResource {
    public function toArray(Request $request): array {
        return ['id'=>$this->id,'address'=>$this->address,'latitude'=>$this->latitude,'longitude'=>$this->longitude,'bedrooms'=>$this->bedrooms,'bathrooms'=>$this->bathrooms,'listing_price'=>$this->listing_price,'monthly_levies'=>$this->monthly_levies,'monthly_rates'=>$this->monthly_rates,'description'=>$this->description,'metadata'=>$this->metadata,'complex'=>new ComplexResource($this->whenLoaded('complex')),'suburb'=>new SuburbResource($this->whenLoaded('suburb')),'estate_agent'=>new EstateAgentResource($this->whenLoaded('estateAgent')),'created_at'=>$this->created_at,'updated_at'=>$this->updated_at];
    }
}
