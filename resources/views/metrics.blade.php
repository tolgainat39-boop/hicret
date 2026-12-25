@if($company->measurement && request()->is('/','katalog','kategori/*','marka/*','urun/*','rehber','bilgi/*') && !request()->getQueryString())
<div class="wrap py-4" x-data="{choice:localStorage.getItem('analytics-choice')}" data-measurement="{{$company->measurement}}" id="analytics-choice">
<p x-show="!choice">Site kullanımını ölçmek için Google analiz çerezlerine izin veriyor musunuz?</p>
@if($links->contains("slug","cerez"))<a class="underline mr-3" href="/bilgi/cerez">Çerez politikası</a>@endif
<button x-show="choice!=='yes'" @click="localStorage.setItem('analytics-choice','yes');location.reload()">Analize izin ver</button>
<button x-show="choice!=='no'" @click="localStorage.setItem('analytics-choice','no');location.reload()" x-text="choice==='yes'?'Analiz iznini geri al':'Reddet'">Reddet</button>
</div>
@endif
