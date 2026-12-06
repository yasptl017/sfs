@php($__map = \Illuminate\Support\Facades\DB::table('talukas')->join('districts', 'districts.id', '=', 'talukas.district_id')->pluck('districts.name', 'talukas.name'))
<script>
    (function () {
        var map = @json($__map);
        var t = document.querySelector('[name="taluka"]'), d = document.querySelector('[name="district"]');
        if (!t || !d) return;
        var fill = function () { var v = map[t.value]; if (v) { d.value = v; } };
        t.addEventListener('change', fill); t.addEventListener('input', fill);
    })();
</script>
