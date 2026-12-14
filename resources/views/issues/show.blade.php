@extends('layouts.master')
@section('title', $issue['key'].' '.$issue['title'])

@section('content')
    <issue-detail :issue='@json($issue)'></issue-detail>
@endsection