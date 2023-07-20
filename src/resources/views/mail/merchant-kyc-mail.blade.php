@component('mail::message')
Dear <b>{{ $options['name'] }}</b>, You have successfully uploaded your KYC documents. <br>
@if($options['status'] == 1)
    The status is: <b>Approved</b>. 
@elseif($options['status'] == 2)
    The status is: <b>Rejected</b>.
@else
    The status is: <b>Pending</b>.
@endif

Thanks,<br>
{{ config('app.name') }}
@endcomponent