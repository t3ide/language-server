<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Service;

/**
 * Tracks and controls registered background services by name.
 */
final class ServiceManager
{
    /**
     * @var array<string, ServiceInterface>
     */
    private array $services = [];

    public function __construct(ServiceInterface ...$services)
    {
        foreach ($services as $service) {
            $this->services[$service->name()] = $service;
        }
    }

    public function start(string $name): void
    {
        $this->get($name)->start();
    }

    public function stop(string $name): void
    {
        $this->get($name)->stop();
    }

    /**
     * @return list<string>
     */
    public function runningServices(): array
    {
        $running = [];
        foreach ($this->services as $name => $service) {
            if ($service->isRunning()) {
                $running[] = $name;
            }
        }

        return $running;
    }

    /**
     * @return list<string>
     */
    public function allServices(): array
    {
        return array_keys($this->services);
    }

    private function get(string $name): ServiceInterface
    {
        $service = $this->services[$name] ?? null;
        if (!$service instanceof ServiceInterface) {
            throw new \RuntimeException(sprintf('Unknown service "%s"', $name));
        }

        return $service;
    }
}
