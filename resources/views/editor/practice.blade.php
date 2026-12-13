@extends('layouts.app')
@section('title', 'Latihan publik')
@section('content')
<header class="page-title"><p class="eyebrow">Tim konten</p><h1>Latihan publik</h1></header>
<div class="room-grid">
<section class="panel stack">
    <h2>Kasus</h2>
    @foreach($cases as $item)
        @isset($item->edition->catalog['drafts'][$item->case_key])
            <a href="{{ route('practice.show', $item) }}">{{ $item->case_key }} · {{ $item->current ? 'Terbit r'.$item->current->revision : 'Privat' }}</a>
        @endisset
    @endforeach
</section>
<form method="post" class="panel stack" action="{{ route('practice.store') }}">
    @csrf
    <h2>Buat draf</h2>
    <label>ID kasus permanen <input required name="case_key" value="{{ old('case_key') }}" pattern="[a-z][a-z0-9-]{0,79}"></label>
    <label>ID edisi latihan baru atau yang sudah ada <input required name="edition" list="editions" value="{{ old('edition') }}"></label>
    <datalist id="editions">@foreach($editions as $edition)<option value="{{ $edition->slug }}">@endforeach</datalist>
    <label>Isi kasus (JSON) <textarea required rows="14" name="draft">{{ old('draft') }}</textarea></label>
    <button class="button primary">Buat draf</button>
</form>
</div>
@endsection
