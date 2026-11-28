// Optimized Gantt for Kanboard — avoids per-day × per-row DOM explosion
// Based on jQuery.ganttView (MIT) — heavily modified for performance
var Gantt = function() {
    this.data = [];
    this.options = {
        container: "#gantt-chart",
        showWeekends: true,
        showToday: true,
        allowMoves: true,
        allowResizes: true,
        cellWidth: 21,
        cellHeight: 31,
        slideWidth: 1000,
        vHeaderWidth: 200
    };
};

Gantt.prototype.saveRecord = function(record) {
    $.ajax({
        cache: false,
        url: $(this.options.container).data("save-url"),
        contentType: "application/json",
        type: "POST",
        processData: false,
        data: JSON.stringify(record)
    });
};

Gantt.prototype.show = function() {
    var t0 = performance.now();
    this.data = this.prepareData($(this.options.container).data('records'));

    var minDays = Math.floor((this.options.slideWidth / this.options.cellWidth) + 5);
    var range = this.getDateRange(minDays);
    var startDate = range[0];
    var endDate = range[1];
    var container = $(this.options.container);
    container.empty();

    var chart = jQuery("<div>", { "class": "ganttview" });
    chart.append(this.renderVerticalHeader());
    chart.append(this.renderSlider(startDate, endDate));
    container.append(chart);

    if (!container.data('readonly')) {
        this.listenForBlockResize(startDate);
        this.listenForBlockMove(startDate);
    } else {
        this.options.allowResizes = false;
        this.options.allowMoves = false;
    }

    if (window.console && console.log) {
        console.log('[Gantt] rendered ' + this.data.length + ' tasks in ' +
            Math.round(performance.now() - t0) + 'ms, days=' + this.daysBetween(startDate, endDate));
    }
};

Gantt.prototype.infoTooltip = function(content) {
    var markdown = $("<div>", {"class": "markdown"}).append(content);
    var script = $("<script>", {"type": "text/template"}).append(markdown);
    var icon = $('<i>', {"class": "fa fa-info-circle"});
    return $('<span>', {"class": "tooltip"}).append(icon).append(script);
};

Gantt.prototype.renderVerticalHeader = function() {
    var headerDiv = jQuery("<div>", { "class": "ganttview-vtheader" });
    var itemDiv = jQuery("<div>", { "class": "ganttview-vtheader-item" });
    var seriesDiv = jQuery("<div>", { "class": "ganttview-vtheader-series" });

    // Build with DocumentFragment for speed
    var frag = document.createDocumentFragment();
    for (var i = 0; i < this.data.length; i++) {
        var content = jQuery("<span>")
            .append(this.infoTooltip(this.getVerticalHeaderTooltip(this.data[i])))
            .append("&nbsp;");

        if (this.data[i].type == "task") {
            content.append(jQuery('<strong>').text('#' + this.data[i].id + ' '));
            content.append(jQuery("<a>", {
                "href": this.data[i].link,
                "title": this.data[i].title
            }).text(this.data[i].title));
        } else {
            content
                .append(jQuery("<a>", {"href": this.data[i].board_link, "title": $(this.options.container).data("label-board-link")}).append('<i class="fa fa-th"></i>'))
                .append("&nbsp;")
                .append(jQuery("<a>", {"href": this.data[i].gantt_link, "title": $(this.options.container).data("label-gantt-link")}).append('<i class="fa fa-sliders"></i>'))
                .append("&nbsp;")
                .append(jQuery("<a>", {"href": this.data[i].link}).text(this.data[i].title));
        }

        var row = jQuery("<div>", {"class": "ganttview-vtheader-series-name"}).append(content);
        frag.appendChild(row[0]);
    }
    seriesDiv[0].appendChild(frag);
    itemDiv.append(seriesDiv);
    headerDiv.append(itemDiv);
    return headerDiv;
};

Gantt.prototype.renderSlider = function(startDate, endDate) {
    var slideDiv = jQuery("<div>", {"class": "ganttview-slide-container"});
    var dates = this.getDates(startDate, endDate);
    var totalDays = this.daysBetween(startDate, endDate) + 1;
    var totalW = totalDays * this.options.cellWidth;

    slideDiv.append(this.renderHorizontalHeader(dates, totalW));
    slideDiv.append(this.renderGridFast(totalDays, totalW));
    slideDiv.append(this.addBlockContainers());
    this.addBlocks(slideDiv, startDate);

    return slideDiv;
};

