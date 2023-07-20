@component('mail::message')
<h1 style="text-align: center; color: #6777ef;"> {{ env('APP_NAME') }}</h1>

<h1>{{ __('Hi') }},</h1>
<p>{{ __('Your settlement account has been created') }}: {{ $payload['bank->name'] }}</p>
<p>{{ __('Account name') }}: {{ $payload['data->account_name'] }}</p>
<p>{{ __('Account number') }}: {{ $payload['data->account_number'] }}</p>

<p>{{ __('Thanks') }},</p>
<p>{{ env('APP_NAME') }}.</p>
@endcomponent
