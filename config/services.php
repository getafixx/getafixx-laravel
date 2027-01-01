<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'soundcloud' => [
        // The owner's uploads feed (GFX-009): https://feeds.soundcloud.com/users/soundcloud:users:<id>/sounds.rss
        'rss_url' => env('SOUNDCLOUD_RSS_URL'),
    ],

    'soundcloud_webhook' => [
        // Shared secret checked against the X-Webhook-Secret header sent
        // by the Zapier "Webhooks by Zapier" POST action.
        'secret' => env('SOUNDCLOUD_WEBHOOK_SECRET'),
    ],

    'tmdb' => [
        // A TMDB API key (v3, short) or read access token (v4, starts with "eyJ"): themoviedb.org → Settings → API.
        'key' => env('TMDB_API_KEY'),
        'base_url' => 'https://api.themoviedb.org/3',
        'image_base_url' => 'https://image.tmdb.org/t/p',
    ],

    'trakt' => [
        // A Trakt API app: trakt.tv → Settings → Your API Apps (redirect URI urn:ietf:wg:oauth:2.0:oob).
        'client_id' => env('TRAKT_CLIENT_ID'),
        'client_secret' => env('TRAKT_CLIENT_SECRET'),
        'base_url' => 'https://api.trakt.tv',
    ],

];
