<?php

return [

    /*
    | Si se define, solo ese email (admin) podrá editar tarifas en el panel Admin.
    | Vacío = cualquier usuario con rol administrador puede editarlas.
    */
    'fee_editor_email' => env('FEE_EDITOR_EMAIL'),

];
