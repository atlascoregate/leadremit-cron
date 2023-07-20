@component('mail::message')
<h1 style="text-align: center; color: #6777ef;"> {{ env('APP_NAME') }}</h1>
<br>
<p>You just sent {{ $options['currency'].$options['amount'] }} to {{ $options['receiver_name'] }}, Please check and confirm.</p>

@component('mail::button', ['url' => $options['url']])
VIEW
@endcomponent

<p>{{ __('Thanks') }},</p>
<p>{{ env('APP_NAME') }}.</p>
@endcomponent
