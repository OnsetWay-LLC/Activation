<?php

namespace App\ProjectAdmin\Controllers\MailSetting;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\MailSetting\TestMailSettingRequest;
use App\ProjectAdmin\Requests\MailSetting\UpdateMailSettingRequest;
use App\ProjectAdmin\Resources\MailSetting\MailSettingResource;
use App\ProjectAdmin\Services\MailSetting\MailSettingService;
use Illuminate\Http\JsonResponse;

class MailSettingController extends Controller
{
    public function __construct(
        private readonly MailSettingService $mailSettingService
    ) {
    }

    public function show(): JsonResponse
    {
        $settings =
            $this->mailSettingService->get();

        return response()->json([
            'data' =>
                $settings
                    ? new MailSettingResource(
                        $settings
                    )
                    : null,
        ]);
    }

    public function update(
        UpdateMailSettingRequest $request
    ): JsonResponse {

        $admin = auth('admin-api')->user();

        $settings =
            $this->mailSettingService->update(
                $request->validated(),
                $admin->id
            );

        return response()->json([
            'message' =>
                'SMTP settings updated successfully.',

            'data' =>
                new MailSettingResource(
                    $settings
                ),
        ]);
    }

    public function test(
        TestMailSettingRequest $request
    ): JsonResponse {

        $this->mailSettingService->test(
            $request->validated()['email']
        );

        return response()->json([
            'message' =>
                'Test email sent successfully.',
        ]);
    }
}