function _vote(user, karma) {
    const links = document.querySelectorAll('span.karma_' + user);
    const num = document.querySelector('span.num_' + user);

    if (!num) {
        return;
    }

    links.forEach(function (element) {
        element.textContent = '';
    });
    num.innerHTML = '<img src="style/img/busy.gif" alt="" />';

    fetch('karma.php?to=' + encodeURIComponent(user) + '&vote=' + encodeURIComponent(karma), {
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
            const value = String(data).trim();
            num.textContent = /^-?\d+$/.test(value) ? value : 'Error';
        })
        .catch(function () {
            num.textContent = 'Error';
        });
}

function karmaPlus(user) {
    _vote(user, 1);
}

function karmaMinus(user) {
    _vote(user, -1);
}
