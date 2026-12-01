<?php

declare(strict_types=1);

namespace Oro\Bundle\MailChimpBundle\EventListener;

use Oro\Bundle\ConfigBundle\Event\ConfigSettingsImportPreValidateEvent;
use Oro\Bundle\MailChimpBundle\Provider\StaticSegmentSyncModeChoicesProvider;

/**
 * Pre-validate listener that maps a stored static-segment sync mode to the label its choice field
 * accepts on import
 */
class StaticSegmentSyncModeImportPreValidateListener
{
    public function __construct(
        private readonly StaticSegmentSyncModeChoicesProvider $choicesProvider
    ) {
    }

    public function onPreValidate(ConfigSettingsImportPreValidateEvent $event): void
    {
        $value = $event->getValue();
        if (!is_string($value)) {
            return;
        }

        $choices = $this->choicesProvider->getTranslatedChoices();
        if (isset($choices[$value])) {
            $event->setValue($choices[$value]);
        }
    }
}
