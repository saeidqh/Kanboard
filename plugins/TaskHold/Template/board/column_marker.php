<?php if (isset($column['title']) && strcasecmp(trim($column['title']), 'Hold') === 0): ?>
<span class="th-hold-column-marker" data-th-hold-column="<?= (int) $column['id'] ?>" hidden></span>
<?php endif ?>
