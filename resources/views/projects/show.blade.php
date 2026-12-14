@extends('layouts.master')
@section('title', $project['name'])

@section('content')
    <project-issues :project='@json($project)'></project-issues>
@endsection