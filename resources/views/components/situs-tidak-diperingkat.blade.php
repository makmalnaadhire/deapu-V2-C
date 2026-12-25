@props(['pesan' => []])

@if ($pesan !== [])
    <section aria-labelledby="judul-tidak-diperingkat" class="bg-paper border border-hairline rounded-card p-5">
        <h2 id="judul-tidak-diperingkat" class="text-base font-semibold text-ink tracking-tight">Situs Tidak Diperingkat ({{ count($pesan) }})</h2>
        <p class="mt-1 text-sm text-mid-gray">Situs ini aktif, tetapi datanya belum lengkap. Lengkapi datanya, lalu buat snapshot baru.</p>
        <ul class="mt-3 list-disc pl-5 space-y-1 text-sm text-ink">
            @foreach ($pesan as $item)
                <li class="break-words">{{ $item }}</li>
            @endforeach
        </ul>
    </section>
@endif
