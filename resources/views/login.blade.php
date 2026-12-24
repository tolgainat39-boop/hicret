@extends('layout')
@section('content')
<article class="mx-auto max-w-md"><h2>Yönetici girişi</h2><form method="post">@csrf<input type="email" name="email" placeholder="E-posta" required><input type="password" name="password" placeholder="Parola" required><button>Giriş yap</button></form></article>
@endsection
