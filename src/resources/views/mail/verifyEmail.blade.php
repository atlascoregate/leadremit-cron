@component('mail::message')
<h1 style="text-align: center; color: #6777ef;"> {{ env('APP_NAME') }}</h1>
<h1>{{ __('Hello') }},</h1>
<p>Welcome aboard.</p>
<p>{{ __('Please complete your account setup by verifying your email address with Sarepay. click the link below to verify. ')}}</p>
@component('mail::button', ['url' => route('user.verify.email', $token)])
Verify Email
@endcomponent
<p>{{ __('Please ignore this email if you didn’t create an account with this address.') }}:</p>
<p>{{ __('If you have any questions visit our FAQs section or send an email to support@sarepay.com') }}:</p>
<p>{{ __('Thanks') }},</p>
<p>{{ env('APP_NAME') }}.</p>
@endcomponent