# The app image: the stable FrankenPHP image plus the tools for development.
FROM dunglas/frankenphp:1-php8.6

# mbstring: PHPUnit needs it. zip: Composer extracts the packages with it. pcntl: the Messenger
# worker completes its message before it stops on a signal.
RUN install-php-extensions mbstring pcntl zip @composer

ENV COMPOSER_ALLOW_SUPERUSER=1
