<?php

namespace RatoGuras\MediaLibrary\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class MediaPicker extends Component
{
    public string $modalId;
    public string $title;
    public bool $allowMultiple;
    public bool $allowUpload;
    public bool $allowView;
    public string $acceptedTypes;
    public string $maxFileSize;
    public ?string $onSelect;
    public ?string $triggerSelector;
    public ?string $inputTarget;
    public ?string $collection;
    public ?string $directory;

    public function __construct(
        ?string $modalId = null,
        string $title = 'Select or Upload Media',
        bool $allowMultiple = false,
        bool $allowUpload = true,
        bool $allowView = true,
        string $acceptedTypes = 'image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt',
        string $maxFileSize = '20MB',
        ?string $onSelect = null,
        ?string $triggerSelector = null,
        ?string $inputTarget = null,
        ?string $collection = null,
        ?string $directory = null,
    ) {
        $this->modalId = $modalId ?: 'media-picker-' . uniqid();
        $this->title = $title;
        $this->allowMultiple = $allowMultiple;
        $this->allowUpload = $allowUpload;
        $this->allowView = $allowView;
        $this->acceptedTypes = $acceptedTypes;
        $this->maxFileSize = $maxFileSize;
        $this->onSelect = $onSelect;
        $this->triggerSelector = $triggerSelector;
        $this->inputTarget = $inputTarget;
        $this->collection = $collection;
        $this->directory = $directory;
    }

    public function render(): View|Closure|string
    {
        return view('media-library::components.media-picker');
    }
}
