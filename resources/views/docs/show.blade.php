@extends('layouts.master')
@section('title', $page['title'] ?? $space['name'])

@section('content')
    <docs-page :space='@json($space)' :tree='@json($tree)' :page='@json($page)' :ancestors='@json($ancestors)'></docs-page>
@endsection