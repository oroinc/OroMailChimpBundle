<?php

declare(strict_types=1);

namespace Oro\Bundle\MailChimpBundle\Tests\Unit\EventListener;

use Oro\Bundle\ConfigBundle\Config\ConfigKey;
use Oro\Bundle\ConfigBundle\Event\ConfigSettingsImportPreValidateEvent;
use Oro\Bundle\MailChimpBundle\EventListener\StaticSegmentSyncModeImportPreValidateListener;
use Oro\Bundle\MailChimpBundle\Provider\StaticSegmentSyncModeChoicesProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class StaticSegmentSyncModeImportPreValidateListenerTest extends TestCase
{
    private const ON_UPDATE_LABEL = 'Sync on update';
    private const SCHEDULED_LABEL = 'Sync by cron (0 0 * * *)';

    private StaticSegmentSyncModeChoicesProvider&MockObject $choicesProvider;

    private StaticSegmentSyncModeImportPreValidateListener $listener;

    #[\Override]
    protected function setUp(): void
    {
        $this->choicesProvider = $this->createMock(StaticSegmentSyncModeChoicesProvider::class);
        $this->choicesProvider->method('getTranslatedChoices')
            ->willReturn([
                'on_update' => self::ON_UPDATE_LABEL,
                'scheduled' => self::SCHEDULED_LABEL,
            ]);

        $this->listener = new StaticSegmentSyncModeImportPreValidateListener($this->choicesProvider);
    }

    /**
     * The shipped default is the mode, which the field does not accept, so this is the case the listener
     * exists for.
     *
     * @dataProvider modeProvider
     */
    public function testAStoredModeBecomesTheLabelTheFieldAccepts(string $mode, string $expected): void
    {
        $event = $this->event($mode);

        $this->listener->onPreValidate($event);

        self::assertSame($expected, $event->getValue());
    }

    public function modeProvider(): array
    {
        return [
            'on update' => ['on_update', self::ON_UPDATE_LABEL],
            'scheduled' => ['scheduled', self::SCHEDULED_LABEL],
        ];
    }

    /**
     * What the back office stores is already a label, so it needs no conversion and the field accepts it.
     */
    public function testALabelIsLeftUntouched(): void
    {
        $event = $this->event(self::SCHEDULED_LABEL);

        $this->listener->onPreValidate($event);

        self::assertSame(self::SCHEDULED_LABEL, $event->getValue());
    }

    /**
     * Anything that names no mode is left for the field to refuse, rather than this passing something the
     * field happens to accept.
     */
    public function testAValueNamingNoModeIsLeftForTheFieldToRefuse(): void
    {
        $event = $this->event('nonsense');

        $this->listener->onPreValidate($event);

        self::assertSame('nonsense', $event->getValue());
    }

    public function testANonStringValueIsLeftAlone(): void
    {
        $event = $this->event(['on_update']);

        $this->listener->onPreValidate($event);

        self::assertSame(['on_update'], $event->getValue());
    }

    private function event(mixed $value): ConfigSettingsImportPreValidateEvent
    {
        return new ConfigSettingsImportPreValidateEvent(
            ConfigKey::fromSectionAndName('oro_mailchimp', 'static_segment_sync_mode'),
            $value
        );
    }
}
