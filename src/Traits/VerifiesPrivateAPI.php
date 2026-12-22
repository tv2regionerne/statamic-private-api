<?php

namespace Tv2regionerne\StatamicPrivateApi\Traits;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Statamic\Query\ItemQueryBuilder;

trait VerifiesPrivateAPI
{
    /**
     * @param  class-string  $contract
     * @param  Closure(): Collection  $loadItems
     */
    private function authorizeIndex(string $contract, Closure $loadItems): ItemQueryBuilder
    {
        $this->authorize('index', $contract);

        return (new ItemQueryBuilder)->withItems(
            $loadItems()->filter(fn ($item) => Gate::allows('view', $item))->values()
        );
    }

    public function resourcesAllowed(string $type, string $key): bool
    {
        $resources = config('private-api.resources.'.$type);

        if (! $resources) {
            return false;
        }

        if ($resources === true) {
            return true;
        }

        if (is_array($resources) && array_key_exists($key, $resources)) {
            return true;
        }

        return false;
    }

    public function returnValidationErrors(ValidationException $e)
    {
        return response()->json([
            'error' => true,
            'errors' => $e->errors(),
        ], 422);
    }
}
