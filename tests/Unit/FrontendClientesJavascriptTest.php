<?php

it('resolves the person type from the form before synchronizing the contact', function (): void {
    $source = file_get_contents(base_path('resources/js/gestion/comercial/clientes/index.js'));

    expect($source)->toBeString()
        ->and($source)->toContain('const personType = form.dataset.personType || "natural";')
        ->and($source)->toContain('hiddenContactInput.value = personType === "juridica"');
});
