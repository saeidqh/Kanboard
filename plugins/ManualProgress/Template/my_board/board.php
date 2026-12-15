<section id="main" class="mp-myboard-main">
    <div class="project-header mp-myboard-project-header">
        <div class="dropdown-component">
            <h1 style="margin:0;font-size:18px;display:inline-flex;align-items:center;gap:8px;">
                <i class="fa fa-th-large"></i>
                <?= t('My Board') ?>
                <small style="font-weight:500;color:#64748b;font-size:13px;">
                    <?= t('All projects — tasks you own, created, or forwarded') ?>
                </small>
            </h1>
        </div>
        <div class="views-switcher-component">
            <ul class="views">
                <li class="active">
                    <span class="view-board"><i class="fa fa-th"></i> <?= t('Board') ?></span>
                </li>
            </ul>
        </div>
    </div>

    <?= $this->render('board/table_container', array(
        'project' => $project,
        'swimlanes' => $swimlanes,
        'board_private_refresh_interval' => $board_private_refresh_interval,
        'board_highlight_period' => $board_highlight_period,
        'not_editable' => true,
    )) ?>
</section>
