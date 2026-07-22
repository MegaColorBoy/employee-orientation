<form
    method="POST"
    action="{{ route('locale.update', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
    @class([
        'flex items-center justify-center',
        'mt-6' => $login ?? false,
    ])
>
    @csrf
    <button
        type="submit"
        class="rounded-lg px-3 py-2 text-sm font-semibold text-primary-600 transition hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-400 dark:hover:bg-white/5"
        lang="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}"
        dir="{{ app()->getLocale() === 'ar' ? 'ltr' : 'rtl' }}"
    >
        {{ __('admin.locale.switch') }}
    </button>
</form>
