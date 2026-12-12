{{-- Modal Konfirmasi Verifikasi Interaktif (Batal / Lanjutkan) Modul Gudang --}}
<div
    x-data="{
        open: false,
        title: 'Konfirmasi Tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan proses ini?',
        detail: '',
        confirmText: 'Lanjutkan',
        cancelText: 'Batal',
        variant: 'primary',
        formId: null,
        actionUrl: null,
        httpMethod: 'DELETE',
        submitting: false,
        openModal(payload) {
            this.title = payload.title || 'Konfirmasi Tindakan';
            this.message = payload.message || 'Apakah Anda yakin ingin melanjutkan proses ini?';
            this.detail = payload.detail || '';
            this.confirmText = payload.confirmText || 'Lanjutkan';
            this.cancelText = payload.cancelText || 'Batal';
            this.variant = payload.variant || 'primary';
            this.formId = payload.formId || null;
            this.actionUrl = payload.actionUrl || null;
            this.httpMethod = payload.httpMethod || 'DELETE';
            this.submitting = false;
            this.open = true;
        },
        closeModal() {
            if (!this.submitting) {
                this.open = false;
            }
        },
        proceed() {
            this.submitting = true;
            if (this.formId) {
                const form = document.getElementById(this.formId);
                if (form) {
                    if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                        this.submitting = false;
                        this.open = false;
                        return;
                    }
                    form.submit();
                    return;
                }
            }
            if (this.actionUrl) {
                const dynamicForm = this.$refs.dynamicActionForm;
                dynamicForm.action = this.actionUrl;
                dynamicForm.submit();
            }
        }
    }"
    x-on:open-confirm-modal.window="openModal($event.detail)"
    x-on:keydown.escape.window="closeModal()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-on:click="closeModal()"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"
    ></div>

    <!-- Panel Modal -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-slate-200"
    >
        <div class="flex items-start gap-4">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                :class="variant === 'danger' ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
            >
                <template x-if="variant === 'danger'">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </template>
                <template x-if="variant !== 'danger'">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </template>
            </div>

            <div class="flex-1">
                <h3 class="text-base font-bold text-slate-900" x-text="title"></h3>
                <p class="mt-1.5 text-sm text-slate-600 leading-relaxed" x-text="message"></p>
                <p
                    x-show="detail"
                    class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500 border border-slate-100"
                    x-text="detail"
                ></p>
            </div>
        </div>

        <form x-ref="dynamicActionForm" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="_method" :value="httpMethod">
        </form>

        <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
            <button
                type="button"
                x-on:click="closeModal()"
                :disabled="submitting"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                x-text="cancelText"
            ></button>
            <button
                type="button"
                x-on:click="proceed()"
                :disabled="submitting"
                class="rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-xs transition-colors disabled:opacity-50"
                :class="variant === 'danger' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-brand-800 hover:bg-brand-900'"
            >
                <span x-show="!submitting" x-text="confirmText"></span>
                <span x-show="submitting">Memproses...</span>
            </button>
        </div>
    </div>
</div>
