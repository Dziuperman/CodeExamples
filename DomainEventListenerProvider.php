<?php

declare(strict_types=1);

namespace App\Infrastructure\Adapter\Application\EventSystem;

use App\Application\EventSystem\EventListener;
use App\Application\EventSystem\Exception\Provider\CouldNotProvideListeners;
use App\Domain\Entity\Event;
use Assert\Assertion;
use Psr\EventDispatcher\ListenerProviderInterface;
use Throwable;

/**
 * Провайдер слушателей, работающий со списком слушателей из конфигурации и отдающий объекты из контейнера.
 */
final class DomainEventListenerProvider implements ListenerProviderInterface
{
    /**
     * Создаёт объект провайдера.
     *
     * @param array<string, list<object>> $listenersByEvent массив слушателей, сгруппированных по событиям
     */
    public function __construct(
        private readonly array $listenersByEvent,
    ) {
    }

    /**
     * Генерирует слушателей события.
     *
     * @param Event|object $event событие
     *
     * @throws CouldNotProvideListeners если не удалось получить слушателя
     *
     * @return iterable<EventListener>
     */
    public function getListenersForEvent(object $event): iterable
    {
        Assertion::isInstanceOf($event, Event::class);
        $eventClass = get_class($event);

        try {
            Assertion::keyExists(
                $this->listenersByEvent,
                $eventClass,
                sprintf('У события %s нет слушателей', $event->getEventName()),
            );

            foreach ($this->listenersByEvent[$eventClass] as $listener) {
                if (!is_a($listener, EventListener::class, true)) {
                    throw new CouldNotProvideListeners('Неподдерживаемый класс слушателя.');
                }
                yield $listener;
            }
        } catch (Throwable $e) {
            throw new CouldNotProvideListeners(sprintf('Не удалось получить слушателей события %s.', $eventClass), 0, $e);
        }
    }
}
