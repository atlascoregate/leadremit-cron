@component('mail::message')
Dear <b>{{ $options['name'] }}</b>, <br>
Your ticket has been responded to. Kindly login to your dashboard to view the response. <br>

Thanks,<br>
{{ config('app.name') }}
@endcomponent