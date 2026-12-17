@foreach(['success','warning'] as $kind)
@if(session($kind))
<div class="flash {{ $kind }} flash-dismissable" role="status">
    <i class="{{ $kind==='success' ? 'icon-check-circle' : 'icon-alert-triangle' }}" aria-hidden="true"></i>
    <div>{{ session($kind) }}</div>
    <button type="button" data-dismiss-flash aria-label="Tutup pemberitahuan"><i class="icon-x" aria-hidden="true"></i></button>
</div>
@endif
@endforeach
@if($errors->any())
<div class="flash warning flash-dismissable" role="alert">
    <i class="icon-alert-triangle" aria-hidden="true"></i>
    <div>@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    <button type="button" data-dismiss-flash aria-label="Tutup pesan kesalahan"><i class="icon-x" aria-hidden="true"></i></button>
</div>
@endif
