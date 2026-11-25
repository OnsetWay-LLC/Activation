<?php

namespace App\Portal\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Portal\Services\Registration\RegistrationService;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService
    ) {
    }

    public function verify(string $token): View
    {
        $status = $this->registrationService->verifyEmail($token);

        return view('emails.registration.email-verified', [
            'status' => $status,
        ]);
    }
}