<?php

declare(strict_types=1);

namespace App\Enums;

enum FieldType: string
{
    case Text = 'text';
    case Email = 'email';
    case Password = 'password';
    case Number = 'number';
    case Textarea = 'textarea';
    case Wysiwyg = 'wysiwyg';
    case Select = 'select';
    case Checkbox = 'checkbox';
    case Switch = 'switch';
    case Radio = 'radio';
    case CheckboxGroup = 'checkbox-group';
    case Date = 'date';
    case DateTime = 'datetime';
    case Time = 'time';
    case File = 'file';
    case Image = 'image';
    case Custom = 'custom';

    public function component(): string
    {
        return match ($this) {
            self::Text, self::Email, self::Password, self::Number => 'form.input',
            self::Textarea => 'form.textarea',
            self::Wysiwyg => 'form.wysiwyg',
            self::Select => 'form.select',
            self::Checkbox => 'form.checkbox',
            self::Switch => 'form.switch',
            self::Radio => 'form.radio-group',
            self::CheckboxGroup => 'form.checkbox-group',
            self::Date => 'form.date',
            self::DateTime => 'form.datetime',
            self::Time => 'form.time',
            self::File => 'form.file',
            self::Image => 'form.image',
            self::Custom => 'form.input',
        };
    }

    public function inputType(): ?string
    {
        return match ($this) {
            self::Text => 'text',
            self::Email => 'email',
            self::Password => 'password',
            self::Number => 'number',
            default => null,
        };
    }

    public function isFileUpload(): bool
    {
        return $this === self::File || $this === self::Image;
    }
}
