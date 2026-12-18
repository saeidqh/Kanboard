<?php $routeParams = array('plugin' => 'RequestPlugin', $id_field => (int) $item_id); ?>
<div class="req-confirm-action">
    <a class="req-trash-link" href="<?= $this->url->href('RequestController', $confirm_action, $routeParams) ?>"
       data-req-confirm="<?= $this->text->e($confirm_message) ?>" title="<?= $this->text->e($delete_label) ?>"
       aria-label="<?= $this->text->e($delete_label) ?>"><i class="fa fa-trash-o" aria-hidden="true"></i></a>
    <form method="post" hidden action="<?= $this->url->href('RequestController', $delete_action, $routeParams) ?>">
        <?= $this->form->csrf() ?>
    </form>
</div>
