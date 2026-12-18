<div class="req-fullpage-wrap">
    <?= $this->render('RequestPlugin:request/edit', array(
        'request' => $request, 'values' => $values, 'errors' => $errors,
        'type_label' => $type_label, 'categories' => $categories, 'priorities' => $priorities,
        'document_options' => $document_options ?? array(), 'impact_dimensions' => $impact_dimensions ?? array(),
        'impact_levels' => $impact_levels ?? array(), 'impact_selected' => $impact_selected ?? array(),
        'attachments' => $attachments ?? array(),
    )) ?>
</div>
