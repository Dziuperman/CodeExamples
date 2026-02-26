<?php

declare(strict_types=1);

namespace App\Application\EventSystem;

use App\Application\EventSystem\Exception\Dispatcher\UnsupportedListener;
use App\Application\EventSystem\Exception\Listener\UnsupportedEvent;
use App\Application\EventSystem\FailedEvent\Unhandled\UnhandledEvent;
use App\Application\EventSystem\FailedEvent\Unhandled\UnhandledEventRepository;
use App\Domain\Entity\Event;
use DateTimeImmutable;
use Exception;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final class EventDispatcher implements DomainEventDispatcherInterface
{
    /**
     * @param ListenerProviderInterface $provider                 провайдер слушателей для событий
     * @param UnhandledEventRepository  $unhandledEventRepository репозиторий необработанных событий
     * @param LoggerInterface           $logger                   служба журналирования
     */
    public function __construct(
        private readonly ListenerProviderInterface $provider,
        private readonly UnhandledEventRepository $unhandledEventRepository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function dispatch(object $event): object
    {
        if (!$event instanceof Event) {
            throw new UnsupportedEvent(sprintf('Неподдерживаемый класс события %s.', get_class($event)));
        }

        foreach ($this->provider->getListenersForEvent($event) as $listener) {
            if (!$listener instanceof EventListener) {
                throw new UnsupportedListener(sprintf('Неподдерживаемый класс слушателя %s.', get_class($listener)));
            }

            try {
                $listener->handle($event, $this);
            } catch (Throwable $e) {
                $this->handleError($e, $event, $listener);
            }
        }

        return $event;
    }

    /**
     * Обрабатывает пойманное исключение.
     *
     * @param Throwable     $e        исключение
     * @param Event         $event    событие
     * @param EventListener $listener слушатель
     */
    private function handleError(Throwable $e, Event $event, EventListener $listener): void
    {
        $this->logger->error(
            sprintf('Ошибка при обработке события %s.', $event->getEventName()),
            ['exception' => $e, 'event' => $event],
        );

        try {
            $unhandledEvent = new UnhandledEvent(
                new DateTimeImmutable(),
                $event,
                get_class($listener),
                $e->getMessage(),
            );

            $this->unhandledEventRepository->save($unhandledEvent);
        } catch (Exception $e) {
            $this->logger->error(
                sprintf('Не удалось сохранить необработанное событие %s.', $event->getEventName()),
                ['exception' => $e],
            );
        }
    }
}