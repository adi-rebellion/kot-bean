<?php

namespace App\Services;

use App\Mail\OnlineOrderVerificationMail;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OnlineCustomerVerificationService
{
    private const int CODE_TTL_MINUTES = 10;

    private const int SESSION_TTL_MINUTES = 180;

    public function sendOtp(Restaurant $restaurant, string $email, string $name): void
    {
        $email = $this->normalizeEmail($email);
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('Name is required.');
        }

        $rateKey = sprintf('online-otp:%d:%s', $restaurant->id, $email);
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw new InvalidArgumentException('Too many verification attempts. Please try again later.');
        }

        RateLimiter::hit($rateKey, 3600);

        $code = (string) random_int(100000, 999999);
        $cacheKey = $this->otpCacheKey($restaurant->id, $email);

        Cache::put($cacheKey, [
            'code_hash' => hash('sha256', $code),
            'name' => $name,
            'attempts' => 0,
        ], now()->addMinutes(self::CODE_TTL_MINUTES));

        Mail::to($email)->send(new OnlineOrderVerificationMail(
            restaurantName: $restaurant->name,
            customerName: $name,
            code: $code,
            expiresMinutes: self::CODE_TTL_MINUTES,
        ));
    }

    /** @return array{name: string, email: string} */
    public function verifyOtp(Restaurant $restaurant, string $email, string $code): array
    {
        $email = $this->normalizeEmail($email);
        $code = trim($code);

        $cacheKey = $this->otpCacheKey($restaurant->id, $email);
        /** @var array{code_hash: string, name: string, attempts: int}|null $payload */
        $payload = Cache::get($cacheKey);

        if ($payload === null) {
            throw new InvalidArgumentException('Verification code has expired. Request a new one.');
        }

        if ($payload['attempts'] >= 5) {
            Cache::forget($cacheKey);
            throw new InvalidArgumentException('Too many failed attempts. Request a new code.');
        }

        if (! hash_equals($payload['code_hash'], hash('sha256', $code))) {
            $payload['attempts']++;
            Cache::put($cacheKey, $payload, now()->addMinutes(self::CODE_TTL_MINUTES));
            throw new InvalidArgumentException('Invalid verification code.');
        }

        Cache::forget($cacheKey);
        $this->markSessionVerified($restaurant, $email, $payload['name']);

        return [
            'email' => $email,
            'name' => $payload['name'],
        ];
    }

    public function markSessionVerified(Restaurant $restaurant, string $email, string $name): void
    {
        $email = $this->normalizeEmail($email);
        $token = Str::random(48);

        session()->put($this->sessionKey($restaurant->id), [
            'token' => hash('sha256', $token),
            'email' => $email,
            'name' => $name,
            'verified_at' => now()->toIso8601String(),
        ]);

        session()->put($this->sessionTokenKey($restaurant->id), $token);
    }

    /** @return array{email: string, name: string}|null */
    public function verifiedCustomer(Restaurant $restaurant): ?array
    {
        /** @var array{token: string, email: string, name: string}|null $data */
        $data = session()->get($this->sessionKey($restaurant->id));
        $plain = session()->get($this->sessionTokenKey($restaurant->id));

        if ($data === null || ! is_string($plain)) {
            return null;
        }

        if (! hash_equals($data['token'], hash('sha256', $plain))) {
            return null;
        }

        return [
            'email' => $data['email'],
            'name' => $data['name'],
        ];
    }

    public function requireVerified(Restaurant $restaurant): array
    {
        $verified = $this->verifiedCustomer($restaurant);

        if ($verified === null) {
            throw new InvalidArgumentException('Please verify your email before placing an order.');
        }

        return $verified;
    }

    public function clearSession(Restaurant $restaurant): void
    {
        session()->forget([
            $this->sessionKey($restaurant->id),
            $this->sessionTokenKey($restaurant->id),
        ]);
    }

    private function normalizeEmail(string $email): string
    {
        $email = strtolower(trim($email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }

        return $email;
    }

    private function otpCacheKey(int $restaurantId, string $email): string
    {
        return sprintf('online_otp:%d:%s', $restaurantId, $email);
    }

    private function sessionKey(int $restaurantId): string
    {
        return sprintf('online_customer_verified_%d', $restaurantId);
    }

    private function sessionTokenKey(int $restaurantId): string
    {
        return sprintf('online_customer_token_%d', $restaurantId);
    }
}
