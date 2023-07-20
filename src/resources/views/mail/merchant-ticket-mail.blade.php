@component('mail::message')
Dear <b>{{ $options['name'] }}</b>, <br>
<b>{{ $options['merchant_name'] }}</b> has created a ticket with reference <b>{{ $options['reference'] }}</b> at <b>{{ $options['request_at']}}</b>. 
<br>
Kindly login to your dashboard to view the details. <br>

Thanks,<br>
{{ config('app.name') }}
@endcomponent