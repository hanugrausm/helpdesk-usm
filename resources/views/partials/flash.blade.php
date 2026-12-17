@foreach(['success','warning'] as $kind)
@if(session($kind))<div class="flash {{ $kind }}" role="status">{{ session($kind) }}</div>@endif
@endforeach
@if($errors->any())
<div class="flash warning" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif
