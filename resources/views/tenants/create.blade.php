<x-guest-layout>
    @section('title', 'Siapkan bisnis pertama')
    <x-auth.shell eyebrow="Langkah 2 dari 2" heading="Satu langkah lagi, tokomu siap jualan."
        description="Nama dan jenis usaha dipakai untuk struk, katalog awal, dan menu yang muncul. Semuanya bisa diubah nanti.">
        <div>
            <div class="flex items-center gap-2 mb-6" aria-hidden="true">
                <span class="h-1.5 flex-1 rounded-full bg-brand-forest"></span>
                <span class="h-1.5 flex-1 rounded-full bg-brand-forest"></span>
            </div>
            <p class="mb-3 text-sm font-medium text-primary-600">Langkah 2 dari 2 · Bisnis pertama</p>
            <h1 class="font-heading text-4xl font-semibold tracking-[-0.055em] text-ink-900">Siapkan tokomu.</h1>
            <p class="mt-3 mb-8 text-sm leading-6 text-ink-700">Akunmu sudah jadi. Isi data bisnis, lalu tambahkan katalog dan mulai jualan.</p>
            @if ($errors->any())
                <div role="alert" class="p-4 mb-6 text-sm border rounded-xl border-red-200 bg-red-50 text-red-800">
                    <ul class="pl-4 space-y-1 list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form action="{{ route('tenants.store') }}" method="post" data-turbo-frame="_top" enctype="multipart/form-data" x-data="{ submitting: false }" @submit="submitting = true"
                class="[&_label]:font-medium [&_label]:text-ink-900 [&_input:not([type=file])]:rounded-xl [&_input:not([type=file])]:px-4 [&_input:not([type=file])]:py-3 [&_input:not([type=file])]:text-sm [&_select]:rounded-xl [&_select]:px-4 [&_select]:py-3 [&_select]:text-sm [&_textarea]:rounded-xl [&_textarea]:px-4 [&_textarea]:py-3 [&_textarea]:text-sm [&_input]:transition [&_input:focus]:border-primary-600 [&_input:focus]:ring-4 [&_input:focus]:ring-primary-600/10 [&_select:focus]:border-primary-600 [&_select:focus]:ring-4 [&_select:focus]:ring-primary-600/10 [&_textarea:focus]:border-primary-600 [&_textarea:focus]:ring-4 [&_textarea:focus]:ring-primary-600/10 [&_details]:rounded-xl">
                @include('tenants.partials-form')
                <button :disabled="submitting"
                    class="flex w-full items-center justify-center mt-8 rounded-xl bg-brand-forest px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-brand-forest-hover disabled:cursor-wait disabled:opacity-60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                    <span x-text="submitting ? 'Menyimpan…' : 'Simpan & buka GrowPOS'">Simpan & buka GrowPOS</span><span class="ml-2" aria-hidden="true">→</span>
                </button>
            </form>
            <form method="post" action="{{ route('logout') }}" class="mt-5 text-center">@csrf<button class="text-sm transition text-ink-700 hover:text-ink-900">Bukan akunmu? Keluar</button></form>
        </div>
    </x-auth.shell>
</x-guest-layout>
