let gwActivePopup = null;
let gwTimeoutId = 0;

function gwCloseActive() {
    if (gwActivePopup) {
        gwActivePopup.style.visibility = 'hidden';
        gwActivePopup = null;
    }
}

/**
 * @param {MouseEvent} e
 * @param {string} layerId
 * @param {boolean} autoClose
 */
function gwPopup(e, layerId, autoClose) {
    let x;
    let y;

    gwCloseActive();

    if (e.pageX || e.pageY) {
        x = e.pageX;
        y = e.pageY;
    } else if (e.clientX || e.clientY) {
        const scrollX = window.pageXOffset ?? window.scrollX ?? document.documentElement.scrollLeft ?? (document.body ? document.body.scrollLeft : 0);
        const scrollY = window.pageYOffset ?? window.scrollY ?? document.documentElement.scrollTop ?? (document.body ? document.body.scrollTop : 0);
        x = e.clientX + scrollX;
        y = e.clientY + scrollY;
    } else {
        return;
    }

    gwActivePopup = document.getElementById(layerId);
    gwActivePopup.style.left = x + 'px';
    gwActivePopup.style.top = y + 'px';
    gwActivePopup.style.visibility = 'visible';

    if (autoClose) {
        window.clearTimeout(gwTimeoutId);
        gwTimeoutId = 0;

        gwTimeoutId = window.setTimeout(gwCloseActive, 2000);
        gwActivePopup.onmouseleave = function () {
            window.clearTimeout(gwTimeoutId);
            gwTimeoutId = window.setTimeout(gwCloseActive, 350);
        };
        gwActivePopup.onmouseenter = function () {
            window.clearTimeout(gwTimeoutId);
            gwTimeoutId = 0;
        };
    }
}

/**
 * @param {MouseEvent} e
 * @param {string|number} aid
 */
function downloadPopup(e, aid) {
    gwCloseActive();

    const funcdata = typeof ATTACH_DATA !== 'undefined' && ATTACH_DATA ? ATTACH_DATA[aid] : null;
    if (!funcdata) {
        return;
    }

    const title = document.getElementById('pun-title');
    const body = document.getElementById('pun-body');
    const desc = document.getElementById('pun-desc');
    const atime = funcdata[0];
    let adescr = funcdata[1];
    const acmt = funcdata[2];
    const athumb = funcdata[3];
    const canDownload = funcdata[4];

    if (canDownload) {
        adescr = '<a href="./download.php?aid=' + encodeURIComponent(aid) + '" title="download" class="att_filename">' + adescr;
    }
    if (athumb) {
        adescr += '<br /><img src="./' + encodeURI(athumb) + '" alt="" /><br />';
    }
    if (canDownload) {
        adescr += '</a>';
    }
    if (athumb) {
        adescr += '<strong>BBcode</strong>: <input type="text" onclick="this.select();" value="::thumb' + aid + '::" /><br />';
    }

    title.textContent = '#' + aid + ': ' + atime;
    desc.innerHTML = adescr;
    body.textContent = acmt;

    gwPopup(e, 'pun-popup', true);
}
