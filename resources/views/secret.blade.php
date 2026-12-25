<div class="secret" x-data="{visible:false}">
<input type="password" :type="visible?'text':'password'" autocomplete="{{$auto}}" id="{{$field}}" name="{{$field}}" minlength="{{$auto==='new-password'?12:1}}" required>
<button type="button" :aria-pressed="visible" aria-controls="{{$field}}" :aria-label="visible?'Parolayı gizle':'Parolayı göster'" @click="visible=!visible">@include('symbol',['icon'=>'eye'])</button>
</div>
