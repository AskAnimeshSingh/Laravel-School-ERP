@extends('layouts.app')

@section('title', 'Edit holiday')

@section('content')
    <x-page-hero title="Edit holiday" />
    @include('holidays._form', ['action' => route('holidays.update', $holiday), 'method' => 'PUT', 'holiday' => $holiday])
@endsection