@extends('layouts.master')
@section('title', $user['name'])

@section('content')
    <users-detail :user='@json($user)'></users-detail>
@endsection
