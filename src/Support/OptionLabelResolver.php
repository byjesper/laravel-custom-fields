<?php

namespace ByJesper\LaravelCustomFields\Support;

class OptionLabelResolver
{
    /** @param array<int, array{value: string, label?: array<string, string>|string}> $options */
    public function resolveForDisplay(array $options, mixed $value, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $indexed = collect($options)->keyBy('value');

        if (is_array($value)) {
            return $indexed->only($value)
                ->map(fn (array $option): string => $this->label($option, $locale))
                ->implode(', ');
        }

        $option = $indexed->get($value);

        return $option === null ? $value : $this->label($option, $locale);
    }

    /**
     * @param  array<int, array{value: string, label?: array<string, string>|string}>  $options
     * @return array<string, string>
     */
    public function resolveForOptions(array $options, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return collect($options)
            ->mapWithKeys(fn (array $option): array => [$option['value'] => $this->label($option, $locale)])
            ->all();
    }

    /** @param array{value: string, label?: array<string, string>|string} $option */
    private function label(array $option, string $locale): string
    {
        $label = $option['label'] ?? $option['value'];

        if (is_array($label)) {
            return $label[$locale] ?? reset($label) ?: $option['value'];
        }

        return (string) $label;
    }
}
