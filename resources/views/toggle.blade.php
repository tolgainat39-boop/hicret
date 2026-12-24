<form method="post" action="/panel/isletme/{{$type}}/{{$record->id}}">@csrf<button name="active" value="{{$record->active?0:1}}">{{$record->active?'Devre dışı bırak':'Etkinleştir'}}</button></form>
