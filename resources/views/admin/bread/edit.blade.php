@extends('layouts.admin')

@section('title', 'Edit ' . $bread->name . ' · ' . config('app.name'))
@section('page-title', 'Edit ' . Str::lower($bread->name))

@section('content')
<x-admin.postbox title="Edit {{ Str::lower($bread->name) }}" class="max-w-2xl">
    <form method="POST" action="{{ route('admin.bread.update', [$bread, $record->getKey()]) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.bread._form')
    </form>
</x-admin.postbox>
@endsection
