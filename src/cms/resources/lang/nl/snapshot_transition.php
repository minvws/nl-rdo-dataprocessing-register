<?php

declare(strict_types=1);

return [
    'model_singular' => 'Versie Statuswijziging',
    'model_plural' => 'Versie Statuswijzigingen',

    'creator' => 'Aangemaakt door',
    'table_empty_heading' => 'Nog geen statuswijzigingen',

    'establish' => [
        'related_snapshot_sources_not_approved' => '{1} Er is 1 gekoppeld onderdeel zonder vastgestelde versie. Stel dat eerst vast.|[2,*] Er zijn :count gekoppelde onderdelen zonder vastgestelde versie. Stel die eerst vast.',
        'approvals_incomplete' => 'Nog niet alle mandaathouders hebben akkoord gegeven (:approved van :total).',
        'approvals_missing' => 'Er zijn geen mandaathouders uitgenodigd.',
    ],
];
