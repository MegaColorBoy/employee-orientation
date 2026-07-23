@props([
    'status' => null,
    'messages' => [],
])

<noscript>
    @if (count($messages) > 0)
        <div class="application-alert-fallback" role="alert">
            <ul>
                @foreach ($messages as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @elseif ($status)
        <div class="application-alert-fallback success" role="status">{{ $status }}</div>
    @endif
</noscript>

<script>
    window.addEventListener('DOMContentLoaded', () => {
        const messages = @js(array_values($messages));
        const status = @js($status);
        const commonOptions = {
            confirmButtonColor: '#1f497d',
            cancelButtonColor: '#6b7280',
            confirmButtonText: @js(__('alerts.confirm')),
            returnFocus: true,
        };

        if (window.Swal && messages.length > 0) {
            const list = document.createElement('ul');
            list.className = 'application-alert-list';

            messages.forEach((message) => {
                const item = document.createElement('li');
                item.textContent = message;
                list.appendChild(item);
            });

            Swal.fire({
                ...commonOptions,
                icon: 'error',
                title: @js(__('alerts.error_title')),
                html: list,
            }).then(() => document.querySelector('[aria-invalid="true"]')?.focus());
        } else if (window.Swal && status) {
            Swal.fire({
                ...commonOptions,
                icon: 'success',
                title: @js(__('alerts.success_title')),
                text: status,
            });
        }

        document.querySelectorAll('[data-sweet-confirm]').forEach((button) => {
            button.addEventListener('click', async (event) => {
                if (button.dataset.sweetConfirmed === 'true') return;

                event.preventDefault();

                if (! window.Swal) {
                    if (window.confirm(button.dataset.sweetConfirm)) {
                        button.dataset.sweetConfirmed = 'true';
                        button.click();
                    }

                    return;
                }

                const result = await Swal.fire({
                    ...commonOptions,
                    icon: 'warning',
                    title: @js(__('alerts.confirm_title')),
                    text: button.dataset.sweetConfirm,
                    showCancelButton: true,
                    confirmButtonText: @js(__('alerts.continue')),
                    cancelButtonText: @js(__('alerts.cancel')),
                    focusCancel: true,
                });

                if (result.isConfirmed) {
                    button.dataset.sweetConfirmed = 'true';
                    button.click();
                }
            });
        });
    });
</script>
