<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $kind === 'certificate' ? 'પ્રમાણપત્ર' : 'આંકડા મેળવણી પત્ર' }} - {{ $monthNo }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 portrait; margin: 16mm 18mm 16mm 18mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 11.5pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.7; }
        .sheet { width: 174mm; min-height: 250mm; margin: 6mm auto; background: #fff; padding: 12mm 14mm; box-sizing: border-box; position: relative; }
        .code { display: inline-block; margin-bottom: 4mm; font-weight: 700; border: 0.6pt solid #333; padding: 0 6px; font-family: Arial, sans-serif; font-size: 10pt; }
        .addr { white-space: pre-line; font-weight: 700; margin: 8mm 0 6mm; }
        h2 { text-align: center; text-decoration: underline; font-size: 14pt; margin: 8mm 0 6mm; }
        p { margin: 0 0 4mm; text-align: justify; }
        .ind { text-indent: 12mm; }
        .sign { margin-top: 20mm; text-align: right; font-weight: 700; line-height: 1.5; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        @media print { body { background: #fff; } .sheet { margin: 0; padding: 0; width: auto; min-height: 0; }  .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">@include('partials.pdf-link') <button onclick="window.print()">Print / Save as PDF</button> <a href="{{ $back }}">&larr; Reports Centre</a>
    &nbsp; The office address is taken from Division settings (reconciliation address, Gujarati).</div>
<div class="sheet">
    <span class="code">D-36</span>
    @if($kind === 'certificate')
        <div class="addr">ડીવીઝનનું નામ અને સરનામું :-<br>{{ $address }}</div>
        <h2>પ્રમાણપત્ર</h2>
        <p class="ind">આથી પ્રમાણપત્ર આપવામાં આવે છે કે વિભાગીય કચેરી તરફથી સને {{ $fy }} ના વર્ષમાં ખાતાકીય ખર્ચના આંકડા મેળવણાની માહિતી માહે:- {{ $monthNo }} ના માસની આપવામાં આવી છે, તે માંગણી ક્રમાંક ૨૪૦૬/૨૬, તથા ૯૫ તથા ૯૬ અને ૪૪૦૬/૨૬, ૯૫ તથા ૯૬ માં થયેલ જોગવાઈ, ફાળવેલ ગ્રાન્ટ તથા થયેલ ખર્ચ ડીડીઓના કોડ મુજબ છે. તેમજ ઉપાડ અધિકારી દ્વારા નિયત થયેલ યોજના મુજબ અને ફાળવેલ ગ્રાન્ટ પ્રમાણે જ ખર્ચ કરવામાં આવેલ છે. તે બરાબર દર્શાવવામાં આવેલ છે.</p>
        <p style="margin-top:12mm">તા. {{ $date }}</p>
        <div class="sign">{{ $designation }}<br>{{ $officeGu }}</div>
    @else
        <p style="margin-top:6mm">ક્રમાંક :- હિસાબ/અ/ટે.૨/ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; /{{ $fy }}</p>
        <div class="addr" style="margin-top:2mm">{{ $address }}</div>
        <p style="margin-bottom:0">પ્રતિ,<br>નિયંત્રણ અધિકારીશ્રી,<br>રીકન્સીલેશન યુનિટ, ડી.સી.-૬ શાખા,<br>C/o, અધિક મુખ્ય વન સંરક્ષકશ્રીની કચેરી,<br>ગુજરાત રાજ્ય,<br>મથક - રાજકોટ</p>
        <p style="margin-top:5mm"><strong>વિષય :- આંકડા મેળવવાની કામગીરી બાબત.</strong></p>
        <p class="ind">સવિનય જણાવવાનું કે, {{ $officeGu }} ના માહે :- {{ $monthNo }} ના હિસાબોનું સદરવાર ખર્ચના આંકડાઓનું પત્રક આ સાથે સામેલ રાખવામાં આવે છે. જે વિદિત થાય.</p>
        <div class="sign" style="margin-top:12mm">{{ $designation }}<br>{{ $officeGu }}</div>
        <p style="margin-top:12mm"><strong>નકલ સાદર સહ રવાના :-</strong><br>મુખ્ય વન સંરક્ષકશ્રી, {{ $circle ?: '________' }} વન વૃત્ત તરફ માહે :- {{ $monthNo }} ના હિસાબોનું સદરવાર ખર્ચના આંકડાઓનું પત્રકની નકલ સહિત જાણ થવા વિનંતી છે.</p>
        <p>IFMS પત્રક તથા એ.જી. કચેરીની શીટ સાથે ખાતાકીય ખર્ચ તથા આવકનું હેડવાઈઝ આંકડાઓનું મેળવણું કરતાં કોઈ તફાવત જણાય તો .....................................</p>
    @endif
</div>
</body>
</html>
