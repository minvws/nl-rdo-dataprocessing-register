<?php

declare(strict_types=1);

return [
    'model_singular' => 'Verwerker',
    'model_plural' => 'Verwerkers',
    'table_empty_heading' => 'Geen verwerkers',

    'name' => 'Naam organisatie',
    'email' => 'E-mailadres',
    'phone' => 'Telefoonnummer',
    'use_similar_name' => 'Er bestaan al verwerkers die hierop lijken. Kies een van de onderstaande in plaats van een nieuwe aan te maken:',
    'similar_names' => 'Er bestaan al verwerkers die hierop lijken: :names. Kies bij voorkeur een bestaande.',

    'measures' => 'Maatregelen',
    'measures_implemented' => 'Vastgesteld beveiligingsbeleid dat ook is geïmplementeerd',

    'other_measures' => 'Overige maatregelen',
    'outside_eu_protection_level_description' => 'Toelichting bescherming',
    'measures_description' => 'Toelichting maatregelen',
    'security_access_options' => [
        'Personeel dat onder leiding van de verantwoordelijke staat',
        'Personeel dat onder leiding van de verwerker staat',
        'Derden',
    ],
    'security_options' => [
        'Nee',
        'Ja, via een eigen netwerk',
        'Ja, via een publiek netwerk',
    ],
];
