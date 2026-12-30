<?php

return [
    'highlevel_field_button' => [
        'path' => '/highlevel/field-button',
        'methods' => ['POST'],
        'target' => \Mabolek\Highlevel\Integration\FieldButton\FieldButtonController::class,
    ],
    'highlevel_field_information' => [
        'path' => '/highlevel/field-information',
        'methods' => ['POST'],
        'target' => \Mabolek\Highlevel\Integration\FieldInformation\FieldInformationController::class,
    ],
];
