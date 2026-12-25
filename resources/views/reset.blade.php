@extends('layout')
@section('access','1')
@section('title','Yeni parola')
@section('content')
<h1>Yeni parola</h1><p>En az 12 karakterli bir parola belirleyin.</p>
<form action="/parola" class="stack" method="post">@csrf
<input type="hidden" name="token" value="{{$token}}">
<label>E-posta adresi<input required name="email" type="email" autocomplete="email" value="{{request('email')}}"></label>
@foreach(['password'=>'Yeni parola','password_confirmation'=>'Parola tekrarı'] as $field=>$label)
<div><label for="{{$field}}">{{$label}}</label>@include('secret',['auto'=>'new-password'])</div>
@endforeach
<button>Parolayı kaydet</button></form>
@endsection
