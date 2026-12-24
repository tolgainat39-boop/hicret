@extends('layout')
@section('content')
<div class="wrap py-8"><a href="/panel">← Yönetim</a><h1>Roller ve kullanıcılar</h1>
<p>Yetki değiştiğinde açık veritabanı oturumları kapatılır ve WhatsApp yetkisi kaldırılır.</p>
<form class="py-4"><input type="email" name="email" placeholder="E-posta ile ara"><button>Ara</button></form>
@foreach($users as $user)<article>{{$user->name}} · {{$user->email}} · {{$user->role}} · {{$user->email_verified_at?'Doğrulandı':'Doğrulanmadı'}}
@if($user->id!==auth()->id())<form method="post" class="mt-3">@csrf<input type="hidden" name="id" value="{{$user->id}}"><select name="role">@foreach($roles as $role)<option @selected($role===$user->role)>{{$role}}</option>@endforeach</select><input type="password" required name="password" placeholder="Yönetici parolası"><button>Rolü değiştir</button></form>@endif</article>@endforeach
{{$users->links()}}</div>
@endsection
