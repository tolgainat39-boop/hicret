<div class="grid md:grid-cols-2 gap-4">
@foreach(['brands'=>'Marka','categories'=>'Kategori'] as $type=>$name)
<article><details><summary class="font-bold cursor-pointer">{{$name}} yönetimi</summary>
@foreach(collect([null])->concat($type==='brands'?$brands:$categories) as $node)
<details class="my-4"><summary class="cursor-pointer">{{$node?->name??'Yeni kayıt'}}</summary>
<form action="/panel/tanim/{{$type}}" method="post" enctype="multipart/form-data" class="mt-5">@csrf
@if($node)<input name="id" type="hidden" value="{{$node->id}}">@endif
<input name="name" required placeholder="{{$name}} adı" value="{{$node?->name}}">
@if($type==='categories')
<input type="hidden" name="navigation" value="1"><label>Sıra <input type="number" name="position" value="{{$node?->position??0}}"></label>
<label><input type="checkbox" value="1" name="show_menu" @checked($node?->show_menu??true)> Menü</label>
<label><input type="checkbox" value="1" name="show_home" @checked($node?->show_home??true)> Ana sayfa</label>
<textarea name="fields" placeholder="Teknik alanlar, her satırda bir ad">{{$node?->fields}}</textarea>
<select name="parent_id"><option value="">Ana kategori</option>@foreach($categories as $cat)@if($cat->id!==$node?->id)<option value="{{$cat->id}}" @selected($node?->parent_id===$cat->id)>{{$cat->name}}</option>@endif @endforeach</select>@endif
<textarea name="description" placeholder="Açıklama">{{$node?->description}}</textarea><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><button>Kaydet</button></form>
@if($node)<a class="action-link" href="/{{$type==='brands'?'marka':'kategori'}}/{{$node->slug}}">Sayfayı incele</a>@endif</details>
@endforeach</details></article>
@endforeach</div>