Gantt.prototype.renderHorizontalHeader = function(dates, totalW) {
    var headerDiv = jQuery("<div>", { "class": "ganttview-hzheader" });
    var monthsDiv = jQuery("<div>", { "class": "ganttview-hzheader-months" });
    var daysDiv = jQuery("<div>", { "class": "ganttview-hzheader-days" });

    var monthFrag = document.createDocumentFragment();
    var dayFrag = document.createDocumentFragment();
    var lang = $("html").attr('lang') || 'en';
    var monthNames = ($.datepicker.regional[lang] && $.datepicker.regional[lang].monthNames)
        ? $.datepicker.regional[lang].monthNames
        : ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

    for (var y in dates) {
        for (var m in dates[y]) {
            var w = dates[y][m].length * this.options.cellWidth;
            var monthEl = jQuery("<div>", {
                "class": "ganttview-hzheader-month",
                "css": { "width": (w - 1) + "px" }
            }).text(monthNames[m] + " " + y);
            monthFrag.appendChild(monthEl[0]);

            for (var d = 0; d < dates[y][m].length; d++) {
                var dayEl = jQuery("<div>", { "class": "ganttview-hzheader-day" })
                    .text(dates[y][m][d].getDate());
                dayFrag.appendChild(dayEl[0]);
            }
        }
    }

    monthsDiv[0].appendChild(monthFrag);
    daysDiv[0].appendChild(dayFrag);
    monthsDiv.css("width", totalW + "px");
    daysDiv.css("width", totalW + "px");
    headerDiv.append(monthsDiv).append(daysDiv);
    return headerDiv;
};

/**
 * FAST grid: one background layer + one row per task (no per-day cells).
 * Old code: days × tasks divs (e.g. 700×400 = 280000 nodes).
 * New code: tasks nodes only.
 */
Gantt.prototype.renderGridFast = function(totalDays, totalW) {
    var gridDiv = jQuery("<div>", {
        "class": "ganttview-grid ganttview-grid-fast",
        "css": {
            "width": totalW + "px",
            "height": (this.data.length * this.options.cellHeight) + "px",
            "background-image":
                "repeating-linear-gradient(to right, transparent 0, transparent " + (this.options.cellWidth - 1) + "px, #f0f0f0 " + (this.options.cellWidth - 1) + "px, #f0f0f0 " + this.options.cellWidth + "px)," +
                "repeating-linear-gradient(to bottom, transparent 0, transparent " + (this.options.cellHeight - 1) + "px, #f0f0f0 " + (this.options.cellHeight - 1) + "px, #f0f0f0 " + this.options.cellHeight + "px)",
            "background-size": this.options.cellWidth + "px " + this.options.cellHeight + "px"
        }
    });
    return gridDiv;
};

Gantt.prototype.addBlockContainers = function() {
    var blocksDiv = jQuery("<div>", { "class": "ganttview-blocks" });
    var frag = document.createDocumentFragment();
    for (var i = 0; i < this.data.length; i++) {
        frag.appendChild(jQuery("<div>", { "class": "ganttview-block-container" })[0]);
    }
    blocksDiv[0].appendChild(frag);
    return blocksDiv;
};

Gantt.prototype.addBlocks = function(slider, start) {
    var rows = slider.find("div.ganttview-blocks div.ganttview-block-container");
    var cw = this.options.cellWidth;

    for (var i = 0; i < this.data.length; i++) {
        var series = this.data[i];
        var size = this.daysBetween(series.start, series.end) + 1;
        var offset = this.daysBetween(start, series.start);

        var text = jQuery("<div>", {
            "class": "ganttview-block-text",
            "css": { "width": Math.max(0, (size * cw) - 19) + "px" }
        });

        var block = jQuery("<div>", {
            "class": "ganttview-block" + (this.options.allowMoves ? " ganttview-block-movable" : ""),
            "css": {
                "width": Math.max(10, (size * cw) - 9) + "px",
                "margin-left": (offset * cw) + "px"
            }
        }).append(text);

        if (series.type === 'task') {
            this.addTaskBarText(text, series, size);
        }

        block.data("record", series);
        this.setBarColor(block, series);
        jQuery(rows[i]).append(block);
    }
};

