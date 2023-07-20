@component('mail::message')

Hello <b>{{$options['senders_name']}}</b>,
<br>
@if($options['status'] == 1)
    you just <b>Approved</b> a KYC request for: 
@elseif($options['status'] == 2)
    you just <b>Rejected</b> a KYC request for: 
@endif
<br>
    Merchant Name : <b>{{$options['name']}}</b> <br>
    Merchant Email : <b>{{$options['email']}}</b>

Thanks,<br>
{{ config('app.name') }}
@endcomponent