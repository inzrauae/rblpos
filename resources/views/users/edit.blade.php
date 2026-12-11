@extends('layouts.app')
@section('title','Edit User')
@section('page_title','✏️ Edit User — {{ $user->name }}')
@section('content')
@include('users._form')
@endsection