Gantt.prototype.addTaskBarText = function(container, record, size) {
    if (size >= 4) {
        container.html($('<span>').text(record.progress + ' - #' + record.id + ' ' + record.title));
    } else if (size >= 2) {
        container.html($('<span>').text(record.progress));
    }
};

Gantt.prototype.getVerticalHeaderTooltip = function(record) {
    if (record.type === 'task') {
        return this.getTaskTooltip(record);
    }
    return this.getProjectTooltip(record);
};

Gantt.prototype.getTaskTooltip = function(record) {
    var assigneeLabel = $(this.options.container).data("label-assignee");
    var tooltip = $('<span>')
        .append($('<strong>').text(record.column_title + ' (' + record.progress + ')'))
        .append($('<br>'))
        .append($('<span>').text('#' + record.id + ' ' + record.title))
        .append($('<br>'))
        .append($('<span>').text(assigneeLabel + ' ' + (record.assignee ? record.assignee : '')));
    return this.getTooltipFooter(record, tooltip);
};

Gantt.prototype.getProjectTooltip = function(record) {
    var tooltip = $('<span>');
    if (record.users && 'project-manager' in record.users) {
        var projectManagerLabel = $(this.options.container).data('label-project-manager');
        var list = $('<ul>');
        for (var user_id in record.users['project-manager']) {
            list.append($('<li>').append($('<span>').text(record.users['project-manager'][user_id])));
        }
        tooltip.append($('<strong>').text(projectManagerLabel));
        tooltip.append($('<br>'));
        tooltip.append(list);
    }
    return this.getTooltipFooter(record, tooltip);
};

Gantt.prototype.getTooltipFooter = function(record, tooltip) {
    var notDefinedLabel = $(this.options.container).data("label-not-defined");
    var startDateLabel = $(this.options.container).data("label-start-date");
    var startEndLabel = $(this.options.container).data("label-end-date");

    if (record.not_defined) {
        tooltip.append($('<br>')).append($('<em>').text(notDefinedLabel));
    } else {
        tooltip.append($('<br>'));
        tooltip.append($('<strong>').text(startDateLabel + ' ' + $.datepicker.formatDate('yy-mm-dd', record.start)));
        tooltip.append($('<br>'));
        tooltip.append($('<strong>').text(startEndLabel + ' ' + $.datepicker.formatDate('yy-mm-dd', record.end)));
    }
    return tooltip;
};

// Progress bar always green; empty accept_progress → 0%
Gantt.prototype.setBarColor = function(block, record) {
    block.css("background-color", record.color.background);
    block.css("border-color", record.color.border);

    if (record.not_defined) {
        if (record.date_started_not_defined) {
            block.css("border-left", "2px solid #000");
        }
        if (record.date_due_not_defined) {
            block.css("border-right", "2px solid #000");
        }
    }

    var progressBar = block.find(".ganttview-progress-bar");
    if (progressBar.length) {
        progressBar.css("width", record.progress);
        progressBar.css("background-color", "#2e7d32");
    } else {
        block.append(jQuery("<div>", {
            "class": "ganttview-progress-bar",
            "css": {
                "background-color": "#2e7d32",
                "width": record.progress
            }
        }));
    }
};

Gantt.prototype.listenForBlockResize = function(startDate) {
    var self = this;
    $("div.ganttview-block", this.options.container).resizable({
        grid: this.options.cellWidth,
        handles: "e,w",
        stop: function() {
            var block = $(this);
            self.updateDataAndPosition(block, startDate);
            self.saveRecord(block.data("record"));
        }
    });
};

Gantt.prototype.listenForBlockMove = function(startDate) {
    var self = this;
    $("div.ganttview-block", this.options.container).draggable({
        axis: "x",
        grid: [this.options.cellWidth, this.options.cellWidth],
        stop: function() {
            var block = $(this);
            self.updateDataAndPosition(block, startDate);
            self.saveRecord(block.data("record"));
        }
    });
};

