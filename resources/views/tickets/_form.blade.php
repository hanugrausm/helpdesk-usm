<div class="heading"><h1>{{ $ticket->exists?'Ubah laporan':'Buat tiket' }}</h1></div>
<div class="split">
    <form class="card stack" action="{{ $ticket->exists ? route('tickets.update',$ticket) : route('tickets.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if($ticket->exists) @method('PUT') @endif
        <label>Judul<input required minlength="5" maxlength="120" name="title" value="{{ old('title',$ticket->title) }}" placeholder="Contoh: Wi-Fi tidak tersambung di Lab 2"></label>
        <div class="pair">
            <label>Kategori<select name="category_id" required><option value="">Pilih kategori</option>
                @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected(old('category_id',$ticket->category_id)==$cat->id)>{{ $cat->name }}</option>@endforeach
            </select></label>
            <label>Prioritas<select name="priority" required>@foreach(\App\Models\Ticket::PRIORITIES as $val=>$label)<option value="{{ $val }}" @selected(old('priority',$ticket->priority)===$val)>{{ $label }}</option>@endforeach</select></label>
        </div>
        <label>Lokasi atau layanan <span>(opsional)</span><input name="location" maxlength="100" placeholder="Gedung, ruang, atau nama layanan" value="{{ old('location',$ticket->location) }}"></label>
        <label>Deskripsi<textarea name="description" minlength="10" maxlength="2000" rows="6" required placeholder="Ceritakan kapan kendala muncul dan langkah yang sudah dicoba.">{{ old('description',$ticket->description) }}</textarea></label>
        <label>{{ $ticket->attachment?'Ganti lampiran':'Lampiran' }} <span>(opsional)</span><input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf"><small>JPG, PNG, atau PDF hingga 4 MB. Hindari kata sandi dan data pribadi.</small></label>
        <div class="row"><button class="btn primary"><i aria-hidden="true" class="icon-send"></i>{{ $ticket->exists?'Simpan perubahan':'Kirim tiket' }}</button><a class="btn" href="{{ $ticket->exists ? route('tickets.show',$ticket) : route('tickets.index') }}">Batal</a></div>
    </form>
    <section class="card stack"><h2>Target waktu penanganan</h2>
        @foreach(['high'=>'Layanan utama terhenti','medium'=>'Sebagian fungsi terganggu','low'=>'Kendala ringan'] as $val=>$desc)
        <div><div class="spread"><span class="prio {{ $val }}">{{ \App\Models\Ticket::PRIORITIES[$val] }}</span><b>{{ \App\Models\Ticket::slaHours($val) }} jam</b></div><small>{{ $desc }}</small></div>
        @endforeach
        <p>Target dihitung sejak tiket dibuat, termasuk akhir pekan. Jika dibuka kembali, target baru dihitung sejak waktu pembukaan ulang.</p>
    </section>
</div>
