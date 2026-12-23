# MSL_API

## About

This repository contains the code for the [EPOS MSL data catalogue](https://epos-msl.uu.nl/). The applications requires a specific [CKAN](https://ckan.org/) server is to run besides this application. This application is build using [Laravel](https://laravel.com/). The frontend is build using [Tailwind](https://tailwindcss.com/).


## Queue processor

This project uses queued jobs for several tasks like importing data publications and retrieving lab information. We use [Laravel Horizon](https://laravel.com/php/docs/horizon) to manage the queue and for us to be able to monitor key metrics of our queue system. To run Horizon use the following command:

```
php artisan horizon
```
Horizon dashboard can be accessed through: https://epos-msl.ckan:18443/horizon

In order to run the scheduler to gather horizon snapshots, you can run the following command:

```
php artisan scheduler:work
```

By default, jobs are stored in the database (`QUEUE_CONNECTION=database`). When the web server and queue worker run
on separate hosts or containers, Redis can be used instead by setting `QUEUE_CONNECTION=redis` and the `REDIS_*`
settings. In that case `CACHE_DRIVER` should also be set to `redis`, because the job rate limiter uses cache locks
that need to be shared between the web server and the worker(s). The PHP Redis extension (`phpredis`) is required for this.

`QUEUE_RETRY_AFTER` (default: 660) sets the number of seconds after which a job that is still being processed is
considered stuck and released back onto the queue. It should be larger than the longest job timeout, otherwise long-running
jobs can be queued twice.

## Env settings

Running the project requires a .env file to be present within the root directory. This file is used to store deployment specific application settings. As a base the project contains a .env.example file to use for a fresh setup.

Most configuration options are Laravel and plugin specific settings. More information about Laravel configuration can be found [here](https://laravel.com/docs/11.x/configuration).

The project adds some specific settings to the .env file:

| Setting | Description |
| --- | --- |
| VOCABULARIES_CURRENT_VERSION | Current version of the vocabularies used by the application. |
| FAST_API_TOKEN | API token used to authenticate FAST requests. |
| CKAN_API_URL | Base URL for CKAN APIs. |
| CKAN_API_TOKEN | API token for CKAN requests. |
| CKAN_ROOT_URL | Base URL for CKAN installation. |


## Tests

The projects tests are written to be used with [PHPUnit](https://phpunit.de/). The PHPUnit configuration can be found in the `phpunit.xml` file which resides in the root of the project. Within this file you can also find the env variables that are specific for testing purposes.

To run the tests use the following command:

```
php artisan test
```

Make sure that the config used by the application is not cached. If cached the env variables from the application itself will be used instead of the test specific settings. Causing the application database to be emptied.

To disable the config cache use the following command:

```
php artisan config:clear
```

Tests using the RefreshDatabase trait will make sure the test database is fully migrated and reset after each individual test.

The tests assume a separate database is available for testing purposes. Laravel Sail will set this up by default. The connection settings can be configured in the PHPUnit configuration file.

If you manually create a database for testing its name, user credentials etc. have to be specified in the PHPUnit configuration.

More information about testing in Laravel can be found [here](https://laravel.com/docs/12.x/testing).


