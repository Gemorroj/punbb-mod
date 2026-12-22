function punAfterTransition(element, callback, timeoutMs) {
    let finished = false;

    const finish = function (event) {
        if (finished) {
            return;
        }
        if (event && event.target !== element) {
            return;
        }
        finished = true;
        element.removeEventListener('transitionend', finish);
        callback();
    };

    element.addEventListener('transitionend', finish);
    window.setTimeout(function () {
        finish(null);
    }, Math.max(0, Number(timeoutMs) || 0) + 50);
}

function punDefaultDisplay(element) {
    const tag = element.tagName;

    if (tag === 'LI') {
        return 'list-item';
    }
    if (tag === 'TR') {
        return 'table-row';
    }
    if (tag === 'TD' || tag === 'TH') {
        return 'table-cell';
    }
    if (tag === 'SPAN' || tag === 'A' || tag === 'EM' || tag === 'STRONG' || tag === 'B' || tag === 'I' || tag === 'LABEL') {
        return 'inline';
    }

    return 'block';
}

function punSlideToggle(element, duration, force) {
    if (!element) {
        return;
    }

    duration = typeof duration === 'number' ? duration : 200;
    const computed = window.getComputedStyle(element);
    const currentlyHidden = element.hidden || computed.display === 'none' || computed.visibility === 'hidden';

    if (force === true && !currentlyHidden) {
        return;
    }
    if (force === false && currentlyHidden) {
        return;
    }

    const shouldShow = force === true ? true : (force === false ? false : currentlyHidden);
    const durationStyle = duration + 'ms';

    if (shouldShow) {
        element.hidden = false;
        if (element.style.display === 'none') {
            element.style.display = '';
        }
        if (window.getComputedStyle(element).display === 'none') {
            element.style.display = punDefaultDisplay(element);
        }
        if (window.getComputedStyle(element).visibility === 'hidden') {
            element.style.visibility = 'visible';
        }

        const display = window.getComputedStyle(element).display;
        if (display === 'inline') {
            element.classList.add('pun-fade-anim');
            element.style.transitionDuration = durationStyle;
            element.style.opacity = '0';
            element.getBoundingClientRect();
            window.requestAnimationFrame(function () {
                element.style.opacity = '1';
            });
            punAfterTransition(element, function () {
                element.style.opacity = '';
                element.style.transitionDuration = '';
                element.classList.remove('pun-fade-anim');
            }, duration);

            return;
        }

        element.classList.add('pun-toggle-anim');
        element.style.transitionDuration = durationStyle;
        element.style.overflow = 'hidden';
        const targetHeight = element.scrollHeight;
        element.style.height = '0px';
        element.style.opacity = '0';
        element.getBoundingClientRect();
        window.requestAnimationFrame(function () {
            element.style.height = targetHeight + 'px';
            element.style.opacity = '1';
        });
        punAfterTransition(element, function () {
            element.style.height = '';
            element.style.opacity = '';
            element.style.overflow = '';
            element.style.transitionDuration = '';
            element.classList.remove('pun-toggle-anim');
        }, duration);

        return;
    }

    const display = window.getComputedStyle(element).display;
    if (display === 'inline') {
        element.classList.add('pun-fade-anim');
        element.style.transitionDuration = durationStyle;
        element.style.opacity = '1';
        element.getBoundingClientRect();
        window.requestAnimationFrame(function () {
            element.style.opacity = '0';
        });
        punAfterTransition(element, function () {
            element.style.display = 'none';
            element.style.opacity = '';
            element.style.transitionDuration = '';
            element.classList.remove('pun-fade-anim');
        }, duration);

        return;
    }

    const startHeight = element.getBoundingClientRect().height;
    element.classList.add('pun-toggle-anim');
    element.style.transitionDuration = durationStyle;
    element.style.overflow = 'hidden';
    element.style.height = startHeight + 'px';
    element.style.opacity = '1';
    element.getBoundingClientRect();
    window.requestAnimationFrame(function () {
        element.style.height = '0px';
        element.style.opacity = '0';
    });
    punAfterTransition(element, function () {
        element.style.display = 'none';
        element.style.height = '';
        element.style.opacity = '';
        element.style.overflow = '';
        element.style.transitionDuration = '';
        element.classList.remove('pun-toggle-anim');
    }, duration);
}
