// Helpers for the Livewire AI workspace (Alpine & Livewire are injected by @livewireScripts).
import hljs from 'highlight.js/lib/common';
import 'highlight.js/styles/github-dark.min.css';
import '../css/workspace.css';

window.hub = {
    /** Syntax-highlight every <code> block inside el (or el itself). */
    highlight(el) {
        const blocks = el.matches('code') ? [el] : el.querySelectorAll('pre code');
        blocks.forEach((block) => {
            if (!block.dataset.highlighted) {
                hljs.highlightElement(block);
            }
        });
    },

    /** Keep the chat scrolled to the newest message while content grows. */
    autoScroll(el) {
        const toBottom = () => (el.scrollTop = el.scrollHeight);
        toBottom();
        new MutationObserver(toBottom).observe(el, {
            childList: true,
            subtree: true,
            characterData: true,
        });
    },

    /** Grow the prompt textarea with its content. */
    autoGrow(el) {
        const resize = () => {
            el.style.height = 'auto';
            el.style.height = `${el.scrollHeight}px`;
        };
        el.addEventListener('input', resize);
        // Shrink back after Livewire clears the prompt.
        window.Livewire?.hook('morphed', () => requestAnimationFrame(resize));
    },
};

hljs.configure({ ignoreUnescapedHTML: true });
