<x-mail::message>
# Verify your email

Hi {{ $customerName }},

Use this code to continue your pickup order at **{{ $restaurantName }}**:

<x-mail::panel>
**{{ $code }}**
</x-mail::panel>

This code expires in {{ $expiresMinutes }} minutes. If you did not request this, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>