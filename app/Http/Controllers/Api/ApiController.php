<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class ApiController extends Controller
{
    /** @param class-string<JsonResource> $resource */
    protected function paginated(LengthAwarePaginator $items, string $resource, array $additional = []): AnonymousResourceCollection
    {
        // Envuelve la colección paginada en el Resource y conserva meta, enlaces y datos adicionales.
        return $resource::collection($items)->additional($additional);
    }
}
