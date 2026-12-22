(function () {
    let modalIdCounter = 0;

    const ModalBox = {
        settings: {
            title: 'Modal Box',
            initWidth: 420,
            initHeight: 200,
            overlaySpeed: 200,
            expandSpeed: 200,
            oOpacity: 0.5,
            html: '<div id="modalbox-overlay"></div><div id="modalbox"><div id="modalbox-wrapper"><div id="modalbox-header"><span id="modalbox-close"><a class="modalbox-close" href="#"> [ X ] </a></span><h2></h2></div><div id="modalbox-loading"><img src="style/img/busy.gif" alt="" /></div><div id="modalbox-container"></div></div></div>'
        },

        isOpen: function () {
            const modal = document.getElementById('modalbox');

            return !!(modal && modal.classList.contains('is-open'));
        },

        init: function () {
            if (this.settings.inited) {
                return true;
            }

            this.settings.inited = true;
            document.body.insertAdjacentHTML('beforeend', this.settings.html);

            const closeLink = document.querySelector('#modalbox-close a.modalbox-close');
            if (closeLink) {
                closeLink.addEventListener('click', function (event) {
                    event.preventDefault();
                    ModalBox.hideBox();
                });
            }
            document.addEventListener('keydown', function (event) {
                if ((event.key === 'Escape' || event.key === 'Esc') && ModalBox.isOpen()) {
                    event.preventDefault();
                    ModalBox.hideBox();
                }
            });
            window.addEventListener('resize', function () {
                ModalBox.resizeBoxes();
            });

            return true;
        },

        resizeBoxes: function () {
            const pageSize = this.getPageSize();
            const pageScroll = this.getPageScroll();
            const overlay = document.getElementById('modalbox-overlay');
            const modal = document.getElementById('modalbox');

            if (overlay) {
                overlay.style.width = pageSize.pageWidth + 'px';
                overlay.style.height = pageSize.pageHeight + 'px';
            }
            if (modal) {
                modal.style.top = '0';
                modal.style.left = '0';
            }
        },

        getWindowSize: function () {
            return {
                width: window.innerWidth || document.documentElement.clientWidth,
                height: window.innerHeight || document.documentElement.clientHeight
            };
        },

        getPageSize: function () {
            const documentElement = document.documentElement;
            const body = document.body;
            const windowWidth = window.innerWidth || documentElement.clientWidth;
            const windowHeight = window.innerHeight || documentElement.clientHeight;
            const pageWidth = Math.max(windowWidth, documentElement.scrollWidth || 0, body ? body.scrollWidth : 0);
            const pageHeight = Math.max(windowHeight, documentElement.scrollHeight || 0, body ? body.scrollHeight : 0);

            return {
                pageWidth: pageWidth,
                pageHeight: pageHeight,
                windowWidth: windowWidth,
                windowHeight: windowHeight
            };
        },

        getPageScroll: function () {
            return {
                xScroll: window.pageXOffset || document.documentElement.scrollLeft || 0,
                yScroll: window.pageYOffset || document.documentElement.scrollTop || 0
            };
        },

        generateId: function (prefix) {
            prefix = prefix || 'modal-gen';
            let newId;

            do {
                modalIdCounter++;
                newId = prefix + '_' + modalIdCounter;
            } while (document.getElementById(newId));

            return newId;
        },

        showBox: function (def) {
            if (!def) {
                def = this.settings;
            }

            this.init();
            this.resizeBoxes();

            const modal = document.getElementById('modalbox');
            const overlay = document.getElementById('modalbox-overlay');
            const wrapper = document.getElementById('modalbox-wrapper');
            const header = document.querySelector('#modalbox-header h2');
            const loading = document.getElementById('modalbox-loading');
            const container = document.getElementById('modalbox-container');

            if (!modal || !overlay || !wrapper || !container || !loading) {
                return;
            }

            if (header) {
                header.textContent = def.title || '';
            }
            overlay.style.setProperty('--modalbox-overlay-opacity', this.settings.oOpacity);
            wrapper.style.width = this.settings.initWidth + 'px';
            wrapper.style.height = this.settings.initHeight + 'px';
            wrapper.style.overflow = '';

            loading.hidden = false;
            container.hidden = true;
            container.style.visibility = '';
            container.style.opacity = '';
            container.innerHTML = '';

            modal.classList.add('is-open');
            overlay.classList.add('is-open');

            if (!def.ajax) {
                return;
            }

            const requestOptions = {
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            };
            if (!def.cache) {
                requestOptions.cache = 'no-store';
            }

            fetch(def.ajax, requestOptions)
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Request failed');
                    }
                    return response.text();
                })
                .then(function (data) {
                    container.innerHTML = data;
                    container.hidden = false;
                    container.style.visibility = 'hidden';
                    ModalBox.resizeBoxes();

                    const containerHeight = container.offsetHeight;
                    const containerWidth = container.offsetWidth;
                    const windowSize = ModalBox.getWindowSize();
                    const side = Math.floor(Math.sqrt((containerHeight * containerWidth) / 12));
                    const wrapperWidth = 4 * side;
                    let wrapperHeight = 3 * side;
                    let overflow = '';

                    if (containerHeight > windowSize.height) {
                        wrapperHeight = windowSize.height - 8;
                        overflow = 'auto';
                    }

                    wrapper.style.overflow = 'hidden';
                    wrapper.getBoundingClientRect();
                    wrapper.style.width = wrapperWidth + 'px';
                    wrapper.style.height = wrapperHeight + 'px';

                    const finish = function () {
                        wrapper.style.height = 'auto';
                        wrapper.style.overflow = overflow;
                        container.style.visibility = '';
                        loading.hidden = true;
                        if (typeof def.onLoad === 'function') {
                            def.onLoad();
                        }
                    };
                    if (typeof punAfterTransition === 'function') {
                        punAfterTransition(wrapper, finish, ModalBox.settings.expandSpeed);
                    } else {
                        window.setTimeout(finish, ModalBox.settings.expandSpeed);
                    }
                })
                .catch(function () {
                    loading.hidden = true;
                    container.hidden = false;
                    container.textContent = 'Error';
                });
        },

        hideBox: function (callback) {
            this.init();

            const modal = document.getElementById('modalbox');
            const overlay = document.getElementById('modalbox-overlay');
            const wrapper = document.getElementById('modalbox-wrapper');
            const loading = document.getElementById('modalbox-loading');
            const container = document.getElementById('modalbox-container');

            if (!modal || !overlay || !wrapper) {
                if (typeof callback === 'function') {
                    callback();
                }
                return;
            }

            const currentHeight = wrapper.getBoundingClientRect().height;
            const currentWidth = wrapper.getBoundingClientRect().width;
            wrapper.style.overflow = 'hidden';
            wrapper.style.height = currentHeight + 'px';
            wrapper.style.width = currentWidth + 'px';
            if (container) {
                container.style.opacity = '1';
            }
            wrapper.getBoundingClientRect();
            if (container) {
                container.style.opacity = '0';
            }
            wrapper.style.width = this.settings.initWidth + 'px';
            wrapper.style.height = this.settings.initHeight + 'px';

            const finish = function () {
                modal.classList.remove('is-open');
                overlay.classList.remove('is-open');

                const afterHide = function () {
                    if (loading) {
                        loading.hidden = false;
                    }
                    if (container) {
                        container.hidden = true;
                        container.style.visibility = '';
                        container.style.opacity = '';
                        container.innerHTML = '';
                    }
                    wrapper.style.overflow = '';
                    if (typeof callback === 'function') {
                        callback();
                    }
                };

                if (typeof punAfterTransition === 'function') {
                    punAfterTransition(overlay, afterHide, ModalBox.settings.overlaySpeed);
                } else {
                    window.setTimeout(afterHide, ModalBox.settings.overlaySpeed);
                }
            };

            if (typeof punAfterTransition === 'function') {
                punAfterTransition(wrapper, finish, this.settings.expandSpeed);
            } else {
                window.setTimeout(finish, this.settings.expandSpeed);
            }
        },

        attach: function (element, options) {
            if (!element) {
                return null;
            }

            const def = Object.assign({
                width: 600,
                height: 480,
                boxTimer: 300,
                dataType: 'html',
                position: 'top',
                ajax: null,
                onLoad: null,
                onClose: null
            }, options || {});

            if (def.position !== 'top' && def.position !== 'center') {
                def.position = 'top';
            }

            this.init();
            element.onclick = function (event) {
                if (event) {
                    event.preventDefault();
                }
                ModalBox.showBox(def);
                return false;
            };

            return element;
        }
    };

    window.ModalBox = ModalBox;
})();
