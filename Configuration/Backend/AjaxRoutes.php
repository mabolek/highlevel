<?php

return [
    'highlevel_button_find' => [
        'path' => '/highlevel/button/find',
        'methods' => ['POST'],
        'target' => \Mabolek\Highlevel\Integration\Button\ButtonController::class . '::findRecords',
    ],
    'highlevel_button_run' => [
        'path' => '/highlevel/button/run',
        'methods' => ['POST'],
        'target' => \Mabolek\Highlevel\Integration\Button\ButtonController::class . '::run',
    ],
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
