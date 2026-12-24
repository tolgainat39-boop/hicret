@extends('layout')
@section('content')
<div class="wrap py-8"><h1>Yeni parola</h1><form action="/parola" method="post">@csrf
<input type="hidden" name="token" value="{{$token}}"><input required name="email" type="email" value="{{request('email')}}"><input required type="password" name="password" minlength="12" placeholder="Yeni parola"><input required type="password" name="password_confirmation" placeholder="Parola tekrarı"><button>Kaydet</button></form></div>
@endsection
