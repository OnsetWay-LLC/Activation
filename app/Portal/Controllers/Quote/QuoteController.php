<?php

namespace App\Portal\Controllers\Quote;

use App\Http\Controllers\Controller;
use App\Portal\Requests\Quote\CreateQuoteRequest;
use App\Portal\Resources\Quote\QuoteResource;
use App\Portal\Services\Quote\QuoteService;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    public function __construct(
        private readonly QuoteService $quoteService
    ) {
    }

    public function store(
        CreateQuoteRequest $request
    ): JsonResponse {

        $user = auth('client-api')->user();

        $quote = $this->quoteService->create(
            $user,
            $request->validated()
        );

        $quote->load('plan');

        return response()->json([
            'message' =>
                'Quote request submitted successfully.',

            'data' =>
                new QuoteResource($quote),
        ], 201);
    }

    public function current(): JsonResponse
    {
        $user = auth('client-api')->user();

        $quote =
            $this->quoteService->current(
                $user
            );

        if (! $quote) {
            return response()->json([
                'data' => null,
            ]);
        }

        return response()->json([
            'data' =>
                new QuoteResource($quote),
        ]);
    }
}