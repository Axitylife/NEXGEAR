<?php
// Serve category illustrations when the original product image is unavailable.
$k=(int)($_GET['id']??0);
$kind=match(true){$k<=7=>0,$k<=13=>1,$k<=17=>2,$k<=22=>3,$k<=25=>4,$k<=28=>5,$k<=31=>6,default=>7};
$paths=[
'<rect x="95" y="15" rx="45" width="90" height="130"/><path d="M95 70h90M140 15v55"/><rect x="136" y="33" width="8" height="19" rx="4" fill="currentColor"/>',
'<rect x="30" y="36" rx="7" width="220" height="88"/><path stroke-width="12" stroke-dasharray="12 5" d="M39 54h202M39 72h202M39 90h202"/><path stroke-width="9" d="M92 108h96"/>',
'<rect x="28" y="29" width="224" height="102" rx="12"/><path d="M48 113l65-65-35 65 65-65-35 65 65-65M197 111h35"/>',
'<path d="M71 99V80a69 69 0 0 1 138 0v19h-11V80a58 58 0 0 0-116 0v19z"/><rect x="65" y="76" width="34" height="60" rx="12"/><rect x="181" y="76" width="34" height="60" rx="12"/><path d="M86 128q10 19 52 15" fill="none"/>',
'<rect x="113" y="13" width="54" height="89" rx="27"/><path fill="none" d="M98 66a42 48 0 0 0 84 0M140 114v26M106 141h68M113 45h54M113 56h54"/>',
'<rect x="54" y="35" width="172" height="82" rx="32"/><circle cx="140" cy="76" r="32"/><circle cx="140" cy="76" r="19"/><path d="M119 118l-12 15h66l-12-15"/>',
'<path d="M91 39Q60 33 49 116Q49 156 99 104H181Q231 156 231 116Q220 33 189 39Z"/><path d="M79 72h30M94 57v30"/><circle cx="181" cy="63" r="6"/><circle cx="197" cy="79" r="6"/>',
'<path d="M140 12l71 38v65l-71 36-71-36V50zM69 50l71 36 71-36M140 86v65M104 31l71 36"/>'
];
$c=['#85fbd0','#b3acff','#79ccff','#fcaa83'][$k%4];
header('Content-Type: image/svg+xml');header('Cache-Control: max-age=86400');
echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 280 160" color="'.$c.'"><defs><linearGradient id="g" x2="1" y2="1"><stop stop-color="#42485b"/><stop offset="1" stop-color="#11131c"/></linearGradient></defs><g transform="rotate(-12 140 80)" fill="url(#g)" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round">'.$paths[$kind].'</g></svg>';
