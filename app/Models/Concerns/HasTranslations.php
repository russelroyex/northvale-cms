<?php

namespace App\Models\Concerns;

use App\Support\I18n\Locale;

/**
 * Translatable attributes. English stays in the normal columns; other languages live in the
 * "translations" JSON column ({"ar": {"title": "…"}}). While the site renders in Arabic, reading a
 * translatable attribute returns its Arabic value when one exists, so every derived value (titles split
 * into lines, bylines, cards bound to modules…) follows automatically. The admin always works in English.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
    }

    public function translatableFields(): array
    {
        return $this->translatable ?? [];
    }

    public function getAttributeValue($key)
    {
        $value = parent::getAttributeValue($key);
        if ($key !== 'translations' && in_array($key, $this->translatable ?? [], true) && ($lang = Locale::current()) !== Locale::DEFAULT) {
            $t = $this->translation($key, $lang);
            if ($t !== null && $t !== '' && $t !== []) {
                return $t;
            }
        }
        return $value;
    }

    public function translation(string $field, string $lang = 'ar')
    {
        $all = parent::getAttributeValue('translations') ?? [];
        return $all[$lang][$field] ?? null;
    }

    /** Merge translated values for one language (empty values remove the translation). */
    public function setTranslations(string $lang, array $values): static
    {
        $all = parent::getAttributeValue('translations') ?? [];
        foreach ($values as $field => $v) {
            if (!in_array($field, $this->translatable ?? [], true)) {
                continue;
            }
            if ($v === null || $v === '' || $v === []) {
                unset($all[$lang][$field]);
            } else {
                $all[$lang][$field] = $v;
            }
        }
        if (isset($all[$lang]) && !$all[$lang]) {
            unset($all[$lang]);
        }
        $this->translations = $all ?: null;
        return $this;
    }
}
