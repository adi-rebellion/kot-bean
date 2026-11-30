<?php

namespace App\Http\Controllers\Online;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Online\Concerns\ResolvesOnlineRestaurant;
use App\Services\OnlineCustomerVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OnlineAuthController extends Controller
{
    use ResolvesOnlineRestaurant;

    public function __construct(private readonly OnlineCustomerVerificationService $verificationService) {}

    public function sendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:120',
        ]);

        try {
            $this->verificationService->sendOtp(
                $this->restaurant($request),
                $data['email'],
                $data['name'],
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['message' => 'Verification code sent.']);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'code' => 'required|string|size:6',
        ]);

        try {
            $verified = $this->verificationService->verifyOtp(
                $this->restaurant($request),
                $data['email'],
                $data['code'],
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Email verified.',
            'customer' => $verified,
        ]);
    }
}
