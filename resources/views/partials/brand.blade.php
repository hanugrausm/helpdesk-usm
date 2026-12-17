<a class="brand" href="{{ url('/') }}">
    <span class="brand-mark"><img src="{{ asset('images/helpdesk-logo.png') }}?v=2" alt="" width="38" height="38" decoding="async"></span>
    <b>@if(config('app.name') === 'Helpdesk USM')Helpdesk <em>USM</em>@else{{ config('app.name') }}@endif</b>
</a>
