<?php
$action = $this->url->href('TaskForwardController', 'returnTransfer', array(
    'plugin' => 'TaskForward',
    'task_id' => $task['id'],
    'project_id' => $task['project_id'],
));
?>
<div class="tf-return-modal">
    <div class="tf-return-modal__icon"><i class="fa fa-undo"></i></div>
    <h3 class="tf-return-modal__title"><?= t('Confirm return') ?></h3>
    <p class="tf-return-modal__text">
        <?= t('Are you sure you want to return this task to the previous holder?') ?>
    </p>
    <p class="tf-return-modal__meta">
        <span class="tf-return-modal__badge">#<?= (int) $task['id'] ?></span>
        <?= $this->text->e($task['title'] ?? '') ?>
    </p>
    <form method="post" action="<?= $action ?>" class="tf-return-modal__actions">
        <?= $this->form->csrf() ?>
        <button type="submit" class="tf-return-modal__yes">
            <i class="fa fa-check"></i> <?= t('Yes, return') ?>
        </button>
        <a href="#" class="tf-return-modal__no js-modal-close">
            <?= t('No, cancel') ?>
        </a>
    </form>
</div>
<style>
.tf-return-modal { text-align: center; padding: 8px 6px 4px; max-width: 420px; margin: 0 auto; }
.tf-return-modal__icon {
  width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 50%;
  background: linear-gradient(135deg, #fbbf24, #d97706);
  color: #fff; display: flex; align-items: center; justify-content: center;
  font-size: 22px; box-shadow: 0 8px 20px rgba(217,119,6,.35);
}
.tf-return-modal__title { margin: 0 0 10px; font-size: 18px; color: #0f172a; font-weight: 700; }
.tf-return-modal__text { margin: 0 0 12px; color: #475569; font-size: 14px; line-height: 1.5; }
.tf-return-modal__meta {
  margin: 0 0 20px; color: #64748b; font-size: 13px; line-height: 1.4;
  background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px;
  text-align: left;
}
.tf-return-modal__badge {
  display: inline-block; background: #fff7ed; color: #c2410c; border: 1px solid #fdba74;
  border-radius: 6px; padding: 1px 8px; font-weight: 700; font-size: 12px; margin-right: 6px;
}
.tf-return-modal__actions {
  display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; align-items: center;
}
.tf-return-modal__yes {
  background: linear-gradient(135deg, #f59e0b, #d97706) !important;
  color: #fff !important; border: none !important; border-radius: 10px !important;
  padding: 10px 18px !important; font-weight: 700 !important; font-size: 13px !important;
  cursor: pointer; box-shadow: 0 6px 16px rgba(217,119,6,.35);
}
.tf-return-modal__yes:hover { filter: brightness(1.05); }
.tf-return-modal__no {
  display: inline-flex; align-items: center; padding: 10px 16px; border-radius: 10px;
  border: 1px solid #cbd5e1; color: #334155 !important; text-decoration: none !important;
  font-weight: 600; font-size: 13px; background: #fff;
}
.tf-return-modal__no:hover { background: #f8fafc; }
</style>
<script>
(function(){
  document.querySelectorAll('.tf-return-modal .js-modal-close').forEach(function(a){
    a.addEventListener('click', function(e){
      e.preventDefault();
      if (window.KB && KB.modal && typeof KB.modal.close === 'function') {
        KB.modal.close();
      } else if (window.jQuery) {
        jQuery('#modal-overlay, .modal-overlay').click();
        jQuery('#modal-box, .modal-box').remove();
      }
    });
  });
})();
</script>
