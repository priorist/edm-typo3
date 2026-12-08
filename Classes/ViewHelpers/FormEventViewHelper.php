<?php

declare(strict_types=1);

namespace Priorist\EdmTypo3\ViewHelpers;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Reduces an EDM event to the fields edm-registration-form reads. Full records contain personal data
 * (lecturers, contact persons, internal custom fields) and must not end up in the page source.
 *
 * Usage: <f:format.json>{event -> edm:formEvent()}</f:format.json>
 */
final class FormEventViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function initializeArguments(): void
    {
        $this->registerArgument('event', 'array', 'EDM event', false);
    }

    public function render(): array
    {
        $event = $this->arguments['event'] ?? $this->renderChildren();

        return is_array($event) ? self::reduce($event) : [];
    }

    public static function reduce(array $event): array
    {
        $formEvent = self::pick($event, ['id', 'format', 'first_day', 'last_day', 'is_bookable', 'registration_begin', 'registration_deadline', 'online_invite_text', 'tags']);
        $formEvent['dates'] = self::pickEach($event['dates'] ?? [], ['start_datetime', 'end_datetime']);
        $formEvent['prices'] = self::pickEach($event['prices'] ?? [], ['id', 'amount', 'price_type_name', 'valid_from', 'valid_until']);

        $formEvent['location'] = self::pick($event['location'] ?? null, ['name', 'address']);
        if (isset($formEvent['location']['address'])) {
            $formEvent['location']['address'] = self::pick($formEvent['location']['address'], ['address_line_1', 'postcode', 'city']);
        }

        $formEvent['event_base'] = self::pick($event['event_base'] ?? null, ['id', 'name', 'slug', 'summary', 'event_type', 'event_type_name', 'contexts', 'categories', 'files']);
        if (isset($formEvent['event_base']['files'])) {
            $formEvent['event_base']['files'] = self::pickEach($formEvent['event_base']['files'], ['tags', 'url', 'original_filename']);
        }

        return $formEvent;
    }

    /**
     * Keeps the given keys of an expanded record; unexpanded values (IDs) pass through.
     */
    public static function pick(mixed $item, array $keys): mixed
    {
        return is_array($item) ? array_intersect_key($item, array_flip($keys)) : $item;
    }

    public static function pickEach(?array $items, array $keys): array
    {
        return array_values(array_map(fn ($item) => self::pick($item, $keys), $items ?? []));
    }
}
