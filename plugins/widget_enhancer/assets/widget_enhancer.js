(function () {
    'use strict';

    if (window.widgetEnhancerInstalled) return;
    window.widgetEnhancerInstalled = true;

    const settings = window.widgetEnhancerConfig;
    if (!settings || !Array.isArray(settings.widgets) || !settings.widgets.length) return;

    const widgets = new Map(settings.widgets.map(config => [Number(config.widget), config]));
    const translations = settings.strings || {};
    const translate = key => translations[key] || key;

    let activeRequest = null;
    let activeCategory = null;
    let sequence = 0;

    function element(tag, className, content) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (content !== undefined) node.textContent = String(content);
        return node;
    }

    function findWidget(target) {
        const root = target && target.closest ? target.closest('.widget.widget-summary') : null;
        if (!root) return null;
        const found = Array.from(root.classList).find(name => /^widget-\d+$/.test(name));
        if (!found) return null;
        const config = widgets.get(Number(found.slice(7)));
        return config ? {root, config} : null;
    }

    function calcAtIndex(config, index) {
        return Number.isInteger(index) && index >= 0 ? (config.calcs[index] || null) : null;
    }

    function chartPoint(root, config, target) {
        const bar = target.closest('.highcharts-point');
        const label = target.closest('.highcharts-axis-labels text');
        if (!bar && !label) return null;
        const charts = window.Highcharts && window.Highcharts.charts || [];
        const chart = charts.find(entry => entry && entry.renderTo && root.contains(entry.renderTo));
        if (!chart) return null;

        for (const series of chart.series) {
            if (!series.visible) continue;
            for (const point of series.points || []) {
                const graphic = point.graphic && point.graphic.element;
                const barMatches = !!(bar && graphic && (graphic === bar || graphic.contains(bar)));
                const tick = chart.xAxis && chart.xAxis[0] && chart.xAxis[0].ticks[point.x];
                const tickLabel = tick && tick.label && tick.label.element;
                const labelMatches = !!(label && tickLabel && (tickLabel === label || tickLabel.contains(label)));
                if (!barMatches && !labelMatches) continue;
                return calcAtIndex(config, Number(point.x));
            }
        }
        return null;
    }

    function modal() {
        let dialog = document.getElementById('we-quickview');
        if (dialog) return dialog;
        dialog = element('div', 'modal fade');
        dialog.id = 'we-quickview';
        dialog.tabIndex = -1;
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-labelledby', 'we-quickview-title');
        dialog.innerHTML =
            '<div class="modal-header">' +
            '<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>' +
            '<h4 id="we-quickview-title" class="modal-title"></h4></div>' +
            '<div class="modal-body"><div id="we-quickview-body" class="we-records-scroll"></div></div>' +
            '<div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal"></button></div>';
        dialog.querySelector('.modal-header .close').setAttribute('aria-label', translate('close'));
        dialog.querySelector('.modal-footer button').textContent = translate('close');
        document.body.appendChild(dialog);
        return dialog;
    }

    function showModal() {
        const popup = modal();
        const width = 820;
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
            const $popup = window.jQuery(popup);
            const instance = $popup.data('modal');
            if (instance) {
                instance.options.width = width;
                $popup.modal('show');
            } else {
                $popup.modal({width: width});
            }
        } else {
            popup.style.width = width + 'px';
            popup.style.marginLeft = -(width / 2) + 'px';
            popup.classList.add('in');
            popup.style.display = 'block';
            popup.setAttribute('aria-hidden', 'false');
        }
        return popup;
    }

    function layoutModal() {
        if (!(window.jQuery && window.jQuery.fn && window.jQuery.fn.modal)) return;
        const instance = window.jQuery(modal()).data('modal');
        if (instance && instance.isShown) instance.layout();
    }

    function hideModal() {
        const popup = modal();
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
            window.jQuery(popup).modal('hide');
        } else {
            popup.classList.remove('in');
            popup.style.display = 'none';
            popup.setAttribute('aria-hidden', 'true');
        }
    }

    function renderError(message) {
        const body = modal().querySelector('#we-quickview-body');
        body.replaceChildren(element('div', 'alert alert-warning', message));
        layoutModal();
    }

    function renderRecords(data) {
        const body = modal().querySelector('#we-quickview-body');
        const content = document.createDocumentFragment();
        const total = Number(data.total) || 0;
        content.appendChild(element('p', 'text-muted', total + ' ' + translate('records')));

        if (!Array.isArray(data.records) || !data.records.length) {
            content.appendChild(element('p', 'text-muted', translate('empty')));
        }

        if (Array.isArray(data.records) && data.records.length) {
            const table = element('table', 'table');
            const tableBody = element('tbody');
            for (const record of data.records) {
                const row = element('tr');
                const cell = element('td');
                const title = element(record.url ? 'a' : 'span');
                title.appendChild(element('strong', '', record.title || translate('record')));
                if (record.url) title.href = record.url;
                cell.appendChild(title);
                const fields = element('div', 'we-record-fields');
                for (const field of record.fields || []) {
                    const line = element('div');
                    line.appendChild(element('span', 'text-muted', field.label + ': '));
                    line.appendChild(element('span', '', field.value));
                    fields.appendChild(line);
                }
                cell.appendChild(fields);
                row.appendChild(cell);
                tableBody.appendChild(row);
            }
            table.appendChild(tableBody);
            content.appendChild(table);
        }

        if (Number(data.pages) > 1) {
            const controls = element('div', 'we-pagination');
            const prev = element('button', 'btn btn-default btn-sm', translate('previous'));
            prev.type = 'button';
            prev.disabled = Number(data.page) <= 1;
            prev.addEventListener('click', () => fetchRecords(Number(data.page) - 1));
            const pageInfo = element('span', 'we-page-indicator', data.page + ' / ' + data.pages);
            const next = element('button', 'btn btn-default btn-sm', translate('next'));
            next.type = 'button';
            next.disabled = Number(data.page) >= Number(data.pages);
            next.addEventListener('click', () => fetchRecords(Number(data.page) + 1));
            controls.append(prev, pageInfo, next);
            content.appendChild(controls);
        }
        body.replaceChildren(content);
        layoutModal();
    }

    async function fetchRecords(page) {
        if (!activeCategory) return;
        if (activeRequest) activeRequest.abort();
        activeRequest = new AbortController();
        const request = activeRequest;
        const run = ++sequence;
        const body = modal().querySelector('#we-quickview-body');
        body.replaceChildren(element('p', 'text-muted', translate('loading')));

        try {
            const url = new URL(settings.endpoint, window.location.href);
            url.searchParams.set('widget_id', String(activeCategory.widget));
            url.searchParams.set('calc_id', String(activeCategory.calc));
            url.searchParams.set('page', String(page));
            const response = await fetch(url.href, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                signal: request.signal
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();
            if (run === sequence) renderRecords(data);
        } catch (error) {
            if (request.signal.aborted || run !== sequence) return;
            renderError(translate('load_error'));
            console.warn('Widget Enhancer:', error);
        }
    }

    function openCategory(widget, calc) {
        if (!widget.config.quickview || !calc || calc.type !== 'COUNT') return false;
        activeCategory = {widget: widget.config.widget, calc: calc.id};
        const popup = showModal();
        popup.querySelector('#we-quickview-title').textContent = calc.name;
        fetchRecords(1);
        return true;
    }

    document.addEventListener('click', function (event) {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const widget = findWidget(target);
        if (!widget) return;

        const heading = target.closest('.widget-title');
        if (heading && widget.root.contains(heading) && widget.config.title_url) {
            event.preventDefault();
            event.stopImmediatePropagation();
            window.location.assign(widget.config.title_url);
            return;
        }
        if (!widget.config.quickview) return;
        let calc = chartPoint(widget.root, widget.config, target);
        if (!calc) {
            const tableRow = target.closest('.widget-values tr');
            if (tableRow && widget.root.contains(tableRow)) {
                const rows = Array.from(tableRow.parentElement.children).filter(row => row.matches('tr'));
                calc = calcAtIndex(widget.config, rows.indexOf(tableRow));
            }
        }
        if (calc && openCategory(widget, calc)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    function enhanceWidget(root, config) {
        if (root.classList.contains('we-enhanced')) return;
        root.classList.add('we-enhanced');
        if (config.title_url) {
            const title = root.querySelector('.widget-title');
            if (title) {
                title.classList.add('we-linked-title');
                title.tabIndex = 0;
                title.setAttribute('role', 'link');
            }
        }
        if (config.quickview) root.classList.add('we-has-quickview');
    }

    function applyHints() {
        widgets.forEach(function (config, id) {
            document.querySelectorAll('.widget.widget-' + id)
                .forEach(node => enhanceWidget(node, config));
        });
    }

    document.addEventListener('mouseover', function (event) {
        if (!(event.target instanceof Element)) return;
        const widget = findWidget(event.target);
        if (widget) enhanceWidget(widget.root, widget.config);
    }, {passive: true});

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        const target = event.target;
        if (!(target instanceof Element) || !target.classList.contains('we-linked-title')) return;
        const widget = findWidget(target);
        if (!widget || !widget.config.title_url) return;
        event.preventDefault();
        window.location.assign(widget.config.title_url);
    });

    document.addEventListener('click', function (event) {
        const target = event.target;
        if (!(target instanceof Element)) return;
        if (!target.closest('#we-quickview [data-dismiss="modal"]')) return;
        if (!(window.jQuery && window.jQuery.fn && window.jQuery.fn.modal)) {
            hideModal();
            sequence++;
            if (activeRequest) activeRequest.abort();
        }
    });

    if (window.jQuery) {
        window.jQuery(document).on('hidden.bs.modal', '#we-quickview', function () {
            sequence++;
            if (activeRequest) activeRequest.abort();
            activeRequest = null;
            activeCategory = null;
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyHints);
    } else {
        applyHints();
    }
})();
