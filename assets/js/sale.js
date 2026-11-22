(function () {
    var root = document.querySelector('.sfm-sale');
    if (!root) {
        return;
    }

    var toggle = root.querySelector('.sfm-sale-toggle');
    var card = root.querySelector('.sfm-sale-card');
    var seenKey = 'sfm-sale-seen-' + root.getAttribute('data-sale');

    function setOpen(open) {
        card.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        root.classList.toggle('is-open', open);
        if (open) {
            root.classList.remove('is-new');
            try {
                localStorage.setItem(seenKey, '1');
            } catch (e) {}
        }
    }

    // Pulses until it has been opened once in this browser.
    try {
        if (!localStorage.getItem(seenKey)) {
            root.classList.add('is-new');
        }
    } catch (e) {
        root.classList.add('is-new');
    }

    toggle.addEventListener('click', function () {
        setOpen(card.hidden);
    });

    root.querySelector('.sfm-sale-close').addEventListener('click', function () {
        setOpen(false);
        toggle.focus();
    });

    document.addEventListener('keydown', function (e) {
        if ('Escape' === e.key && !card.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });

    document.addEventListener('click', function (e) {
        if (!card.hidden && !root.contains(e.target)) {
            setOpen(false);
        }
    });
})();
