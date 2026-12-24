@extends('layout')
@section('content')
<div class="wrap py-10"><h1>Sipariş taslağı #{{$number}}</h1><article><form method="post">@csrf<input type="email" name="email" placeholder="E-posta adresiniz" required><button>Sepeti incele</button></form></article></div>
@endsection
