<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','Beranda') · {{ config('app.name') }}</title>
    <meta name="theme-color" content="#172554">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon.png') }}?v=2">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
    <link rel="stylesheet" href="{{ asset('fonts/icons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
@auth
@php
    $me=auth()->user();
    $unread=$me->alerts()->whereNull('read_at')->count();
    $groups=['Layanan'=>[
        ['dashboard','layout-dashboard','Beranda','dashboard|admin.panel|petugas.panel'],
        ['tickets.index','ticket',$me->managesTickets()?'Semua tiket':($me->role==='petugas'?'Tugas saya':'Tiket saya'),'tickets.*'],
        ['alerts','bell','Notifikasi','alerts'],
        ['guide','book-open','Pusat bantuan','guide'],
    ]];
    if($me->managesTickets()) $groups['Administrasi']=[
        ['admin.users','users','Pengguna','admin.users'],
        ['admin.categories','tags','Kategori','admin.categories'],
        ['admin.report','chart-no-axes-combined','Laporan','admin.report'],

    ];
    if($me->role==='owner') $groups['Sistem']=[
        ['admin.logs','history','Log akses','admin.logs'],
        ['admin.audit','clipboard-check','Audit trail','admin.audit'],
        ['admin.health','activity','System Health','admin.health'],
        ['admin.mfa','shield-check','Keamanan 2FA','admin.mfa'],
        ['admin.system','settings','Pengaturan sistem','admin.system*'],
    ];
    if($me->role!=='admin') $groups['Praktikum']=[['mvp.index','panels-top-left','Panel MVP','mvp.index'],['mvvm.index','layers','Panel MVVM','mvvm.index']];
    if($me->role==='dosen') $groups=[];
    if(in_array($me->role,['owner','dosen'],true)) $groups['Akademik']=[
        ['academic.index','layout-dashboard','Portal akademik','academic.index'],
        ['academic.lab','flask-conical','Testing Lab & API','academic.lab'],
        ['academic.rubric','clipboard-check','Rubrik penilaian','academic.rubric'],
        ['academic.document','history','Changelog','academic.document', ['page'=>'changelog']],
        ['academic.document','book-open','Arsitektur & ERD','academic.document', ['page'=>'arsitektur']],
        ['academic.document','code','Dokumentasi API','academic.document', ['page'=>'api']],
        ['academic.document','circle-check-big','Hasil pengujian','academic.document', ['page'=>'pengujian']],
        ['academic.mvc','ticket','Demo MVC','academic.mvc'],
        ['academic.mvp','panels-top-left','Demo MVP','academic.mvp'],
        ['academic.mvvm','layers','Demo MVVM','academic.mvvm'],
    ];
@endphp
<button class="veil" aria-label="Tutup navigasi" data-nav></button>
<aside id="side">
    @include('partials.brand')
    <nav aria-label="Menu utama">
        @foreach($groups as $group=>$links)
            <small>{{ $group }}</small>
            @foreach($links as $link)
                @php [$route,$icon,$label,$pattern]=$link; $params=$link[4]??[]; @endphp
                <a href="{{ route($route,$params) }}" @if(request()->routeIs(...explode('|',$pattern)) && (!$params || request()->route('page')===($params['page']??null))) aria-current="page" @endif>
                    <i aria-hidden="true" class="icon-{{ $icon }}"></i>{{ $label }}
                    @if($route==='alerts' && $unread)<b class="count">{{ $unread }}</b>@endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="side-end">
        <form action="{{ route('logout') }}" method="post">@csrf<button class="signout"><i aria-hidden="true" class="icon-log-out"></i>Keluar</button></form>
    </div>
</aside>
<div class="workspace">
    <header class="top">
        <button class="square mobile" data-nav aria-controls="side" aria-expanded="false" aria-label="Buka navigasi"><i aria-hidden="true" class="icon-menu"></i></button>
        <div class="crumb"><a href="{{ route('dashboard') }}">{{ config('app.name') }}</a><i aria-hidden="true" class="icon-chevron-right"></i><strong>@yield('title','Beranda')</strong></div>
        @if($me->role!=='dosen')<a href="{{ route('alerts') }}" class="bell" aria-label="Notifikasi, {{ $unread }} belum dibaca"><i aria-hidden="true" class="icon-bell"></i>@if($unread)<span></span>@endif</a>@endif
        <a href="{{ route('profile') }}" class="account" aria-label="Profil {{ $me->name }}">
            <span class="avatar">{{ mb_strtoupper(mb_substr($me->name,0,1)) }}{{ mb_strtoupper(mb_substr(explode(' ',$me->name)[1] ?? '',0,1)) }}</span>
            <span><b>{{ $me->name }}</b><small>{{ $me->roleName() }}</small></span>
            <i aria-hidden="true" class="icon-chevron-down"></i>
        </a>
    </header>
    <main>
        @if(config('helpdesk.announcement'))<div class="flash info"><i class="icon-info" aria-hidden="true"></i> {{ config('helpdesk.announcement') }}</div>@endif
        @include('partials.flash')
        @yield('content')
    </main>
</div>
@else
    @yield('content')
@endauth
@include('partials.confirm-dialog')
</body>
</html>
