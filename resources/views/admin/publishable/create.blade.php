@extends('layouts.admin')

@section('title', 'New ' . $label . ' · ' . config('app.name'))
@section('page-title', 'New ' . $label)

@section('content')
@include('admin.publishable._form', ['action' => route('admin.'.$key.'.store')])
@endsection
