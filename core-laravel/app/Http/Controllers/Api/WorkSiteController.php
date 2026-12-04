<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkSiteRequest;
use App\Http\Requests\UpdateWorkSiteRequest;
use App\Http\Resources\WorkSiteResource;
use App\Models\WorkSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class WorkSiteController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return WorkSiteResource::collection(
            WorkSite::query()->orderBy('name')->paginate(50),
        );
    }

    public function store(StoreWorkSiteRequest $request): JsonResponse
    {
        $site = WorkSite::query()->create($request->validated());

        return (new WorkSiteResource($site))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateWorkSiteRequest $request, WorkSite $workSite): WorkSiteResource
    {
        $workSite->update($request->validated());

        return new WorkSiteResource($workSite->refresh());
    }
}
