(function () {
    var config = window.SAWBROKER_CONFIG || {};
    var strings = config.strings || {};

    function t(key, fallback, replace) {
        var value = strings[key] || fallback;
        Object.keys(replace || {}).forEach(function (name) {
            value = value.replace(':' + name, replace[name]);
        });
        return value;
    }

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    function introUrl(domain) {
        var url = new URL(config.introUrl || 'index.php?m=sawbroker', window.location.href);
        url.searchParams.set('domain', domain);
        return url.toString();
    }

    function isDomain(value) {
        return /^[a-z0-9][a-z0-9-]*(\.[a-z0-9-]+)+$/i.test(value || '');
    }

    function domainFrom(element) {
        var explicit = element.querySelector('[data-domain]');
        if (explicit) {
            return explicit.getAttribute('data-domain');
        }
        var match = element.textContent.match(/[a-z0-9][a-z0-9-]*(\.[a-z0-9-]+)+/i);
        return match ? match[0] : '';
    }

    var offers = [];

    // WHMCS reuses the result node for the next search, so the card follows DOM
    // changes too. Writes only on change: the observer would otherwise loop.
    function refreshOffers() {
        offers = offers.filter(function (offer) {
            return offer.card.isConnected;
        });
        offers.forEach(function (offer) {
            var domain = offer.readDomain();
            if (offer.domain.textContent !== domain) {
                offer.domain.textContent = domain;
            }
            offer.link.href = introUrl(domain);
        });
    }

    function node(tag, className, text) {
        var element = document.createElement(tag);
        element.className = className;
        if (text) {
            element.textContent = text;
        }
        return element;
    }

    function offerCard(readDomain) {
        var domain = readDomain();
        var card = node('div', 'sawbroker sawbroker-offer sb:@container sb:mt-4 sb:text-start');
        var layout = node('div', 'sb:flex sb:flex-col sb:gap-4 sb:rounded-2xl sb:border sb:border-slate-200 sb:bg-white sb:px-6 sb:py-5 sb:@xl:flex-row sb:@xl:items-center sb:@xl:justify-between');
        var text = node('div', 'sb:min-w-0');
        var title = node('div', 'sb:flex sb:flex-wrap sb:items-center sb:gap-x-4 sb:gap-y-2');
        var name = node('span', 'sb:font-dm-sans sb:text-5xl sb:font-semibold sb:text-blue-950 sb:[overflow-wrap:anywhere]', domain);
        var link = node('a', 'sb:flex sb:flex-none sb:items-center sb:justify-center sb:rounded-xl sb:bg-blue-600 sb:px-8 sb:py-3.5 sb:text-base sb:font-medium sb:text-white sb:transition-colors sb:hover:bg-blue-700 sb:hover:text-white sb:active:bg-blue-800 sb:focus-visible:outline-2 sb:focus-visible:outline-offset-2 sb:focus-visible:outline-blue-300', t('hireButton', 'Hire a broker'));

        title.appendChild(name);
        title.appendChild(node('span', 'sb:rounded-full sb:bg-slate-100 sb:px-3 sb:py-1 sb:text-sm sb:text-slate-600', t('domainStatus', 'Domain Taken')));
        text.appendChild(title);
        text.appendChild(node('p', 'sb:mt-2 sb:text-base sb:text-slate-600', t('offerSubtitle', 'Interested in this domain? Our broker can help you acquire it.')));
        layout.appendChild(text);
        layout.appendChild(link);
        card.appendChild(layout);

        link.href = introUrl(domain);
        offers.push({ card: card, domain: name, link: link, readDomain: readDomain });
        link.addEventListener('click', function (event) {
            link.href = introUrl(readDomain());
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            openIntro(link.href);
        });
        return card;
    }

    function introDialog() {
        var dialog = document.querySelector('dialog.sawbroker-modal');
        if (dialog) {
            return dialog;
        }

        dialog = node('dialog', 'sawbroker-modal sb:m-0 sb:h-dvh sb:max-h-none sb:w-screen sb:max-w-none sb:overflow-y-auto sb:rounded-none sb:sm:m-auto sb:sm:h-fit sb:sm:max-h-[calc(100dvh-2rem)] sb:sm:w-[calc(100vw-2rem)] sb:sm:max-w-[1440px] sb:sm:rounded-3xl sb:lg:max-h-[calc(100dvh-4rem)] sb:lg:w-[calc(100vw-4rem)] sb:border-0 sb:bg-transparent sb:p-0 sb:outline-none sb:backdrop:bg-slate-900/50');
        var bar = node('div', 'sb:sticky sb:top-0 sb:z-10 sb:h-0');
        var close = node('button', 'sb:absolute sb:end-3 sb:top-6 sb:flex sb:size-9 sb:sm:top-3 sb:cursor-pointer sb:border-0 sb:items-center sb:justify-center sb:rounded-full sb:bg-white/80 sb:text-slate-500 sb:hover:bg-white sb:hover:text-slate-800');
        close.type = 'button';
        close.setAttribute('aria-label', t('close', 'Close'));
        close.innerHTML = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M12 4 4 12M4 4l8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
        close.addEventListener('click', function () {
            dialog.close();
        });

        // A click on the backdrop lands on the dialog element itself.
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        bar.appendChild(close);
        dialog.appendChild(bar);
        dialog.appendChild(node('div', 'sawbroker-modal__body sb:relative'));
        document.body.appendChild(dialog);
        return dialog;
    }

    function openIntro(href) {
        var url = new URL(href);
        url.searchParams.set('a', 'introhtml');

        fetch(url.toString(), { credentials: 'same-origin' })
            .then(function (response) {
                return response.ok ? response.text() : '';
            })
            .then(function (html) {
                if (html.indexOf('class="sawbroker ') === -1) {
                    window.location.href = href;
                    return;
                }
                var dialog = introDialog();
                dialog.querySelector('.sawbroker-modal__body').innerHTML = html;
                loadTrustpilot(dialog);
                dialog.showModal();
                dialog.scrollTop = 0;
            })
            .catch(function () {
                window.location.href = href;
            });
    }

    // Without the Popover API (Safari before 17) popovertarget does nothing; the
    // popovers are <dialog>s, so they open as modals there instead.
    function popoverFallback() {
        if ('popover' in HTMLElement.prototype) {
            return;
        }

        document.addEventListener('click', function (event) {
            var button = event.target.closest('.sawbroker [popovertarget]');
            var dialog = button ? document.getElementById(button.getAttribute('popovertarget')) : event.target;

            if (!(dialog instanceof HTMLDialogElement) || !dialog.hasAttribute('popover')) {
                return;
            }

            if (dialog.open) {
                dialog.close();
            } else if (button) {
                dialog.showModal();
            }
        });
    }

    var TRUSTPILOT_SCRIPT ='https://widget.trustpilot.com/bootstrap/v5/tp.widget.bootstrap.min.js';

    // Trustpilot reads the size once, at start, and reflows to the stacked
    // three-line layout of the phone design only at 80x52.
    function loadTrustpilot(root) {
        var widgets = root.querySelectorAll('.sawbroker .trustpilot-widget');
        if (!widgets.length) {
            return;
        }
        var phone = window.matchMedia('not all and (min-width: 40rem)').matches;
        widgets.forEach(function (widget) {
            widget.setAttribute('data-style-width', phone ? '80px' : '100%');
            widget.setAttribute('data-style-height', phone ? '52px' : '20px');
            if (window.Trustpilot) {
                window.Trustpilot.loadFromElement(widget);
            }
        });
        if (!window.Trustpilot && !document.querySelector('script[src="' + TRUSTPILOT_SCRIPT + '"]')) {
            var script = document.createElement('script');
            script.src = TRUSTPILOT_SCRIPT;
            script.async = true;
            document.head.appendChild(script);
        }
    }

    function decorateUnavailable() {
        if (!config.injectOnSearch) {
            return;
        }

        var selectors = config.unavailableSelectors || [];
        selectors.forEach(function (selector) {
            document.querySelectorAll(selector).forEach(function (element) {
                if (element.dataset.sawbrokerOffered) {
                    return;
                }

                var strong = element.querySelector('strong');

                // A <strong> holding a domain is the stock WHMCS message; the TLD
                // and error variants share the class but hold neither. The card
                // goes inside it so WHMCS's own show/hide of the message covers it.
                if (strong && isDomain(strong.textContent.trim())) {
                    element.dataset.sawbrokerOffered = '1';
                    element.appendChild(offerCard(function () {
                        return strong.textContent.trim();
                    }));
                    return;
                }

                if (strong) {
                    return;
                }

                var domain = domainFrom(element);
                if (!domain) {
                    return;
                }

                element.dataset.sawbrokerOffered = '1';
                element.appendChild(offerCard(function () { return domain; }));
            });
        });
    }

    function debounce(fn, wait) {
        var timer = null;
        return function () {
            clearTimeout(timer);
            timer = setTimeout(fn, wait);
        };
    }

    ready(function () {
        popoverFallback();
        loadTrustpilot(document);
        decorateUnavailable();
        new MutationObserver(debounce(function () {
            decorateUnavailable();
            refreshOffers();
        }, 100))
            .observe(document.body, { childList: true, subtree: true });
    });
})();
