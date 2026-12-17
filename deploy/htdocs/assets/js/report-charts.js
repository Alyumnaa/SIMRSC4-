(function () {
    'use strict';

    var dataNode = document.getElementById('statistics-chart-data');
    if (!dataNode) return;

    var data;
    try {
        data = JSON.parse(dataNode.textContent);
    } catch (error) {
        document.querySelectorAll('[data-chart]').forEach(function (canvas) {
            canvas.setAttribute('aria-label', 'Data grafik tidak dapat dibaca; gunakan tabel rincian.');
        });
        return;
    }

    var colors = ['#1769aa', '#d59b16', '#287a58', '#7648a6', '#bc4e43', '#177e89', '#795548', '#51606d'];
    var blue = '#1769aa';
    var yellow = '#d59b16';

    function shortLabel(label) {
        if (/^\d{4}-\d{2}-\d{2}$/.test(label)) return label.slice(5);
        var pieces = label.split(' ');
        return pieces.length > 1 ? pieces[0].slice(0, 3) + ' ' + pieces[1].slice(-2) : label;
    }

    function setup(canvas) {
        var rect = canvas.getBoundingClientRect();
        var width = Math.max(300, rect.width);
        var height = 300;
        var ratio = Math.max(1, window.devicePixelRatio || 1);
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        canvas.style.height = height + 'px';
        var context = canvas.getContext('2d');
        context.scale(ratio, ratio);
        context.font = '12px system-ui, sans-serif';
        context.lineWidth = 1;
        context.strokeStyle = '#dce6e1';
        context.fillStyle = '#52635d';
        context.textBaseline = 'middle';
        return { context: context, width: width, height: height, left: 48, right: 16, top: 20, bottom: 52 };
    }

    function axes(plot, maxValue, labels) {
        var ctx = plot.context;
        var chartHeight = plot.height - plot.top - plot.bottom;
        var chartWidth = plot.width - plot.left - plot.right;
        for (var step = 0; step <= 4; step++) {
            var value = maxValue * step / 4;
            var y = plot.top + chartHeight - (chartHeight * step / 4);
            ctx.beginPath();
            ctx.strokeStyle = '#e5ece8';
            ctx.moveTo(plot.left, y);
            ctx.lineTo(plot.width - plot.right, y);
            ctx.stroke();
            ctx.fillStyle = '#52635d';
            ctx.textAlign = 'right';
            ctx.fillText(Number.isInteger(value) ? String(value) : value.toFixed(1), plot.left - 8, y);
        }

        var stride = Math.max(1, Math.ceil(labels.length / 8));
        labels.forEach(function (label, index) {
            if (index % stride !== 0 && index !== labels.length - 1) return;
            var x = labels.length <= 1
                ? plot.left + chartWidth / 2
                : plot.left + chartWidth * index / (labels.length - 1);
            ctx.fillStyle = '#52635d';
            ctx.textAlign = 'center';
            ctx.fillText(shortLabel(label), x, plot.height - 23);
        });
        return { chartHeight: chartHeight, chartWidth: chartWidth };
    }

    function showEmpty(plot, message) {
        plot.context.fillStyle = '#52635d';
        plot.context.textAlign = 'center';
        plot.context.fillText(message, plot.width / 2, plot.height / 2);
    }

    function drawLine(canvas, chart, percentage) {
        var plot = setup(canvas);
        var ctx = plot.context;
        var values = chart.values || [];
        var actualValues = values.filter(function (value) { return Number.isFinite(value); });
        if (actualValues.length === 0 || actualValues.every(function (value) { return value === 0; })) {
            showEmpty(plot, 'Tidak ada data pada periode ini');
            canvas._points = [];
            return;
        }
        var maximum = Math.max.apply(null, actualValues);
        if (percentage) maximum = Math.max(100, maximum);
        else maximum = Math.ceil(maximum * 1.15);
        maximum = Math.max(1, maximum);
        var dimensions = axes(plot, maximum, chart.labels);
        var points = [];
        values.forEach(function (value, index) {
            var x = chart.labels.length <= 1
                ? plot.left + dimensions.chartWidth / 2
                : plot.left + dimensions.chartWidth * index / (chart.labels.length - 1);
            var y = plot.top + dimensions.chartHeight - dimensions.chartHeight * value / maximum;
            points.push({ x: x, y: y, value: value, label: chart.labels[index] });
        });
        ctx.beginPath();
        points.forEach(function (point, index) {
            if (index === 0) ctx.moveTo(point.x, point.y);
            else ctx.lineTo(point.x, point.y);
        });
        if (points.length > 1) {
            ctx.lineTo(points[points.length - 1].x, plot.top + dimensions.chartHeight);
            ctx.lineTo(points[0].x, plot.top + dimensions.chartHeight);
            ctx.closePath();
            ctx.fillStyle = 'rgba(23, 105, 170, 0.12)';
            ctx.fill();
        }
        ctx.beginPath();
        points.forEach(function (point, index) {
            if (index === 0) ctx.moveTo(point.x, point.y);
            else ctx.lineTo(point.x, point.y);
        });
        ctx.strokeStyle = blue;
        ctx.lineWidth = 2.5;
        ctx.stroke();
        points.forEach(function (point) {
            ctx.beginPath();
            ctx.fillStyle = blue;
            ctx.arc(point.x, point.y, 3, 0, Math.PI * 2);
            ctx.fill();
        });
        canvas._points = points.map(function (point) {
            point.unit = percentage ? '%' : ' kunjungan';
            return point;
        });
    }

    function drawBars(canvas, chart, seriesNames, valuesBySeries, options) {
        var plot = setup(canvas);
        var ctx = plot.context;
        var values = [];
        seriesNames.forEach(function (name) {
            (valuesBySeries[name] || []).forEach(function (value) {
                if (Number.isFinite(value)) values.push(value);
            });
        });
        if (seriesNames.length === 0 || values.length === 0 || values.every(function (value) { return value === 0; })) {
            showEmpty(plot, seriesNames.length === 0 ? 'Pilih setidaknya satu seri' : 'Tidak ada data pada periode ini');
            canvas._bars = [];
            return;
        }
        var maximum = Math.max.apply(null, values);
        if (options.percentage) maximum = Math.max(100, maximum);
        else maximum = Math.ceil(maximum * 1.15);
        maximum = Math.max(1, maximum);
        var dimensions = axes(plot, maximum, chart.labels);
        var groupWidth = dimensions.chartWidth / Math.max(1, chart.labels.length);
        var totalBarWidth = Math.min(groupWidth * 0.78, 64);
        var barWidth = Math.max(2, totalBarWidth / seriesNames.length);
        var bars = [];
        chart.labels.forEach(function (label, index) {
            var groupStart = plot.left + groupWidth * index + (groupWidth - totalBarWidth) / 2;
            seriesNames.forEach(function (name, seriesIndex) {
                var raw = valuesBySeries[name] || [];
                var value = Number.isFinite(raw[index]) ? raw[index] : 0;
                var barHeight = dimensions.chartHeight * value / maximum;
                var x = groupStart + barWidth * seriesIndex;
                var y = plot.top + dimensions.chartHeight - barHeight;
                ctx.fillStyle = options.colors[seriesIndex % options.colors.length];
                ctx.fillRect(x, y, Math.max(1, barWidth - 2), barHeight);
                var count = options.counts && options.counts[name]
                    ? options.counts[name][index]
                    : value;
                bars.push({
                    x: x, y: y, width: barWidth, height: barHeight,
                    value: value, count: count, label: label, series: name,
                    percentage: options.percentage
                });
            });
        });
        canvas._bars = bars;
    }

    function draw(canvas) {
        var type = canvas.getAttribute('data-chart');
        if (type === 'daily') {
            drawLine(canvas, data.daily, false);
        } else if (type === 'monthly') {
            drawLine(canvas, data.monthly, false);
        } else if (type === 'rooms') {
            var checked = Array.prototype.slice.call(document.querySelectorAll('[data-room-series]:checked'));
            var names = checked.map(function (input) { return input.value; });
            drawBars(canvas, data.rooms, names, data.rooms.series, {
                percentage: true,
                colors: colors,
                counts: data.rooms.counts
            });
        } else if (type === 'newOld') {
            drawBars(canvas, data.newOld, ['Baru', 'Lama'], data.newOld.series, {
                colors: [blue, yellow]
            });
        } else if (type === 'disposition') {
            drawBars(canvas, data.disposition, ['Pulang', 'Rawat Inap'], data.disposition.series, {
                percentage: true,
                colors: [blue, yellow],
                counts: data.disposition.counts
            });
        }
    }

    function attachTooltip(canvas) {
        canvas.addEventListener('mousemove', function (event) {
            var rect = canvas.getBoundingClientRect();
            var x = event.clientX - rect.left;
            var items = canvas._points || canvas._bars || [];
            if (!items.length) return;
            var nearest = items[0];
            var distance = Infinity;
            items.forEach(function (item) {
                var center = item.x + (item.width ? item.width / 2 : 0);
                var candidate = Math.abs(center - x);
                if (candidate < distance) {
                    nearest = item;
                    distance = candidate;
                }
            });
            if (nearest.series) {
                canvas.title = nearest.label + ' · ' + nearest.series + ': '
                    + (nearest.percentage ? nearest.value.toFixed(1) + '% (' + nearest.count + ')' : nearest.value);
            } else {
                canvas.title = nearest.label + ' · ' + nearest.value + nearest.unit;
            }
        });
    }

    function renderAll() {
        document.querySelectorAll('[data-chart]').forEach(draw);
    }
    document.querySelectorAll('[data-room-series]').forEach(function (input) {
        input.addEventListener('change', renderAll);
    });
    document.querySelectorAll('[data-chart]').forEach(attachTooltip);
    window.addEventListener('resize', renderAll);
    window.addEventListener('beforeprint', renderAll);
    renderAll();
}());
