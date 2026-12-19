@php $sticker = $reportType === 'cashbook_sticker'; $certificate = $reportType === 'cashbook_certificate'; @endphp
@include('admin.finance.final-voucher-cashbook.book._head', ['paper' => $sticker ? 'A5 landscape' : 'A4 portrait', 'margin' => '10mm', 'css' => '
    .paper { text-align: center; '.($sticker ? 'width: 210mm;' : '').' }
    .frame { border: 2.2pt solid #000; display: flex; flex-direction: column; justify-content: space-around; align-items: center; padding: 6mm 0; }
    .title-page { min-height: 272mm; }
    .sticker { min-height: 124mm; padding: 3mm 0; }
    .band { align-self: stretch; background: #cccccc; font-weight: 700; padding: 3mm 0; }
    .certificate { border: 2.2pt solid #000; margin-top: 70mm; padding: 6mm 14mm 10mm; }
'])
@php $logo = $data['logo_url'] && ! str_contains($data['logo_url'], 'gujarat-forest-logo') ? $data['logo_url'] : asset('images/forest-lion.png'); @endphp
<div class="paper">
    @if($certificate)
        <div class="certificate">
            <img src="{{ $logo }}" alt="Forest Department" style="width:22mm">
            <div style="font-size:22pt; font-weight:700; margin:4mm 0">પ્રમાણ પત્ર</div>
            <p style="font-size:13pt; line-height:2; text-align:justify; text-indent:14mm">આથી પ્રમાણપત્ર આપવામાં આવે છે કે, સદરહુ રજીસ્ટરમાં પેજ નંબર 1 થી {{ $pages ?: '______' }} વિભાગીય કચેરીના ખર્ચની Month: {{ $monthYear }} ની કેશબૂક તરીકે સહી સિક્કા દાગી એકૂન કરવામાં આવેલ છે.</p>
            <div style="margin:22mm 0 0 auto; width:80mm; font-weight:700; font-size:12pt">Deputy Conservator of Forest<br>{{ $officeShort }}</div>
        </div>
    @else
        <div class="frame {{ $sticker ? 'sticker' : 'title-page' }}">
            <div style="font-size:{{ $sticker ? '24pt' : '34pt' }}; font-weight:700">Computerised Cashbook</div>
            <div class="band" style="font-size:{{ $sticker ? '18pt' : '22pt' }}">Month: {{ $monthYear }}</div>
            @if($sticker && $billType)<div style="font-size:11pt; font-weight:700">{{ $billType }}</div>@endif
            <img src="{{ $logo }}" alt="Forest Department" style="width:{{ $sticker ? '30mm' : '48mm' }}">
            @if(! $sticker && $billType)<div style="font-size:14pt; font-weight:700">{{ $billType }}</div>@endif
            <div style="font-size:{{ $sticker ? '18pt' : '22pt' }}; font-weight:700; text-decoration:underline">Year: {{ $yearCode }}</div>
            @unless($sticker)<div style="font-size:24pt; font-weight:700">D-36</div>@endunless
            <div style="font-size:{{ $sticker ? '15pt' : '18pt' }}; font-weight:700">Office of The Deputy Conservator of Forest<br><span style="font-family:'Courier New', monospace">{{ $officeShort }}</span></div>
            @unless($sticker)<svg width="60mm" height="11mm" viewBox="0 0 240 44" fill="none" stroke="#2b2410" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M18 14C6 8 2 24 14 28c14 5 28-14 46-14s24 20 40 20c10 0 18-6 20-12M222 14c12-6 16 10 4 14-14 5-28-14-46-14s-24 20-40 20c-10 0-18-6-20-12M120 22c-10 4-8 18 0 18s10-14 0-18"/></svg>@endunless
        </div>
    @endif
</div>
</body>
</html>
