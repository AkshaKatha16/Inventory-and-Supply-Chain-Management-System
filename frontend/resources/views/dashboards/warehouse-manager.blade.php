@extends('layouts.app')

@section('title', 'Warehouse Manager')
@section('heading', 'Supervisor desk')

@section('content')
    <p class="lede">{{ $navigation['summary'] }}</p>
    @include('dashboards.partials.summary')
    @include('dashboards.partials.modules')
@endsection
