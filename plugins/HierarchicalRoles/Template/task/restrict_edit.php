<?php
/**
 * Hide Edit when user is neither creator nor Virtual.
 * Server-side: HierarchicalProjectRoleHelper::canUpdateTask + modification:prepare
 */
$can = true;
try {
    $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
    $can = $h->canEditTaskContent($task);
} catch (Exception $e) {
    $can = true;
}
if ($can) {
    return;
}
?>
<style>
/* Hide edit entry points when not allowed */
a[href*="TaskModificationController"][href*="edit"],
a[href*="TaskModification"][href*="edit"],
.sidebar a[href*="modification"],
.sidebar a[href*="TaskModification"] {
  display: none !important;
}
</style>
<script>
(function(){
  function hide(){
    var nodes=document.querySelectorAll('a');
    for(var i=0;i<nodes.length;i++){
      var a=nodes[i];
      var href=(a.getAttribute('href')||'').toLowerCase();
      var txt=(a.textContent||'').toLowerCase().trim();
      if(href.indexOf('taskmodification')!==-1 || href.indexOf('action=edit')!==-1 && href.indexOf('task')!==-1 ||
         txt==='edit the task' || txt==='edit task' || txt.indexOf('edit the task')!==-1){
        var li=a.closest('li');
        if(li) li.style.display='none';
        else a.style.display='none';
      }
    }
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',hide);
  else hide();
  setTimeout(hide,200);
  setTimeout(hide,800);
})();
</script>
