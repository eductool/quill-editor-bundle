(function () {
    'use strict';

    var global = window;
    var initialQueue = Array.isArray(global.QuillEditorBundleQueue) ? global.QuillEditorBundleQueue : [];
    var pendingConfigs = new Map();
    var instances = new Map();
    var scriptPromises = new Map();
    var stylePromises = new Map();

    function loadScript(src) {
        if (!src) {
            return Promise.resolve();
        }

        if (scriptPromises.has(src)) {
            return scriptPromises.get(src);
        }

        var promise = new Promise(function (resolve, reject) {
            var scripts = document.querySelectorAll('script[data-quill-script]');
            for (var i = 0; i < scripts.length; i += 1) {
                var existing = scripts[i];
                if (existing.getAttribute('data-quill-script') === src) {
                    if (existing.hasAttribute('data-loaded')) {
                        resolve();
                    } else {
                        var onLoad = function () {
                            existing.setAttribute('data-loaded', '1');
                            existing.removeEventListener('load', onLoad);
                            resolve();
                        };
                        existing.addEventListener('load', onLoad);
                        existing.addEventListener('error', reject);
                    }
                    return;
                }
            }

            var script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.setAttribute('data-quill-script', src);
            script.addEventListener('load', function () {
                script.setAttribute('data-loaded', '1');
                resolve();
            });
            script.addEventListener('error', reject);
            document.head.appendChild(script);
        });

        scriptPromises.set(src, promise);

        return promise;
    }

    function loadStylesheet(href) {
        if (!href) {
            return Promise.resolve();
        }

        if (stylePromises.has(href)) {
            return stylePromises.get(href);
        }

        var promise = new Promise(function (resolve) {
            var links = document.querySelectorAll('link[data-quill-stylesheet]');
            for (var i = 0; i < links.length; i += 1) {
                var existing = links[i];
                if (existing.getAttribute('data-quill-stylesheet') === href) {
                    resolve();
                    return;
                }
            }

            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            link.type = 'text/css';
            link.setAttribute('data-quill-stylesheet', href);
            link.addEventListener('load', resolve);
            link.addEventListener('error', resolve);
            document.head.appendChild(link);
        });

        stylePromises.set(href, promise);

        return promise;
    }

    function normaliseOptions(options) {
        var normalised = Object.assign({}, options);
        if (normalised.placeholder === null) {
            delete normalised.placeholder;
        }

        if (normalised.modules === null) {
            delete normalised.modules;
        }

        return normalised;
    }

    function ensureAssets(config) {
        var assets = config.assets || {};
        var tasks = [];
        var theme = (config.options && config.options.theme) ? config.options.theme : 'snow';

        if (config.includeCdn) {
            var stylesheet = assets.stylesheets && (assets.stylesheets[theme] || assets.stylesheets.snow);
            if (stylesheet) {
                tasks.push(loadStylesheet(stylesheet));
            }

            if (typeof global.Quill === 'undefined' && assets.script) {
                tasks.push(loadScript(assets.script));
            }
        }

        if (!tasks.length && typeof global.Quill === 'undefined') {
            return Promise.reject(new Error('Quill global not found. Include the library manually or enable CDN loading.'));
        }

        return Promise.all(tasks);
    }

    function bindQuillToTextarea(quill, textarea) {
        if (!textarea) {
            return;
        }

        if (textarea.value) {
            quill.clipboard.dangerouslyPasteHTML(textarea.value);
        }

        quill.on('text-change', function () {
            textarea.value = quill.root.innerHTML;
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
            textarea.dispatchEvent(new Event('change', { bubbles: true }));
        });

        textarea.setAttribute('data-quill-editor-initialized', '1');
        textarea.style.display = 'none';
    }

    function boot(config) {
        if (instances.has(config.textareaId)) {
            return Promise.resolve(instances.get(config.textareaId));
        }

        var textarea = document.getElementById(config.textareaId);
        var container = document.getElementById(config.containerId);

        if (!textarea || !container) {
            return Promise.reject(new Error('Quill editor DOM elements not found for id ' + config.textareaId));
        }

        return ensureAssets(config).then(function () {
            if (typeof global.Quill === 'undefined') {
                throw new Error('Quill failed to load.');
            }

            var options = normaliseOptions(config.options || {});
            var quill = new global.Quill(container, options);
            bindQuillToTextarea(quill, textarea);
            container.setAttribute('data-quill-editor-initialized', '1');
            instances.set(config.textareaId, quill);
            return quill;
        }).catch(function (error) {
            console.error('[QuillEditorBundle]', error.message || error);
            return null;
        });
    }

    function register(config) {
        pendingConfigs.set(config.textareaId, config);

        if (config.autoInitialize) {
            return boot(config);
        }

        return Promise.resolve(null);
    }

    function initialize(id) {
        var config = pendingConfigs.get(id);
        if (!config) {
            console.warn('[QuillEditorBundle] No editor registered with id "' + id + '"');
            return Promise.resolve(null);
        }

        config.autoInitialize = true;

        return boot(config);
    }

    function getInstance(id) {
        return instances.get(id) || null;
    }

    function destroy(id) {
        var quill = instances.get(id);
        if (!quill) {
            return;
        }

        if (typeof quill.off === 'function') {
            quill.off('text-change');
        }

        instances.delete(id);
    }

    function handleQueueItem(item) {
        register(item);
    }

    global.QuillEditorBundleQueue = {
        push: function (item) {
            return handleQueueItem(item);
        }
    };

    initialQueue.forEach(handleQueueItem);

    global.QuillEditorBundle = {
        register: register,
        initialize: initialize,
        getInstance: getInstance,
        destroy: destroy
    };

    document.addEventListener('DOMContentLoaded', function () {
        pendingConfigs.forEach(function (config) {
            if (config.autoInitialize && !instances.has(config.textareaId)) {
                boot(config);
            }
        });
    });
})();
