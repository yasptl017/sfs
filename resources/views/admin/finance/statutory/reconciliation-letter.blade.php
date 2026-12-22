<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $kind === 'certificate' ? 'પ્રમાણપત્ર' : 'આંકડા મેળવણી પત્ર' }} - {{ $monthNo }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 portrait; margin: 16mm 18mm 16mm 18mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 11.5pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.75; }
        .sheet { width: 174mm; min-height: 250mm; margin: 6mm auto; background: #fff; padding: 12mm 14mm; box-sizing: border-box; position: relative; }
        .top-right { margin-left: 52%; }
        .code { display: block; font-weight: 700; font-family: Arial, sans-serif; font-size: 14pt; margin-bottom: 2mm; }
        .addr { white-space: pre-line; font-weight: 500; line-height: 1.6; }
        .addr-title { font-weight: 700; }
        h2 { text-align: center; font-size: 15pt; font-weight: 700; margin: 22mm 0 12mm; }
        p { margin: 0 0 4mm; text-align: justify; }
        .ind { text-indent: 12mm; }
        .subject { margin: 6mm 0 6mm 12mm; font-weight: 700; }
        .copy-body { margin: 2mm 0 5mm 14mm; }
        .sign { margin-top: 22mm; text-align: right; font-weight: 700; line-height: 1.6; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        @media print { body { background: #fff; } .sheet { margin: 0; padding: 0; width: auto; min-height: 0; }  .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">@include('partials.pdf-link') <button onclick="window.print()">Print / Save as PDF</button> <a href="{{ $back }}">&larr; All reports</a>
    &nbsp; The office address is taken from Division settings (reconciliation address, Gujarati).</div>
<div class="sheet">
    @if($kind === 'certificate')
        <div class="top-right">
            <span class="code">D-36</span>
            <div class="addr"><span class="addr-title">ડિવીઝનનું નામ અને સરનામું :-</span><br>{{ $address }}</div>
        </div>
        <h2>પ્રમાણપત્ર</h2>
        <p class="ind">આથી પ્રમાણપત્ર આપવામાં આવે છે કે વિભાગીય કચેરી તરફથી સને {{ $fy }} ના વર્ષમાં ખાતાકીય ખર્ચના આંકડા મેળવણાની માહિતી માહે:- {{ $monthNo }} ના માસની આપવામાં આવી છે, તે માંગણી ક્રમાંક ૨૪૦૬/૨૬, તથા ૯૫ તથા ૯૬ અને ૪૪૦૬/૨૬, ૯૫ તથા ૯૬ માં થયેલ જોગવાઈ, ફાળવેલ ગ્રાન્ટ તથા થયેલ ખર્ચ ડીડીઓના કોડ મુજબ છે. તેમજ ઉપાડ અધિકારી દ્વારા નિયત થયેલ યોજના મુજબ અને ફાળવેલ ગ્રાન્ટ પ્રમાણે જ ખર્ચ કરવામાં આવેલ છે. તે બરાબર દર્શાવવામાં આવેલ છે.</p>
        <p style="margin-top:14mm">તા. {{ $date }}</p>
        <div class="sign">{{ $designation }}<br>{{ $officeGu }}</div>
    @else
        <div class="top-right">
            <span class="code">D-36</span>
            <p style="margin:0 0 3mm; text-align:left">ક્રમાંક :- હિસાબ/અ/ટે.૨/ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; /{{ $fy }}</p>
            <div class="addr"><span class="addr-title">{{ $designation }}ની કચેરી</span><br>{{ $address }}</div>
        </div>
        <p style="margin:12mm 0 0; text-align:left">પ્રતિ,<br>નિયંત્રણ અધિકારીશ્રી,<br>રીકન્સીલેશન યુનિટ, ડી.સી.-૬ શાખા,<br>C/o, અધિક મુખ્ય વન સંરક્ષકશ્રીની કચેરી,<br>ગુજરાત રાજ્ય,<br>મથક - રાજકોટ</p>
        <p class="subject">વિષય :- આંકડા મેળવવાની કામગીરી બાબત.</p>
        <p class="ind">સવિનય જણાવવાનું કે, {{ $officeGu }} ના માહે :- {{ $monthNo }} ના હિસાબોનું સદરવાર ખર્ચના આંકડાઓનું પત્રક આ સાથે સામેલ રાખવામાં આવે છે. જે વિદિત થાય.</p>
        <div class="sign" style="margin-top:18mm">{{ $designation }}<br>{{ $officeGu }}</div>
        <p style="margin:14mm 0 0; font-weight:700">નકલ સાદર સહ રવાના :-</p>
        <p class="copy-body">મુખ્ય વન સંરક્ષકશ્રી, {{ $circle ?: '________' }} વન વૃત્ત તરફ માહે :- {{ $monthNo }} ના હિસાબોનું સદરવાર ખર્ચના આંકડાઓનું પત્રકની નકલ સહિત જાણ થવા વિનંતી છે.</p>
        <p class="copy-body">IFMS પત્રક તથા એ.જી. કચેરીની શીટ સાથે ખાતાકીય ખર્ચ તથા આવકનું હેડવાઈઝ આંકડાઓનું મેળવણું કરતાં કોઈ તફાવત જણાય તો .....................................</p>
    @endif
</div>
</body>
</html>
