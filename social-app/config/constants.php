<?php

declare(strict_types=1);

const APP_ENV = 'production';
const APP_DEBUG = false;
const BASE_PATH = __DIR__ . '/..';
const UPLOAD_PATH = BASE_PATH . '/storage/uploads';
const MAX_UPLOAD_BYTES = 10_000_000;
const ALLOWED_UPLOAD_MIME = ['image/jpeg', 'image/png', 'video/mp4'];
