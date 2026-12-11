(function () {
    'use strict';

    var chartInstance = null;

    // ---------- Jalali (Persian) calendar helpers ----------
    function gregorianToJalali(gy, gm, gd) {
        var g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        var gy2 = (gm > 2) ? (gy + 1) : gy;
        var days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
        var jy = -1595 + (33 * Math.floor(days / 12053));
        days %= 12053;
        jy += 4 * Math.floor(days / 1461);
        days %= 1461;
        if (days > 365) {
            jy += Math.floor((days - 1) / 365);
            days = (days - 1) % 365;
        }
        var jm, jd;
        if (days < 186) {
            jm = 1 + Math.floor(days / 31);
            jd = 1 + (days % 31);
        } else {
            jm = 7 + Math.floor((days - 186) / 30);
            jd = 1 + ((days - 186) % 30);
        }
        return [jy, jm, jd];
    }

    function toJalaliLabel(isoDate) {
        // isoDate: YYYY-MM-DD
        var p = isoDate.split('-');
        if (p.length !== 3) return isoDate;
        var j = gregorianToJalali(+p[0], +p[1], +p[2]);
        var mm = (j[1] < 10 ? '0' : '') + j[1];
        var dd = (j[2] < 10 ? '0' : '') + j[2];
        return j[0] + '/' + mm + '/' + dd;
    }

    function updateJalaliHints() {
        var s = document.getElementById('start_date');
        var e = document.getElementById('end_date');
        var sh = document.getElementById('start_jalali');
        var eh = document.getElementById('end_jalali');
        if (s && sh && s.value) sh.textContent = 'شمسی: ' + toJalaliLabel(s.value);
        if (e && eh && e.value) eh.textContent = 'شمسی: ' + toJalaliLabel(e.value);
    }

    // ---------- UI helpers ----------
    function formatYmd(d) {
        var y = d.getFullYear();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return y + '/' + m + '/' + day;
    }

    function setStatus(msg) {
        var el = document.getElementById('resource-loading-status');
        if (el) el.textContent = msg;
        console.log('[ResourceLoading]', msg);
    }

    function getForm() {
        return document.getElementById('resource-loading-form');
    }

    function getCsrf() {
        var form = getForm();
        if (!form) return '';
        var input = form.querySelector('input[name="csrf_token"], input[name="csrf"]');
        return input ? input.value : '';
    }

    /**
     * PersianBoard: visible .form-date has name REMOVED; a hidden input with the
     * SAME name holds Gregorian. Always prefer named inputs (FormData / query).
     * Never read #start_date / #end_date by id for submit — that is Jalali on server.
     */
    function readNamedDate(name, fallbackId) {
        var nodes = document.querySelectorAll('input[name="' + name + '"]');
        if (nodes && nodes.length) {
            // last named input = PersianBoard alt (gregorian)
            var v = nodes[nodes.length - 1].value;
            if (v) return v;
        }
        var el = document.getElementById(fallbackId);
        return el && el.value ? el.value : '';
    }

    function getFormValues() {
        var form = getForm();
        if (!form) return {};
        var fd = new FormData(form);
        var data = {};
        fd.forEach(function (value, key) {
            if (key.indexOf('[]') !== -1) {
                var clean = key.replace('[]', '');
                if (!data[clean]) data[clean] = [];
                data[clean].push(value);
            } else {
                data[key] = value;
            }
        });
        // Dates: force Gregorian from named/hidden field
        data.start_date = readNamedDate('start_date', 'start_date');
        data.end_date = readNamedDate('end_date', 'end_date');
        var c = document.getElementById('capacity');
        if (c && c.value !== '') data.capacity = c.value;
        var wd = document.getElementById('working_days_only');
        data.working_days_only = (wd && wd.checked) ? '1' : '0';
        return data;
    }

    function buildParams() {
        var payload = getFormValues();
        var params = new URLSearchParams();
        var csrf = getCsrf() || payload.csrf || payload.csrf_token || '';
        if (csrf) {
            params.append('csrf', csrf);
            params.append('csrf_token', csrf);
        }
        params.append('start_date', payload.start_date || '');
        params.append('end_date', payload.end_date || '');
        params.append('capacity', payload.capacity || 8);
        params.append('working_days_only', payload.working_days_only || '0');

        ['user_ids', 'project_ids', 'group_ids'].forEach(function (key) {
            if (payload[key] && payload[key].length) {
                payload[key].forEach(function (id) {
                    params.append(key + '[]', id);
                });
            }
        });
        return params;
    }

    function fetchData(callback) {
        var form = getForm();
        var dataUrl = form ? form.getAttribute('data-url') : null;
        if (!dataUrl) {
            setStatus('Error: data-url missing');
            return;
        }
        setStatus('Loading data…');
        fetch(dataUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: buildParams().toString(),
            credentials: 'same-origin'
        })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (data) {
                setStatus('Data received');
                callback(data);
            })
            .catch(function (err) {
                setStatus('Error: ' + err.message);
                console.error(err);
            });
    }

    function exportCsv() {
        var form = getForm();
        var exportUrl = form ? form.getAttribute('data-export-url') : null;
        if (!exportUrl) {
            setStatus('Export URL missing');
            return;
        }
        setStatus('Preparing export…');

        // Use a temporary form POST to trigger download
        var temp = document.createElement('form');
        temp.method = 'POST';
        temp.action = exportUrl;
        temp.style.display = 'none';

        var params = buildParams();
        params.forEach(function (value, key) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            temp.appendChild(input);
        });
        document.body.appendChild(temp);
        temp.submit();
        document.body.removeChild(temp);
        setStatus('Export started');
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function destroyChart() {
        if (chartInstance) {
            try { chartInstance.destroy(); } catch (e) {}
            chartInstance = null;
        }
        // Also destroy any Chart.js instance attached to the canvas
        var canvas = document.getElementById('resourceLoadingChart');
        if (canvas && typeof Chart !== 'undefined' && Chart.getChart) {
            var existing = Chart.getChart(canvas);
            if (existing) {
                try { existing.destroy(); } catch (e) {}
            }
        }
    }

    function renderChart(data) {
        var canvas = document.getElementById('resourceLoadingChart');
        if (!canvas) {
            setStatus('Error: canvas not found');
            return;
        }
        if (typeof Chart === 'undefined') {
            setStatus('Error: Chart.js not loaded');
            return;
        }

        var form = getForm();
        var capacityLabel = form ? (form.getAttribute('data-capacity-label') || 'Capacity') : 'Capacity';
        var noDataLabel = form ? (form.getAttribute('data-no-data-label') || 'No data') : 'No data';

        destroyChart();

        if (!data || !data.labels || !data.labels.length || !data.datasets || !data.datasets.length) {
            var ctx0 = canvas.getContext('2d');
            ctx0.clearRect(0, 0, canvas.width, canvas.height);
            var legend = document.getElementById('resource-loading-legend');
            if (legend) legend.textContent = noDataLabel;
            var summaryEl = document.getElementById('resource-loading-summary');
            if (summaryEl) summaryEl.style.display = 'none';
            setStatus('No data (tasks need time_estimated + dates + assignee)');
            return;
        }

        var legendEl = document.getElementById('resource-loading-legend');
        if (legendEl) {
            legendEl.textContent = 'Tasks: ' + (data.task_count || 0) +
                ' | Range: ' + (data.start_date || '') + ' → ' + (data.end_date || '') + ' | Capacity: ' + data.capacity + 'h' +
                (data.working_days_only ? ' | Working days only' : '');
        }

        // Jalali labels for display
        var jalaliLabels = data.labels.map(toJalaliLabel);
        var capacityData = data.labels.map(function () { return data.capacity; });

        var datasets = data.datasets.map(function (ds) {
            return {
                type: 'bar',
                label: ds.label,
                data: ds.data,
                backgroundColor: ds.backgroundColor, // per-bar colors (overload = red)
                borderColor: ds.borderColor || '#3b82f6',
                borderWidth: 1,
                stack: 'load'
            };
        });

        datasets.push({
            type: 'line',
            label: capacityLabel,
            data: capacityData,
            borderColor: '#dc2626',
            borderWidth: 2,
            borderDash: [6, 4],
            pointRadius: 0,
            fill: false,
            tension: 0,
            order: 0
        });

        var ctx = canvas.getContext('2d');
        chartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: jalaliLabels,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: {
                        stacked: true,
                        ticks: {
                            maxRotation: 60,
                            minRotation: 30,
                            autoSkip: true,
                            maxTicksLimit: 18,
                            font: { size: 11 }
                        }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        title: { display: true, text: 'Hours / ساعت' }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { boxWidth: 12, usePointStyle: true }
                    },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                if (!items.length) return '';
                                var idx = items[0].dataIndex;
                                // Show both Jalali and Gregorian
                                return jalaliLabels[idx] + '  (' + data.labels[idx] + ')';
                            },
                            label: function (context) {
                                var label = context.dataset.label || '';
                                var val = context.parsed.y;
                                if (val === null || val === undefined) return label;
                                var overload = (context.dataset.type !== 'line' && val > data.capacity) ? ' ⚠ overload' : '';
                                return label + ': ' + val + ' h' + overload;
                            }
                        }
                    }
                }
            }
        });

        // Summary table
        var summaryEl = document.getElementById('resource-loading-summary');
        var tbody = document.getElementById('summary-body');
        if (data.summary && data.summary.length && tbody) {
            tbody.innerHTML = '';
            data.summary.forEach(function (row) {
                var tr = document.createElement('tr');
                if (row.overload_days > 0) tr.className = 'overload-row';
                tr.innerHTML =
                    '<td>' + escapeHtml(row.name) + '</td>' +
                    '<td>' + row.total_hours + '</td>' +
                    '<td>' + row.overload_days + '</td>';
                tbody.appendChild(tr);
            });
            if (summaryEl) summaryEl.style.display = 'block';
        } else if (summaryEl) {
            summaryEl.style.display = 'none';
        }

        setStatus('Chart ready');
    }

    function init() {
        setStatus('Script running…');
        updateJalaliHints();

        if (typeof Chart === 'undefined') {
            setStatus('Chart.js not loaded');
            return;
        }
        setStatus('Chart.js OK');

        var start = document.getElementById('start_date');
        var end = document.getElementById('end_date');
        if (start) start.addEventListener('change', updateJalaliHints);
        if (end) end.addEventListener('change', updateJalaliHints);

        var updateBtn = document.getElementById('btn-update');
        if (updateBtn) updateBtn.addEventListener('click', function () { fetchData(renderChart); });

        var exportBtn = document.getElementById('btn-export');
        if (exportBtn) exportBtn.addEventListener('click', exportCsv);

        var resetBtn = document.getElementById('btn-reset');
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                var form = getForm();
                if (form) form.reset();
                var today = new Date();
                document.getElementById('start_date').value = formatYmd(today);
                var endD = new Date();
                endD.setDate(endD.getDate() + 30);
                document.getElementById('end_date').value = formatYmd(endD);
                document.getElementById('capacity').value = 8;
                var wd = document.getElementById('working_days_only');
                if (wd) wd.checked = true;
                document.querySelectorAll('#resource-loading-form select[multiple]').forEach(function (s) {
                    for (var i = 0; i < s.options.length; i++) s.options[i].selected = false;
                });
                updateJalaliHints();
                fetchData(renderChart);
            });
        }

        fetchData(renderChart);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
