@component('mail::message')
Dear <b>{{ $options['name'] }}</b>, You have successfully uploaded your KYC documents. <br>

Thanks,<br>
{{ config('app.name') }}
@endcomponent