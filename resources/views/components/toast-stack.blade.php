@php
    $notifications = [];
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        $message = session($type);
        if (is_string($message) && trim($message) !== '') {
            $notifications[] = ['type' => $type, 'message' => $message];
        }
    }

    $status = session('status');
    $statusMessages = [
        'verification-link-sent' => 'Tautan verifikasi baru telah dikirim.',
        'profile-updated' => 'Perubahan profil berhasil disimpan.',
        'password-updated' => 'Kata sandi berhasil diperbarui.',
    ];
    if (is_string($status) && trim($status) !== '') {
        $notifications[] = [
            'type' => 'success',
            'message' => $statusMessages[$status] ?? $status,
        ];
    }
@endphp

<div x-data="toastStack(@js($notifications))"
    class="fixed top-20 right-4 z-[120] flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-2 pointer-events-none"
    data-toast-region role="region" aria-label="Notifikasi">
    <template x-for="notification in notifications" :key="notification.id">
        <div x-show="notification.visible" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0 opacity-100" x-transition:leave-end="translate-x-2 opacity-0"
            @mouseenter="pause(notification.id)" @mouseleave="resume(notification.id)"
            @focusin="pause(notification.id)" @focusout="if (!$el.contains($event.relatedTarget)) resume(notification.id)"
            :role="notification.type === 'error' ? 'alert' : 'status'"
            :aria-label="notification.type === 'success' ? 'Berhasil' : notification.type === 'error' ? 'Terjadi kesalahan' : notification.type === 'warning' ? 'Perhatian' : 'Informasi'"
            class="pointer-events-auto flex items-start gap-3 rounded-lg bg-brand-forest px-4 py-3 text-white shadow-lg">
            <span class="mt-0.5 shrink-0"
                :class="notification.type === 'success' ? 'text-brand-lime' : notification.type === 'error' ? 'text-red-300' : notification.type === 'warning' ? 'text-amber-300' : 'text-sky-300'"
                aria-hidden="true">
                <x-icon x-show="notification.type === 'success'" class="text-base fa-solid fa-circle-check" />
                <x-icon x-show="notification.type === 'error'" class="text-base fa-solid fa-circle-exclamation" />
                <x-icon x-show="notification.type === 'warning'" class="text-base fa-solid fa-triangle-exclamation" />
                <x-icon x-show="notification.type === 'info'" class="text-base fa-solid fa-circle-info" />
            </span>
            <p class="flex-1 pt-0.5 text-sm leading-5 text-white" x-text="notification.message"></p>
            <button type="button" @click="dismiss(notification.id)" aria-label="Tutup pemberitahuan"
                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-white/60 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-lime">
                <x-icon class="text-xs fa-solid fa-xmark" />
            </button>
        </div>
    </template>
</div>
