<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DRIVER', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Default Cloud Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Many applications store files both locally and in the cloud. For this
    | reason, you may specify a default "cloud" driver here. This driver
    | will be bound as the Cloud disk implementation in the container.
    |
    */

    'cloud' => env('FILESYSTEM_CLOUD', 's3'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been setup for each driver as an example of the required options.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3", "rackspace"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),

            'permissions' => [
                'file' => [
                    'public' => 0644,
                    'private' => 0600,
                ],
                'dir' => [
                    'public' => 0755,
                    'private' => 0700,
                ],
            ],
        ],

//        'public' => [
//            'driver' => 'local',
//            'root' => storage_path('app/public'),
//            'url' => env('APP_URL') . '/storage',
//            'visibility' => 'public',
//        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
        ],
        'ftp' => [
            'driver' => 'ftp',
            'host' => env('FTP_HOST'),
            'username' => env('FTP_USERNAME'),
            'password' => env('FTP_PASSWORD'),
            'root' => '/var/www/canales/storage/uploads' // for example: /var/www/html/dev/images
        ],
        'sftp' => [
            'driver' => 'sftp',
            'host' => env('FTP_HOST'),
            'username' => env('SFTP_USERNAME'),
            'password' => env('FTP_PASSWORD'),
            'root' => '/var/www/ebanking/storage/uploads/',
            'visibility'=> 'public',
            'permPublic'=>0777,
            'directoryPerm'=> 0777,

            // Optional SFTP Settings...
            // 'port' => 22,
            // 'root' => '',
            // 'timeout' => 30,
        ],
        'files' => [
            'driver' => 'sftp',
            'host' => env('SFTP_NEW_HOST'),
            'username' => env('SFTP_NEW_USERNAME'),
            'password' => env('SFTP_NEW_PASSWORD'),
            'root' => env('SFTP_NEW_ROOT'),
            'ssl' => true,
            'visibility' => 'public',
            'permPublic'=> 0775,
            'permPrivate'=>0775,
            'directoryPerm' => 0775,
        ],

        'incomings' => [
            'driver' => 'local',
            'root' => storage_path('uploads_incoming'), 
            'url' => env('APP_URL').'/storage/uploads_incoming',
            'visibility' => 'private', // O 'public' si vas a crear un symlink
        ],

    ],

];
