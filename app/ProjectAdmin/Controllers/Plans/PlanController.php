<?php

namespace App\ProjectAdmin\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Plans\CreatePlanRequest;
use App\ProjectAdmin\Requests\Plans\UpdatePlanRequest;
use App\ProjectAdmin\Resources\Plans\PlanResource;
use App\ProjectAdmin\Services\Plans\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlanController extends Controller
{
    public function __construct(
        private readonly PlanService $planService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Get All Plans
    |--------------------------------------------------------------------------
    */

    public function index(\Illuminate\Http\Request $request): AnonymousResourceCollection
    {
        $plans = $this->planService->getAll($request->integer('product_id') ?: null);

        return PlanResource::collection($plans)
            ->additional([
                'success' => true,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Get Deleted Plans
    |--------------------------------------------------------------------------
    */

    public function trashed(): AnonymousResourceCollection
    {
        $plans = $this->planService->getTrashed();

        return PlanResource::collection($plans)
            ->additional([
                'success' => true,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Get One Plan
    |--------------------------------------------------------------------------
    */

    public function show(int $id): JsonResponse
    {
        $plan = $this->planService->getById($id);

        return response()->json([
            'success' => true,
            'data' => new PlanResource($plan),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Plan
    |--------------------------------------------------------------------------
    */

    public function store(
        CreatePlanRequest $request
    ): JsonResponse {
        $plan = $this->planService->create(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Plan created successfully.',
            'data' => new PlanResource($plan),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Plan
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdatePlanRequest $request,
        int $id
    ): JsonResponse {
        $plan = $this->planService->update(
            $id,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Plan updated successfully.',
            'data' => new PlanResource($plan),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Soft Delete Plan
    |--------------------------------------------------------------------------
    */

    public function destroy(int $id): JsonResponse
    {
        $this->planService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Plan deleted successfully.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Restore Plan
    |--------------------------------------------------------------------------
    */

    public function restore(int $id): JsonResponse
    {
        $plan = $this->planService->restore($id);

        return response()->json([
            'success' => true,
            'message' => 'Plan restored successfully.',
            'data' => new PlanResource($plan),
        ]);
    }
}