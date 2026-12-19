@props([
    'action',
    'itemName' => 'item ini',
    'title' => 'Konfirmasi Penghapusan',
    'message' => null,
    'buttonClass' => 'text-xs font-semibold text-rose-600 hover:text-rose-800',
    'buttonText' => 'Hapus',
    'confirmText' => 'Ya, Hapus',
    'cancelText' => 'Batal',
    'ariaLabel' => null,
])

@php
    $resolvedMessage = $message ?? "Apakah Anda yakin ingin menghapus {$itemName}? Tindakan ini bersifat permanen dan tidak dapat dibatalkan.";
@endphp

<form action="{{ $action }}" method="POST" class="inline">
    @csrf
    @method('DELETE')
    <button
        type="button"
        data-delete-trigger
        data-delete-title="{{ $title }}"
        data-delete-item="{{ $itemName }}"
        data-delete-message="{{ $resolvedMessage }}"
        data-delete-confirm="{{ $confirmText }}"
        data-delete-cancel="{{ $cancelText }}"
        @if($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
        class="{{ $buttonClass }}"
    >
        {{ $buttonText }}
    </button>
</form>

@once
    <div
        id="ecofab-delete-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ecofab-delete-modal-title"
        aria-describedby="ecofab-delete-modal-desc"
    >
        <!-- Backdrop -->
        <div
            data-delete-backdrop
            class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
        ></div>

        <!-- Modal Panel -->
        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl transition-all">
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 id="ecofab-delete-modal-title" class="text-base font-bold text-slate-900">
                            Konfirmasi Penghapusan
                        </h3>
                        <p id="ecofab-delete-modal-item" class="mt-1 inline-block max-w-full truncate rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700"></p>
                        <p id="ecofab-delete-modal-desc" class="mt-2.5 text-sm leading-relaxed text-slate-600"></p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    id="ecofab-delete-cancel-btn"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400/30"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="ecofab-delete-confirm-btn"
                    class="inline-flex items-center justify-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-rose-800 focus:outline-none focus:ring-2 focus:ring-rose-500/30"
                >
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__ecofabDeleteModalInit) return;
            window.__ecofabDeleteModalInit = true;

            const modal = document.getElementById('ecofab-delete-modal');
            const titleEl = document.getElementById('ecofab-delete-modal-title');
            const itemEl = document.getElementById('ecofab-delete-modal-item');
            const descEl = document.getElementById('ecofab-delete-modal-desc');
            const confirmBtn = document.getElementById('ecofab-delete-confirm-btn');
            const cancelBtn = document.getElementById('ecofab-delete-cancel-btn');
            const backdrop = modal ? modal.querySelector('[data-delete-backdrop]') : null;

            let activeForm = null;
            let lastTrigger = null;

            function openModal(trigger) {
                if (!modal) return;
                activeForm = trigger.closest('form');
                lastTrigger = trigger;

                titleEl.textContent = trigger.dataset.deleteTitle || 'Konfirmasi Penghapusan';

                const itemText = trigger.dataset.deleteItem || '';
                if (itemText) {
                    itemEl.textContent = itemText;
                    itemEl.classList.remove('hidden');
                } else {
                    itemEl.classList.add('hidden');
                }

                descEl.textContent = trigger.dataset.deleteMessage || 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';
                confirmBtn.textContent = trigger.dataset.deleteConfirm || 'Ya, Hapus';
                cancelBtn.textContent = trigger.dataset.deleteCancel || 'Batal';

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');

                cancelBtn.focus();
            }

            function closeModal() {
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                activeForm = null;
                if (lastTrigger && typeof lastTrigger.focus === 'function') {
                    lastTrigger.focus();
                }
                lastTrigger = null;
            }

            document.addEventListener('click', function (event) {
                const trigger = event.target.closest('[data-delete-trigger]');
                if (trigger) {
                    event.preventDefault();
                    openModal(trigger);
                }
            });

            if (confirmBtn) {
                confirmBtn.addEventListener('click', function () {
                    if (activeForm) {
                        const formToSubmit = activeForm;
                        closeModal();
                        formToSubmit.submit();
                    }
                });
            }

            if (cancelBtn) {
                cancelBtn.addEventListener('click', closeModal);
            }

            if (backdrop) {
                backdrop.addEventListener('click', closeModal);
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>
@endonce
