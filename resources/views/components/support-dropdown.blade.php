@props(['client'])

<div class="relative inline-block" data-support-dropdown>
    <!-- Кнопка открытия меню -->
    <button type="button"
            data-support-trigger
            aria-expanded="false"
            class="bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium px-4 py-3 rounded-xl transition flex items-center gap-2 cursor-pointer">
        <span>Техподдержка</span>
        <svg data-support-chevron class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <!-- Выпадающий список мессенджеров -->
    <div data-support-menu
         class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-gray-100 py-2 z-20">
        <a href="https://t.me/armatel_erp_bot"
           target="_blank"
           rel="noopener noreferrer"
           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition">
            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
            <span class="font-medium">Telegram</span>
        </a>

        <a href="https://wa.me{{ urlencode('Здравствуйте! Мой ID клиента: ' . $client->id) }}"
           target="_blank"
           rel="noopener noreferrer"
           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 transition">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="font-medium">WhatsApp</span>
        </a>

        <a href="viber://chat?number=%2B380673480489"
           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-purple-50 hover:text-purple-600 transition">
            <span class="w-2 h-2 rounded-full bg-purple-500"></span>
            <span class="font-medium">Viber</span>
        </a>
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dropdowns = document.querySelectorAll('[data-support-dropdown]');

                dropdowns.forEach(dropdown => {
                    const trigger = dropdown.querySelector('[data-support-trigger]');
                    const menu = dropdown.querySelector('[data-support-menu]');
                    const chevron = dropdown.querySelector('[data-support-chevron]');

                    const toggleMenu = (forceState) => {
                        const isHidden = menu.classList.contains('hidden');
                        const shouldOpen = typeof forceState === 'boolean' ? forceState : isHidden;

                        menu.classList.toggle('hidden', !shouldOpen);
                        trigger.setAttribute('aria-expanded', String(shouldOpen));
                        if (chevron) {
                            chevron.classList.toggle('rotate-180', shouldOpen);
                        }
                    };

                    // Клик по кнопке
                    trigger.addEventListener('click', (e) => {
                        e.stopPropagation();
                        toggleMenu();
                    });

                    // Закрытие при клике вне компонента
                    document.addEventListener('click', (e) => {
                        if (!dropdown.contains(e.target)) {
                            toggleMenu(false);
                        }
                    });

                    // Закрытие по клавише Escape
                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') {
                            toggleMenu(false);
                        }
                    });
                });
            });
        </script>
    @endpush
@endonce
