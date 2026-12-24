<article>
<h2>Ödeme dekontu</h2>
<p class="mb-4">Dekontunuz banka hareketleriyle kontrol edildikten sonra ödeme durumu güncellenir.</p>
<form method="post" enctype="multipart/form-data" x-data="receipt" x-ref="upload" @submit.prevent="upload()" @drop.prevent="drop($event.dataTransfer.files)" @dragover.prevent>
@csrf
<label class="grid grid-cols-1 gap-4 w-full p-5 border-2 border-dashed border-slate-300">Dosyayı buraya bırakın veya cihazdan seçin
<input type="file" class="w-full min-w-0" name="receipt" required accept=".pdf,.png,.jpg,.jpeg,.webp" x-ref="file" @change="choose()" :disabled="busy">
<small>PDF, JPG, PNG veya WebP · En fazla 8 MB</small></label>
<label class="md:hidden cursor-pointer underline">Kamerayla çek<input type="file" class="sr-only" accept="image/*" capture="environment" @change="drop($event.target.files)"></label>
<template x-if="preview"><img class="max-h-52" :src="preview" alt="Dekont önizlemesi"></template>
<span x-text="selected"></span>
<progress x-cloak x-show="busy" max="100" :value="progress"></progress>
<p role="alert" class="text-red-700" x-text="error"></p>
<button :disabled="busy" x-text="busy?'Yükleniyor…':error?'Tekrar dene':'Dekont yükle'">Dekont yükle</button>
</form></article>
