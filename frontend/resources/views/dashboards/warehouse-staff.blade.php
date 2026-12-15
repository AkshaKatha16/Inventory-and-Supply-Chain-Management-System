@extends('layouts.app')

@section('title', 'Warehouse Staff')
@section('heading', 'Floor desk')

@section('content')
    <p class="lede">{{ $navigation['summary'] }}</p>
    @include('dashboards.partials.summary')
    @include('dashboards.partials.modules')
@endsection
