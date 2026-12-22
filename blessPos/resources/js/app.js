

import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.querySelectorAll('input[type="password"]:not([inputmode="numeric"])').forEach((input) => {
    if (input.dataset.passwordToggleReady) {
        return;
    }

    input.dataset.passwordToggleReady = 'true';

    const wrapper = document.createElement('div');
    wrapper.className = 'password-toggle-field';
    input.parentNode.insertBefore(wrapper, input);
    if (input.classList.contains('w-3/4')) {
        input.classList.replace('w-3/4', 'w-full');
        wrapper.classList.add('password-toggle-narrow');
    }
    wrapper.append(input);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle-button';
    button.dataset.visible = 'false';
    button.setAttribute('aria-label', 'Tampilkan password');
    button.setAttribute('aria-pressed', 'false');
    button.title = 'Tampilkan password';
    button.innerHTML = `
        <svg class="password-toggle-mascot" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <path class="password-toggle-shackle" d="M10 14v-3.5a6 6 0 0 1 12 0V14" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>
            <rect x="5.5" y="13" width="21" height="16" rx="5" fill="#8B5CF6"/>
            <path d="M7.5 18.5c2.8-2.6 6-3.9 8.5-3.9s5.7 1.3 8.5 3.9v5.1c-2.8 2.7-5.8 4-8.5 4s-5.7-1.3-8.5-4v-5.1Z" fill="#A78BFA"/>
            <ellipse cx="12" cy="21" rx="2.1" ry="2.5" fill="white"/>
            <ellipse cx="20" cy="21" rx="2.1" ry="2.5" fill="white"/>
            <g class="password-toggle-pupils" fill="#312E81">
                <circle cx="12" cy="21" r="1.15"/>
                <circle cx="20" cy="21" r="1.15"/>
            </g>
            <path d="M14 25c1.2 1 2.8 1 4 0" stroke="#312E81" stroke-width="1.3" stroke-linecap="round"/>
        </svg>
    `;

    button.addEventListener('click', () => {
        const isVisible = input.type === 'password';
        input.type = isVisible ? 'text' : 'password';
        button.dataset.visible = String(isVisible);
        button.setAttribute('aria-pressed', String(isVisible));
        button.setAttribute('aria-label', isVisible ? 'Sembunyikan password' : 'Tampilkan password');
        button.title = isVisible ? 'Sembunyikan password' : 'Tampilkan password';
    });

    wrapper.append(button);
});

Alpine.start();
