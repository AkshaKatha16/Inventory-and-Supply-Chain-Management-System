@extends('layouts.app')

@section('title', 'Logistics Coordinator')
@section('heading', 'Dispatch desk')

@section('content')
    <p class="lede">{{ $navigation['summary'] }}</p>
    @include('dashboards.partials.summary')
    @include('dashboards.partials.modules')
@endsection
