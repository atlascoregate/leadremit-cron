@component('mail::message')

Hello <b>{{$options['name']}}</b>,
<br>
Your {{$options['kyc_method']}} request has been 
@if($options['status'] == 1)
    <b>Approved</b>.
@elseif($options['status'] == 2)
    <b>Rejected</b>.
@endif

Thanks,<br>
{{ config('app.name') }}
@endcomponent