Gantt.prototype.updateDataAndPosition = function(block, startDate) {
    var container = $("div.ganttview-slide-container", this.options.container);
    var scroll = container.scrollLeft();
    var offset = block.offset().left - container.offset().left - 1 + scroll;

    // Restore color for defined block
    var record = block.data("record");
    this.setBarColor(block, record);

    // Update start / end dates from pixel position
    var daysFromStart = Math.round(offset / this.options.cellWidth);
    var newStart = this.addDays(this.cloneDate(startDate), daysFromStart);
    var widthDays = Math.round(block.outerWidth() / this.options.cellWidth);
    var newEnd = this.addDays(this.cloneDate(newStart), Math.max(0, widthDays - 1));

    record.start = newStart;
    record.end = newEnd;
    record.not_defined = false;
    record.date_started_not_defined = false;
    record.date_due_not_defined = false;

    block.data("record", record);

    // Keep bars relative to scrollbar
    block.css("top", "0");
    block.css("left", "0");
    block.css("position", "relative");
    block.css("margin-left", offset + "px");
};

Gantt.prototype.getDates = function(start, end) {
    var dates = [];
    dates[start.getFullYear()] = [];
    dates[start.getFullYear()][start.getMonth()] = [start];
    var last = start;

    while (this.compareDate(last, end) == -1) {
        var next = this.addDays(this.cloneDate(last), 1);
        if (!dates[next.getFullYear()]) {
            dates[next.getFullYear()] = [];
        }
        if (!dates[next.getFullYear()][next.getMonth()]) {
            dates[next.getFullYear()][next.getMonth()] = [];
        }
        dates[next.getFullYear()][next.getMonth()].push(next);
        last = next;
    }
    return dates;
};

Gantt.prototype.prepareData = function(data) {
    for (var i = 0; i < data.length; i++) {
        var start = new Date(data[i].start[0], data[i].start[1] - 1, data[i].start[2]);
        var end = new Date(data[i].end[0], data[i].end[1] - 1, data[i].end[2]);
        data[i].start = start;
        data[i].end = end;
    }
    return data;
};

Gantt.prototype.getDateRange = function(minDays) {
    var minStart = new Date();
    var maxEnd = new Date();

    for (var i = 0; i < this.data.length; i++) {
        var start = this.data[i].start;
        var end = this.data[i].end;

        if (i == 0) {
            minStart = this.cloneDate(start);
            maxEnd = this.cloneDate(end);
        }
        if (this.compareDate(minStart, start) == 1) {
            minStart = this.cloneDate(start);
        }
        if (this.compareDate(maxEnd, end) == -1) {
            maxEnd = this.cloneDate(end);
        }
    }

    if (this.daysBetween(minStart, maxEnd) < minDays) {
        maxEnd = this.addDays(this.cloneDate(minStart), minDays);
    }

    minStart.setDate(minStart.getDate() - 1);
    return [minStart, maxEnd];
};

Gantt.prototype.daysBetween = function(start, end) {
    if (!start || !end) return 0;
    // Fast path: ms difference (avoid loop over every day)
    var ms = Date.UTC(end.getFullYear(), end.getMonth(), end.getDate()) -
             Date.UTC(start.getFullYear(), start.getMonth(), start.getDate());
    return Math.round(ms / 86400000);
};

Gantt.prototype.isWeekend = function(date) {
    return date.getDay() % 6 == 0;
};

Gantt.prototype.isToday = function(date) {
    var today = new Date();
    return today.toDateString() == date.toDateString();
};

Gantt.prototype.cloneDate = function(date) {
    return new Date(date.getTime());
};

Gantt.prototype.addDays = function(date, value) {
    date.setDate(date.getDate() + value * 1);
    return date;
};

Gantt.prototype.compareDate = function(date1, date2) {
    if (isNaN(date1) || isNaN(date2)) {
        throw new Error(date1 + " - " + date2);
    } else if (date1 instanceof Date && date2 instanceof Date) {
        return (date1 < date2) ? -1 : (date1 > date2) ? 1 : 0;
    } else {
        throw new TypeError(date1 + " - " + date2);
    }
};
