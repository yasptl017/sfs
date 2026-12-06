{{-- PDF of the current print page (server-side, via PdfRenderer / the PdfResponse middleware). $styled = Tailwind admin look, otherwise a plain link --}}
<a @if(!empty($styled)) class="secondary-button text-xs py-1 px-2" @endif href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}">PDF</a>
