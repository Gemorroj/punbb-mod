window.poll = window.poll || {};
poll.frmloaded = false;

poll.lng = {
    'create_poll': 'Создание опроса',
    'fields_required': 'Следующие поля должны быть заполнены:',
    'quest': 'Вопрос',
    'list_answers': 'Список ответов',
    'answer_must_select': 'Хотя бы один ответ должен быть выбран!',
    'create': 'Создать',
    'delete': 'Удалить'
};

function pollSerializeForm(form) {
    if (!form) {
        return '';
    }

    return new URLSearchParams(new FormData(form)).toString();
}

poll.remove = function () {
    if (!window.ModalBox) {
        return;
    }

    const createLink = document.getElementById('apcreate');
    if (!createLink) {
        return;
    }

    createLink.textContent = poll.lng.create;
    window.ModalBox.attach(createLink, {
        title: poll.lng.create_poll,
        height: 600,
        width: 600,
        ajax: 'ajax.server.php?poll=gcfrm'
    });

    const preview = document.getElementById('ppreview');
    if (preview) {
        preview.style.display = 'none';
        preview.innerHTML = '';
    }

    const hasPoll = document.getElementById('has_poll');
    if (hasPoll) {
        hasPoll.value = '0';
    }
    const polldata = document.getElementById('polldata');
    if (polldata) {
        polldata.remove();
    }
};

poll.pForm = function () {
    const br = '<br />';
    let errors = 0;
    const descriptionField = document.getElementById('pdescription');
    const questionsField = document.getElementById('pquestions');
    const description = descriptionField ? descriptionField.value : '';
    const questions = questionsField ? questionsField.value : '';
    const warning = document.getElementById('warning');
    let message = poll.lng.fields_required + br;

    if (!description) {
        errors++;
        message += errors + '. ' + poll.lng.quest + br;
    }

    if (!questions) {
        errors++;
        message += errors + '. ' + poll.lng.list_answers + br;
    }

    if (errors !== 0) {
        if (warning) {
            warning.innerHTML = message;
            if (typeof punSlideToggle === 'function') {
                punSlideToggle(warning, 200, true);
            } else {
                warning.style.display = '';
            }
        }
        return false;
    }

    const preview = document.getElementById('ppreview');
    if (preview) {
        preview.innerHTML = '';

        const paragraph = document.createElement('p');
        const strong = document.createElement('strong');
        strong.textContent = description;
        paragraph.appendChild(strong);
        preview.appendChild(paragraph);

        const answers = document.createElement('ol');
        answers.id = 'poansw';
        preview.appendChild(answers);
        const clear = document.createElement('br');
        clear.className = 'clearb';
        preview.appendChild(clear);

        for (const line of questions.split('\n')) {
            const item = document.createElement('li');
            item.textContent = line;
            answers.appendChild(item);
        }
    }

    poll.frmloaded = false;

    const hasPoll = document.getElementById('has_poll');
    if (hasPoll) {
        hasPoll.value = '1';
    }

    const postForm = document.getElementById('post');
    const pollForm = document.getElementById('pollcreate');
    if (postForm && pollForm) {
        const existing = document.getElementById('polldata');
        if (existing) {
            existing.remove();
        }
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'polldata';
        input.id = 'polldata';
        input.value = pollSerializeForm(pollForm);
        postForm.appendChild(input);
    }

    const createLink = document.getElementById('apcreate');
    if (createLink) {
        createLink.textContent = poll.lng.delete;
        createLink.onclick = function (event) {
            if (event) {
                event.preventDefault();
            }
            poll.remove();
            return false;
        };
    }

    const showPreview = function () {
        if (preview) {
            if (typeof punSlideToggle === 'function') {
                punSlideToggle(preview, 200, true);
            } else {
                preview.style.display = '';
            }
        }
    };

    if (window.ModalBox) {
        window.ModalBox.hideBox(showPreview);
    } else {
        showPreview();
    }

    return false;
};

