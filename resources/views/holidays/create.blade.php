@extends('layouts.app')

@section('title', 'Add holiday')

@section('content')
    <x-page-hero title="Add holiday" />
    @include('holidays._form', ['action' => route('holidays.store'), 'method' => 'POST'])
@endsection