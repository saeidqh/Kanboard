/*
 * Content-level bilingual direction manager for Kanboard.
 * Do not change body/html direction, stored strings, or UI structure.
 */
(function () {
    'use strict';
    var contentSelector = [
        '[data-bidi-content]', '.bidi-content', '#task-summary > h2',
        '.task-board-title', '.table-list-title', '.task-list-title',
        '.task-title', '.subtask-title', '.sc-title-text',
        '.activity-task-title', '.req-card-title', '.request-title',
        '.request-description', '.req-comment-body', '.req-timeline-note',
        '.req-show-main .markdown', '.page-header h2:has(> .req-ref)',
        '.comment-content .markdown', '.th3-reason', '.th-desc',
        '.chat-message-body', '.tf-note-text',
        '.markdown', '.markdown p', '.markdown li', '.markdown blockquote',
        '.markdown h1', '.markdown h2', '.markdown h3', '.markdown h4',
        '.markdown h5', '.markdown h6', '.markdown td', '.markdown th',
        '.markdown figcaption', '.dod-title', '.dod-text'
    ].join(',');
    var editorSelector = 'input:not([type]),input[type="text"],textarea,[contenteditable="true"],[contenteditable="plaintext-only"],[contenteditable=""]';
    var candidateSelector = contentSelector + ',' + editorSelector;
    var forbiddenScope = '[data-bidi-skip],pre,code,kbd,samp,script,style,svg,.CodeMirror,.cm-editor,.ace_editor,.monaco-editor,[role="menu"],select,option';
    var technicalControl = '.form-date,.form-datetime,.form-time,.persian-datepicker,.datepicker,.date-picker,[inputmode="numeric"],[inputmode="decimal"],[inputmode="tel"],[inputmode="email"],[inputmode="url"]';
    var technicalName = /(^|[\[_.-])(username|user_id|login|password|passphrase|token|secret|api_key|url|uri|email|telephone|phone|mobile|reference|external_reference|identifier|code|date|datetime|time|timestamp|search|filter|query|isbn|ip|host|port|path|filename|timezone|color|number|budget|quantity|position|config|json|sql|ssh_key|key|hash)(?=$|[\]_.-])/i;
    var naturalName = /(^|[\[_.-])(name|title|description|subject|comment|note|reason|summary|message|text|label|content|details|justification|solution|instruction|instructions|system|area|body|remarks)(?=$|[\]_.-])/i;
    var rtlLetter = /[\p{Script_Extensions=Arabic}\p{Script_Extensions=Hebrew}\p{Script_Extensions=Syriac}\p{Script_Extensions=Thaana}\p{Script_Extensions=Nko}]/u;
    var isLetter = /\p{Letter}/u;
    // Ignore digits, neutral punctuation and marks before the first strong letter.
    function directionOf(value) {
        for (var ch of String(value || '')) {
            if (isLetter.test(ch)) return rtlLetter.test(ch) ? 'rtl' : 'ltr';
        }
        return 'ltr';
    }
    function isExcluded(el) {
        return !el || !el.matches || !!el.closest(forbiddenScope);
    }
    function isEditor(el) {
        return el.matches(editorSelector);
    }
    function isNaturalEditor(el) {
        if (isExcluded(el) || el.matches(technicalControl)) return false;
        var name = (el.getAttribute('name') || '') + '.' + (el.id || '');
        if (technicalName.test(name)) return false;
        if (el.matches('textarea,[contenteditable]') || el.hasAttribute('data-bidi-content')) return true;
        return naturalName.test(name);
    }
    function setFixed(el) {
        if (!el.hasAttribute('data-cbidi-fixed')) el.setAttribute('data-cbidi-fixed','1');
        if (el.dir !== 'ltr') el.dir='ltr';
    }
    function contentText(el) {
        // Exclude metadata/control labels when deciding the direction of the title.
        var ignore = '[data-cbidi-fixed],.req-ref,.req-badge,.fa,button,pre,code,kbd,samp,svg,script,style,[data-bidi-skip]';
        var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, {
            acceptNode: function (n) {
                var parent = n.parentElement;
                if (!parent || parent.closest(ignore)) return NodeFilter.FILTER_REJECT;
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        var ret='', n;
        while ((n=walker.nextNode())) ret += n.nodeValue;
        return ret;
    }
    function mark(el) {
        if (isExcluded(el) || el.hasAttribute('data-cbidi-fixed')) return;
        var editor = isEditor(el);
        // Respect technical inputs and never change password/URL/date/email controls.
        if (editor && !isNaturalEditor(el)) return;
        if (!editor && !el.matches(contentSelector)) return;
        if (!editor && el.matches('.page-header h2:has(> .req-ref)')) {
            el.querySelectorAll('.req-ref,.req-badge').forEach(setFixed);
        }
        var value = editor && el.matches('input,textarea') ? el.value : contentText(el);
        var dir = directionOf(value);
        if (el.getAttribute('data-cbidi-dir') !== dir) el.setAttribute('data-cbidi-dir',dir);
        if (el.getAttribute('dir') !== dir) el.setAttribute('dir',dir);
        var type = editor ? 'editor' : (el.matches('span,a,bdi') ? 'inline' : 'block');
        if (el.getAttribute('data-cbidi-kind') !== type) el.setAttribute('data-cbidi-kind',type);
    }
    function scan(root) {
        if (!root || root.nodeType !== 1 || isExcluded(root)) return;
        if (root.matches(candidateSelector)) mark(root);
        root.querySelectorAll(candidateSelector).forEach(mark);
    }
    function boot() {
        scan(document.body);
        var pending = new Set(), frame = 0;
        function enqueue(el) {
            if (!el || el.nodeType !== 1 || isExcluded(el)) return;
            pending.add(el);
            var parent = el.closest(contentSelector);
            if (parent) pending.add(parent);
            if (!frame) frame=requestAnimationFrame(function(){
                frame=0;
                var list=Array.from(pending);
                pending.clear();
                list.forEach(function(root){
                    if (root.isConnected && !list.some(function(other){return other !== root && other.contains(root);})) scan(root);
                });
            });
        }
        // Value changes in native fields are not MutationObserver characterData events.
        function changed(e) {
            if (e.target && e.target.matches && e.target.matches(editorSelector)) mark(e.target);
            else if (e.target && e.target.closest) {
                var editor=e.target.closest('[contenteditable="true"],[contenteditable="plaintext-only"],[contenteditable=""]');
                if (editor) mark(editor);
            }
        }
        ['input','change','focusin','compositionend'].forEach(function(event) {
            document.addEventListener(event,changed,true);
        });
        // AJAX board refreshes, dialog forms, request comments and dynamic content.
        new MutationObserver(function(records) {
            records.forEach(function(r) {
                if (r.type === 'characterData') { enqueue(r.target.parentElement); return; }
                r.addedNodes.forEach(function(n) {
                    if (n.nodeType===1) enqueue(n);
                    else if (n.nodeType===3) enqueue(n.parentElement);
                });
                if (r.removedNodes.length && r.target.nodeType===1) {
                    var existing=r.target.closest(contentSelector);
                    if (existing) enqueue(existing);
                }
            });
        }).observe(document.body,{subtree:true,childList:true,characterData:true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',boot);
    else boot();
}());