poll.vote = function (id) {
    const pollElement = document.querySelector('.p_cnt_' + id);
    if (!pollElement) {
        return false;
    }

    const checked = pollElement.querySelectorAll('input:checked');
    const warning = document.getElementById('warning');

    if (checked.length < 1) {
        if (warning) {
            warning.textContent = poll.lng.answer_must_select;
            if (typeof punSlideToggle === 'function') {
                punSlideToggle(warning, 200, true);
            } else {
                warning.style.display = '';
            }
        }
        return false;
    }

    pollElement.querySelectorAll('table td').forEach(function (cell) {
        cell.style.opacity = '0.4';
    });
    if (warning) {
        warning.innerHTML = '';
    }
    pollElement.style.position = 'relative';
    const overlay = document.createElement('div');
    overlay.className = 'poll-overlay';
    overlay.innerHTML = '<img src="style/img/busy.gif" alt=""/>';
    pollElement.insertBefore(overlay, pollElement.firstChild);

    const answers = [];
    checked.forEach(function (input) {
        answers.push(encodeURIComponent(input.name) + '=' + encodeURIComponent(input.value));
    });
    const body = new URLSearchParams();
    body.append('p', id);
    body.append('q', answers.join('&'));

    fetch('ajax.server.php?poll=sres', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: body.toString()
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Request failed');
            }
            return response.text();
        })
        .then(function (data) {
            pollElement.innerHTML = data;
        })
        .catch(function () {
            const busy = pollElement.querySelector('.poll-overlay');
            if (busy) {
                busy.remove();
            }
            pollElement.querySelectorAll('table td').forEach(function (cell) {
                cell.style.opacity = '';
            });
        });

    return false;
};

poll.admin = (function () {
    const busy = '<span style="display:block;position:absolute;top:50%;left:46%;width:50%;"><span style="position:relative;top:-50%;background-color:white;padding:8px;border:1px solid #AfAfAf">Please wait... <img src="style/img/busy.gif" alt="loading" /></span></span>';
    const admin = {};

    admin.edit = function (id) {
        if (!window.ModalBox) {
            return;
        }
        window.ModalBox.init();
        window.ModalBox.settings.ajax = 'ajax.server.php?poll=gefrm&pid=' + encodeURIComponent(id);
        window.ModalBox.showBox(window.ModalBox.settings);
    };
    admin.update = function (id) {
        if (!window.ModalBox) {
            return false;
        }

        window.ModalBox.hideBox(function () {
            document.querySelectorAll('div.cnt_' + id).forEach(function (container) {
                container.style.position = 'relative';
                const rect = container.getBoundingClientRect();
                const hid = window.ModalBox.generateId('hider');
                const overlay = document.createElement('div');
                overlay.id = hid;
                overlay.className = 'hider' + id;
                overlay.innerHTML = busy;
                overlay.style.position = 'absolute';
                overlay.style.backgroundColor = '#ffffff';
                overlay.style.top = '0';
                overlay.style.left = '0';
                overlay.style.width = rect.width + 'px';
                overlay.style.height = rect.height + 'px';
                container.appendChild(overlay);
            });

            const body = new URLSearchParams();
            body.append('d', pollSerializeForm(document.getElementById('polledit')));

            fetch('ajax.server.php?poll=update', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body.toString()
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Request failed');
                    }
                    return response.text();
                })
                .then(function (data) {
                    document.querySelectorAll('.hider' + id).forEach(function (element) {
                        element.remove();
                    });
                    document.querySelectorAll('div.cnt_' + id).forEach(function (container) {
                        container.innerHTML = data;
                    });
                })
                .catch(function () {
                    document.querySelectorAll('.hider' + id).forEach(function (element) {
                        element.remove();
                    });
                });
        });

        return false;
    };

    return admin;
})();

document.addEventListener('DOMContentLoaded', function () {
    if (!window.ModalBox) {
        return;
    }

    if (document.getElementById('apcreate')) {
        poll.remove();
    }
});
