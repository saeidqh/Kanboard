<?php
$isHold = false;
try {
    if (!empty($column['title'])) {
        $plugin = new \Kanboard\Plugin\TaskHold\Plugin($this->container);
        $isHold = $plugin->isHoldColumn($column);
    }
} catch (Exception $e) {
    $t = mb_strtolower(trim(isset($column['title']) ? $column['title'] : ''));
    $isHold = (strpos($t, 'hold') !== false || strpos($t, 'هولد') !== false);
}
if ($isHold): ?>
<span class="th-hold-column-marker" data-th-hold-column="1" data-column-id="<?= (int)$column['id'] ?>" style="display:none"></span>
<?php endif ?>
