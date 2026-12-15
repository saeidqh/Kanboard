<?php global $themeWrikeConfig; ?>

<?php $_title = $this->render('WrikeTheme:layout/header/title', array(
    'project' => isset($project) ? $project : null,
    'task'    => isset($task) ? $task : null,
    'description' => isset($description) ? $description : null,
    'title'   => $title,
)) ?>

<?php
$myBoardUrl = $this->url->href('BoardViewController', 'showMy');
$_top_right_corner = implode('&nbsp;', array(
    $this->render('header/user_notifications'),
    $this->render('header/creation_dropdown'),
    $this->render('header/user_dropdown'),
)) ?>

<?php if (!isset($themeWrikeConfig['backgroundColorHeader'])): ?>
<header>
<?php else: ?>
<header style="background:<?= $themeWrikeConfig['backgroundColorHeader'] ?>">
<?php endif ?>
    <div class="title-container">
        <?= $_title ?>
    </div>
    <div class="board-selector-container kb-board-selector-with-my">
        <?php if (! empty($board_selector)): ?>
            <?= $this->render('header/board_selector', array('board_selector' => $board_selector)) ?>
        <?php endif ?>
        <a class="kb-myboard-btn" href="<?= $myBoardUrl ?>" title="<?= t('My Board — all projects') ?>">
            <i class="fa fa-th-large" aria-hidden="true"></i>
            <span><?= t('My Board') ?></span>
        </a>
    </div>
    <div class="menus-container">
        <a href="#" id="wrike-night-toggle" title="Night mode" class="wrike-night-btn">
            <i class="fa fa-moon-o" aria-hidden="true"></i>
        </a>
        <?= $_top_right_corner ?>
    </div>
</header>
<style>
.kb-board-selector-with-my {
    display: flex !important;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
a.kb-myboard-btn {
    display: inline-flex !important;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 800;
    text-decoration: none !important;
    white-space: nowrap;
    color: #0f172a !important;
    background: linear-gradient(180deg, #fde68a 0%, #f59e0b 100%);
    border: 1px solid #d97706;
    box-shadow: 0 2px 8px rgba(245, 158, 11, 0.35);
    line-height: 1.2;
    transition: transform .12s ease, filter .12s ease;
}
a.kb-myboard-btn:hover {
    filter: brightness(1.06);
    transform: translateY(-1px);
    color: #0f172a !important;
}
a.kb-myboard-btn .fa { color: #92400e; }
</style>
