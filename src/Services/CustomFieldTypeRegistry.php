<?php

namespace ByJesper\LaravelCustomFields\Services;

use InvalidArgumentException;
use ByJesper\LaravelCustomFields\Contracts\CustomFieldTypeHandler;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;

class CustomFieldTypeRegistry
{
    /**
     * @param  array<string, CustomFieldTypeHandler>  $handlers
     * @param  array<string, string>  $aliases
     */
    public function __construct(
        protected array $handlers = [],
        protected array $aliases = [],
    ) {}

    public static function fromConfig(): self
    {
        $registry = new self(aliases: config('custom-fields.types.aliases', []));

        foreach (config('custom-fields.types.handlers', []) as $handlerClass) {
            $registry->register(app($handlerClass));
        }

        return $registry;
    }

    public function register(CustomFieldTypeHandler $handler): void
    {
        $this->handlers[$handler->getName()] = $handler;
    }

    public function get(string $type): CustomFieldTypeHandler
    {
        $type = $this->normalize($type);

        if (! isset($this->handlers[$type])) {
            throw new InvalidArgumentException("Unknown custom field type: {$type}");
        }

        return $this->handlers[$type];
    }

    public function normalize(string $type): string
    {
        return $this->aliases[$type] ?? $type;
    }

    public function has(string $type): bool
    {
        return isset($this->handlers[$this->normalize($type)]);
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return array_map(
            fn (CustomFieldTypeHandler $handler): string => $handler->getLabel(),
            $this->handlers,
        );
    }

    public function getIndexColumn(string $type, ?CustomFieldDefinition $definition = null): string
    {
        if ($definition === null) {
            $definition = new (config('custom-fields.models.definition'))(['field_type' => $type]);

            if (! $definition instanceof CustomFieldDefinition) {
                throw new InvalidArgumentException('Configured definition model must extend '.CustomFieldDefinition::class);
            }
        }

        return $this->get($type)->getIndexColumn($definition);
    }
}
