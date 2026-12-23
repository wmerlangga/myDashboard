{{-- Usage: add data-confirm="message" to any form --}}
<div id="confirmModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-gray-900/50 p-4">
    <div class="w-full max-w-md p-6 text-center bg-white rounded-lg shadow dark:bg-gray-700">
        <i class="fa-solid fa-circle-exclamation text-4xl text-gray-400 mb-4"></i>
        <p data-confirm-message class="mb-5 text-gray-700 dark:text-gray-200"></p>
        <button type="button" data-confirm-yes style="background:#dc2626;color:#fff" class="font-medium rounded-lg text-sm px-5 py-2.5 mr-2">Ya, lanjutkan</button>
        <button type="button" data-confirm-no class="text-gray-700 bg-white border border-gray-200 hover:bg-gray-100 font-medium rounded-lg text-sm px-5 py-2.5 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-500">Batal</button>
    </div>
</div>
<script>
    (function () {
        const modal = document.getElementById('confirmModal');
        let pendingForm = null;

        function toggle(open) {
            modal.classList.toggle('hidden', !open);
            modal.classList.toggle('flex', open);
        }

        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form[data-confirm]');
            if (!form) return;
            event.preventDefault();
            pendingForm = form;
            modal.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
            toggle(true);
        });
        modal.querySelector('[data-confirm-yes]').addEventListener('click', () => pendingForm.submit());
        modal.querySelector('[data-confirm-no]').addEventListener('click', () => toggle(false));
    })();
</script>