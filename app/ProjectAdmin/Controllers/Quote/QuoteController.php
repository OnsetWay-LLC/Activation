<?php

namespace App\ProjectAdmin\Controllers\Quote;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Quote\ListQuotesRequest;
use App\ProjectAdmin\Resources\Quote\QuoteResource;
use App\ProjectAdmin\Services\Quote\QuoteService;
use Illuminate\Http\JsonResponse;
use App\ProjectAdmin\Requests\Quote\UpdateQuoteRequest;
use App\ProjectAdmin\Requests\Quote\ApproveQuoteRequest;
use App\ProjectAdmin\Requests\Quote\RejectQuoteRequest;

class QuoteController extends Controller
{
    public function __construct(
        private readonly QuoteService $quoteService
    ) {
    }

    public function index(
        ListQuotesRequest $request
    ) {
        return QuoteResource::collection(
            $this->quoteService->index(
                $request->validated()
            )
        );
    }

    public function show(
        int $id
    ): JsonResponse {

        $admin = auth('admin-api')->user();

        abort_unless(
            $admin
            && $admin->hasAdminPermission(
                'quotes.view'
            ),
            403
        );

        $quote =
            $this->quoteService
                ->findOrFail($id);

        return response()->json([
            'data' =>
                new QuoteResource($quote),
        ]);
    }

    public function update(
    UpdateQuoteRequest $request,
    int $id
): JsonResponse {

    $quote = $this->quoteService->update(
        $id,
        $request->validated()
    );

    return response()->json([
        'message' => 'Quote updated successfully.',
        'data' => new QuoteResource($quote),
    ]);
}

public function approve(
    ApproveQuoteRequest $request,
    int $id
): JsonResponse {

    $admin = auth('admin-api')->user();

    $quote = $this->quoteService->approve(
        $id,
        $request->validated(),
        $admin->id
    );

    return response()->json([
        'message' =>
            'Quote approved successfully. Email has been queued for the client.',

        'data' =>
            new QuoteResource($quote),
    ]);
}

public function reject(
    RejectQuoteRequest $request,
    int $id
): JsonResponse {

    $admin = auth('admin-api')->user();

    $quote = $this->quoteService->reject(
        $id,
        $request->validated(),
        $admin->id
    );

    return response()->json([
        'message' =>
            'Quote rejected successfully.',

        'data' =>
            new QuoteResource($quote),
    ]);
}

public function send(
    int $id
): JsonResponse {

    $quote =
        $this->quoteService->send($id);

    return response()->json([
        'message' =>
            'Quote email has been queued successfully.',

        'data' =>
            new QuoteResource($quote),
    ]);
}
}