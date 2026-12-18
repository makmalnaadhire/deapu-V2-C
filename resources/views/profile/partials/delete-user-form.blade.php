<section aria-labelledby="judul-hapus-akun" class="space-y-6">
    <header>
        <h2 id="judul-hapus-akun" class="text-lg font-semibold tracking-tight text-ink">
            Hapus Akun
        </h2>

        <p class="mt-1 text-sm text-mid-gray">
            Setelah akun Anda dihapus, seluruh data yang terkait akan dihapus permanen. Pastikan Anda telah mencadangkan informasi penting terlebih dahulu.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus Akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-semibold tracking-tight text-ink">
                Apakah Anda yakin ingin menghapus akun Anda?
            </h2>

            <p class="mt-1 text-sm text-mid-gray">
                Setelah akun dihapus, seluruh data akun akan hilang permanen. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun.
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="Kata Sandi" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="Masukkan kata sandi Anda"
                    aria-label="Kata sandi konfirmasi hapus akun"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    Hapus Akun Permanen
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
