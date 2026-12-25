@php($icons=[
'box'=>'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5M12 12v10M7.5 4.5l9 5',
'arrow'=>'M4 12h16m-6-6 6 6-6 6',
'grid'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
'list'=>'M4 5h1m4 0h11M4 12h1m4 0h11M4 19h1m4 0h11',
'chart'=>'M4 20V9m8 11V4m8 16v-6',
'bank'=>'M2 9l10-6 10 6H2zm3 3v6m7-6v6m7-6v6M2 21h20',
'mail'=>'M2 5h20v14H2zM2 6l10 8L22 6',
'user'=>'M4 21a8 7 0 0 1 16 0M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
'lock'=>'M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3m-4 4v3',
'eye'=>'M2 12Q12-4 22 12Q12 28 2 12z M15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
'filter'=>'M3 7h4m4 0h10M3 17h10m4 0h4M7 4h4v6H7zM13 14h4v6h-4z',
'store'=>'M3 11l2-7h14l2 7M3 11q3 5 6 0 3 5 6 0 3 5 6 0M5 14v7h14v-7M10 21v-5h4v5',
'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6',
'chat'=>'M3 4h18v13H9l-6 4zM7 9h10m-10 4h6',
'file'=>'M5 2h9l5 5v15H5zM14 2v6h5M9 12h6m-6 4h5',
'plus'=>'M4 12h16M12 4v16'])
<svg class="he-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{$icons[$icon]}}"/></svg>
