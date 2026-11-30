<?php

declare(strict_types=1);

/**
 * The docs site's importmap: third-party libraries as jsDelivr's ESM builds, pinned to the versions
 * the demo pins, and the two Composer-served modules from their copies under `/sylament/`.
 */
return [
    '@hotwired/stimulus' => 'https://cdn.jsdelivr.net/npm/@hotwired/stimulus@3.2.2/+esm',
    '@symfony/ux-live-component' => '/sylament/vendor/live_controller.js',
    '@sylament/support' => '/sylament/support/utils/index.js',
    '@floating-ui/dom' => 'https://cdn.jsdelivr.net/npm/@floating-ui/dom@1.8.0/+esm',
    '@floating-ui/core' => 'https://cdn.jsdelivr.net/npm/@floating-ui/core@1.8.0/+esm',
    '@floating-ui/utils' => 'https://cdn.jsdelivr.net/npm/@floating-ui/utils@0.2.12/+esm',
    '@floating-ui/utils/dom' => 'https://cdn.jsdelivr.net/npm/@floating-ui/utils@0.2.12/dom/+esm',
    'cropperjs' => 'https://cdn.jsdelivr.net/npm/cropperjs@1.7.0/+esm',
    'filepond' => 'https://cdn.jsdelivr.net/npm/filepond@4.32.15/+esm',
    'filepond-plugin-file-validate-size' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-file-validate-size@2.2.8/+esm',
    'filepond-plugin-file-validate-type' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-file-validate-type@1.2.9/+esm',
    'filepond-plugin-image-crop' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-image-crop@2.0.6/+esm',
    'filepond-plugin-image-edit' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-image-edit@1.6.3/+esm',
    'filepond-plugin-image-exif-orientation' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-image-exif-orientation@1.0.11/+esm',
    'filepond-plugin-image-preview' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-image-preview@4.6.12/+esm',
    'filepond-plugin-image-resize' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-image-resize@2.0.10/+esm',
    'filepond-plugin-image-transform' => 'https://cdn.jsdelivr.net/npm/filepond-plugin-image-transform@3.8.8/+esm',
    'sortablejs' => 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.7/+esm',
];
