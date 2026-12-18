{{-- Dipasang sebelum CSS dimuat agar kelas kurangi-gerak sudah ada di <html> sebelum halaman digambar (tanpa kedipan animasi). --}}
<script>
    (function () {
        var pilihan = null;
        try { pilihan = window.localStorage.getItem('deapu-kurangi-gerak'); } catch (e) { pilihan = null; }
        var sistem = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
        if (pilihan === '1' || (pilihan === null && sistem)) document.documentElement.classList.add('kurangi-gerak');
    })();
</script>
