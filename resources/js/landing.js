import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

let hashScrollUntil = 0;

function currentHashTarget() {
    const id = decodeURIComponent((location.hash || '').replace(/^#/, ''));

    return id ? document.getElementById(id) : null;
}

function scrollToCurrentHash() {
    if (Date.now() > hashScrollUntil) {
        return;
    }

    currentHashTarget()?.scrollIntoView();
}

function armHashScroll() {
    if (!currentHashTarget()) {
        return;
    }

    hashScrollUntil = Date.now() + 4000;
    scrollToCurrentHash();
}

document.querySelectorAll('#landingNav a').forEach((link) => {
    link.addEventListener('click', () => {
        const nav = document.getElementById('landingNav');
        if (!nav?.classList.contains('show')) {
            return;
        }

        bootstrap.Collapse.getOrCreateInstance(nav).hide();
    });
});

window.addEventListener('load', armHashScroll);
window.addEventListener('hashchange', armHashScroll);

document.querySelectorAll('img[loading="lazy"]').forEach((img) => {
    img.addEventListener('load', scrollToCurrentHash);
});

if (document.readyState === 'complete') {
    armHashScroll();
}
