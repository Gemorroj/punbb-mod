/**
 * @param {HTMLTextAreaElement} field
 * @param {string} text
 */
function insAtCaret(field, text) {
    field.focus();

    if (typeof field.setRangeText === 'function') {
        field.setRangeText(text, field.selectionStart, field.selectionEnd, 'end');
    } else {
        field.value += text;
    }

    field.focus();
}

/**
 * @param {string} open
 * @param {string} close
 */
function insert_text(open, close) {
    const field = document.forms.post ? document.forms.post.req_message : null;
    if (!field) {
        return false;
    }

    const start = typeof field.selectionStart === 'number' ? field.selectionStart : field.value.length;
    const end = typeof field.selectionEnd === 'number' ? field.selectionEnd : field.value.length;
    const selected = field.value.substring(start, end);
    const text = open + selected + close;

    if (typeof field.setRangeText === 'function') {
        field.setRangeText(text, start, end, 'end');
    } else {
        field.value = field.value.substring(0, start) + text + field.value.substring(end);
        field.selectionStart = field.selectionEnd = start + open.length + selected.length + close.length;
    }

    field.focus();

    return false;
}

function expandField(field, delta) {
    const element = typeof field === 'string' ? document.querySelector(field) : field;
    if (!element) {
        return;
    }

    const currentHeight = parseFloat(window.getComputedStyle(element).height) || 0;
    element.style.height = (currentHeight + delta) + 'px';
}

function setQuoteLinksVisible(postId, visible) {
    const quotes = document.querySelectorAll('#p' + postId + ' .postquote');
    const lastQuote = quotes.length ? quotes[quotes.length - 1] : null;
    if (lastQuote) {
        lastQuote.querySelectorAll('a').forEach(function (link) {
            link.style.display = visible ? '' : 'none';
        });
    }
}

function pasteQ(postId, username) {
    const activeElement = document.activeElement;
    const selection = window.getSelection ? window.getSelection().toString() : '';
    const messageField = document.forms.post ? document.forms.post.req_message : null;

    if (selection !== '' && (!activeElement || activeElement.tagName !== 'TEXTAREA') && messageField) {
        insAtCaret(messageField, '[quote=' + username + ']' + selection + '[/quote]\n');
        return;
    }

    if (postId === '' || postId === null || typeof postId === 'undefined') {
        return;
    }

    const postquoteList = document.querySelectorAll('#p' + postId + ' .postquote');
    const postquote = postquoteList.length ? postquoteList[postquoteList.length - 1] : null;
    if (postquote) {
        setQuoteLinksVisible(postId, false);
        const busy = document.createElement('img');
        busy.id = 'busy' + postId;
        busy.src = 'style/img/busy.gif';
        busy.alt = 'loading';
        postquote.appendChild(busy);
    }

    fetch('ajax.server.php?quote=' + encodeURIComponent(postId), {
        credentials: 'same-origin',
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Request failed');
            }
            return response.text();
        })
        .then(function (data) {
            const field = document.forms.post ? document.forms.post.req_message : null;
            if (field) {
                insAtCaret(field, data);
                expandField('#req_message', 50);
            }
            const busy = document.getElementById('busy' + postId);
            if (busy) {
                busy.remove();
            }
            setQuoteLinksVisible(postId, true);
        })
        .catch(function () {
            const busy = document.getElementById('busy' + postId);
            if (busy) {
                busy.remove();
            }
            setQuoteLinksVisible(postId, true);
        });
}

function pasteN(text) {
    const field = document.forms.post ? document.forms.post.req_message : null;
    if (text !== '' && field) {
        insAtCaret(field, '[b]' + text + '[/b]\n');
    }
}

function resizeTextarea(delta) {
    const field = document.forms.post ? document.forms.post.req_message : null;
    if (!field) {
        return;
    }

    const currentHeight = parseInt(field.style.height, 10) || 180;
    const newHeight = currentHeight + delta;
    if (newHeight > 0) {
        field.style.height = newHeight + 'px';
    }
}

function toggle(Hide1, Show1, Hide2, Show2, Hide3, Show3) {
    for (const id of [Hide1, Show1, Hide2, Show2, Hide3, Show3]) {
        if (id) {
            punSlideToggle(document.getElementById(id), 100);
        }
    }
}

function tag_url() {
    const lang = window.editorLang || {};
    const enterURL = window.prompt(lang.enterUrl || '', 'http://');
    const enterTITLE = window.prompt(lang.enterUrlName || '', lang.enterTitle || '');

    if (!enterURL) {
        return false;
    }
    if (!enterTITLE) {
        return insert_text('[url]' + enterURL + '[/url]', '');
    }

    return insert_text('[url=' + enterURL + ']' + enterTITLE + '[/url]', '');
}

function tag_image() {
    const lang = window.editorLang || {};
    const enterURL = window.prompt(lang.enterImage || '', 'http://');

    if (!enterURL) {
        return false;
    }

    return insert_text('[img]' + enterURL + '[/img]', '');
}

function tag_email() {
    const lang = window.editorLang || {};
    const emailAddress = window.prompt(lang.enterEmail || '', '');
    if (!emailAddress) {
        return false;
    }

    return insert_text('[email]' + emailAddress + '[/email]', '');
}
