/* Board drag adapter for this project's native Kanboard.BoardDragAndDrop.
 * No request is sent for a Hold entry until the reason has been supplied.
 */
(function () {
    'use strict';
    function boot() {
        if (!window.Kanboard || !Kanboard.BoardDragAndDrop || !window.jQuery) return;
        var proto = Kanboard.BoardDragAndDrop.prototype;
        if (proto._holdV2) return;
        proto._holdV2 = true;
        var original = proto.save;
        function isHold(id) {
            return document.querySelector('.th-hold-column-marker[data-th-hold-column="' + Number(id) + '"]') !== null;
        }
        function restoreCard(taskId, srcColumnId) {
            var card = document.querySelector('div[data-task-id="' + Number(taskId) + '"][data-position]');
            if (!card) return;
            var lane = Number(card.getAttribute('data-swimlane-id'));
            var oldPosition = Number(card.getAttribute('data-position')) || 1;
            var target = document.querySelector('.board-task-list.board-column-expanded[data-column-id="' +
                Number(srcColumnId) + '"][data-swimlane-id="' + lane + '"]');
            if (target) {
                var children = Array.from(target.children).filter(function (el) { return el !== card && el.hasAttribute('data-task-id'); });
                target.insertBefore(card, children[oldPosition - 1] || null);
            }
            card.classList.remove('task-board-saving-state');
            var icon = card.querySelector('.task-board-saving-icon');
            if (icon) icon.style.display = 'none';
        }
        function dialog(callback, cancel) {
            var backdrop = document.createElement('div');
            backdrop.className = 'th2-backdrop';
            backdrop.innerHTML = '<form class="th2-dialog" role="dialog" aria-modal="true" aria-labelledby="th2-title">' +
                '<h2 id="th2-title">Place task on hold</h2>' +
                '<label for="th2-reason">Please enter the reason for putting this task on hold. <span aria-label="required">*</span></label>' +
                '<textarea id="th2-reason" rows="5" maxlength="2000" required placeholder="Hold reason"></textarea>' +
                '<div class="th2-error" role="alert" hidden>Please enter a hold reason.</div>' +
                '<div class="th2-actions"><button type="button" class="th2-cancel">Cancel</button>' +
                '<button type="submit" class="th2-save">Save</button></div></form>';
            document.body.appendChild(backdrop);
            var form = backdrop.querySelector('form'), area = backdrop.querySelector('textarea');
            var cancelBtn = backdrop.querySelector('.th2-cancel'), saveBtn = backdrop.querySelector('.th2-save');
            function close() { backdrop.remove(); }
            function cancelDialog() { close(); cancel(); }
            cancelBtn.addEventListener('click', cancelDialog);
            backdrop.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') { e.preventDefault(); cancelDialog(); }
                if (e.key === 'Tab') {
                    if (!e.shiftKey && document.activeElement === saveBtn) { e.preventDefault(); area.focus(); }
                    if (e.shiftKey && document.activeElement === area) { e.preventDefault(); saveBtn.focus(); }
                }
            });
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var reason = area.value.trim();
                if (!reason) { backdrop.querySelector('.th2-error').hidden = false; area.focus(); return; }
                close(); callback(reason);
            });
            area.focus();
        }
        proto.save = function (taskId, srcColumnId, dstColumnId, position, swimlaneId) {
            var self = this;
            var fromHold = isHold(srcColumnId), toHold = isHold(dstColumnId);
            if (fromHold === toHold) return original.apply(self, arguments);
            // The sortable has already moved the DOM card. Restore it before asking
            // for a reason, and keep the board's auto-refresh paused during the modal.
            restoreCard(taskId, srcColumnId);
            self.savingInProgress = true;
            function reset() { self.savingInProgress = false; self.app.hideLoadingIcon(); }
            function save(reason) {
                self.app.showLoadingIcon();
                jQuery.ajax({
                    cache: false, url: jQuery('#board').data('save-url'), contentType: 'application/json',
                    type: 'POST', processData: false,
                    data: JSON.stringify({ task_id: taskId, src_column_id: srcColumnId, dst_column_id: dstColumnId,
                        swimlane_id: swimlaneId, position: position, hold_reason: reason }),
                    success: function(data, status, xhr) {
                        if (xhr.status === 201 && typeof data === 'string' && data.indexOf('board-container') !== -1) {
                            self.refresh(data); reset();
                        } else {
                            reset(); window.alert('The move could not be confirmed. The board will be refreshed.');
                            window.location.reload();
                        }
                    },
                    error: function() {
                        reset(); window.alert('Unable to move task. Check its status, permissions, and hold reason.');
                        window.location.reload();
                    }
                });
            }
            if (toHold) dialog(save, reset);
            else save('');
        };
    }
    // Native bundle defines the prototype before its DOM-ready handler.
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
}());
