@extends('layouts.admin')

@section('title', 'New ' . $bread->name . ' · ' . config('app.name'))
@section('page-title', 'New ' . Str::lower($bread->name))

@section('content')
<x-admin.postbox title="New {{ $bread->name }}" class="max-w-2xl">
    <form method="POST" action="{{ route('admin.bread.store', $bread) }}" enctype="multipart/form-data">
        @csrf
        @include('admin.bread._form')
    </form>
</x-admin.postbox>
@endsection
