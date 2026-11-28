<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Media compression
    |--------------------------------------------------------------------------
    |
    | Uploaded images and videos are re-encoded with ffmpeg after they are
    | stored. The optimized file only replaces the original when it is
    | smaller, so a failed or unhelpful run never damages an upload.
    |
    */

    'enabled' => (bool) env('MEDIA_COMPRESS', true),

    'ffmpeg' => env('FFMPEG_PATH', 'ffmpeg'),

    'timeout' => (int) env('MEDIA_COMPRESS_TIMEOUT', 300),

    /*
    | Files at or below this size are stored as uploaded. Re-encoding small
    | files rarely wins enough space to be worth the wait.
    */

    'min_size' => (int) env('MEDIA_COMPRESS_MIN_MB', 5) * 1024 * 1024,

    /*
    | Minimum seconds that must be left in PHP's max_execution_time before an
    | encode is attempted. Below this the upload is stored without encoding,
    | so a slow video can never time the request out after the file is saved.
    */

    'min_remaining' => (int) env('MEDIA_COMPRESS_MIN_REMAINING', 5),

    /*
    |--------------------------------------------------------------------------
    | Images
    |--------------------------------------------------------------------------
    |
    | PNG and WebP are re-encoded losslessly; their quality knobs only affect
    | the encoder effort, not the pixels. JPEG uses ffmpeg's quality scale
    | (2 = visually lossless, 31 = worst).
    |
    */

    'image' => [
        'png_compression_level' => (int) env('MEDIA_PNG_COMPRESSION_LEVEL', 9),
        'jpeg_quality' => (int) env('MEDIA_JPEG_QUALITY', 2),
        'webp_compression_level' => (int) env('MEDIA_WEBP_COMPRESSION_LEVEL', 6),
    ],

    /*
    |--------------------------------------------------------------------------
    | Videos
    |--------------------------------------------------------------------------
    |
    | Videos are re-encoded to H.264/AAC in an MP4 container (VP9/Opus for
    | WebM). CRF 20 is visually transparent for screen recordings and most
    | camera footage while being far smaller than the source.
    |
    */

    'video' => [
        'crf' => (int) env('MEDIA_VIDEO_CRF', 20),
        'preset' => env('MEDIA_VIDEO_PRESET', 'veryfast'),
        'audio_bitrate' => env('MEDIA_AUDIO_BITRATE', '128k'),
    ],

];
