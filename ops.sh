#!/usr/bin/env bash

# Heavily borrowed from Cris Fidao and the "Shipping Docker" course
# https://serversforhackers.com/shipping-docker

COMPOSE="docker compose"

# If we pass any arguments...
if [ $# -gt 0 ];then

    # Run the artisan console
    if [ "$1" == "art" ]; then
        shift 1
        $COMPOSE exec \
            php \
            php artisan "$@"

    # Run the artisan console
    elif [ "$1" == "artisan" ]; then
        shift 1
        $COMPOSE exec \
            php \
            php artisan "$@"

    # Run Composer
    elif [ "$1" == "composer" ]; then
        shift 1
        $COMPOSE exec \
            php \
            composer "$@"

    # Run pnpm
    elif [ "$1" == "pnpm" ]; then
        shift 1
        $COMPOSE run --rm \
            node \
            pnpm "$@"

    # Rebuild images from fresh base images and recreate their containers
    elif [ "$1" == "rebuild" ]; then
        shift 1
        $COMPOSE build --pull --no-cache "$@" && \
            $COMPOSE up -d --force-recreate "$@"

    # Else, pass through to docker compose
    else
        $COMPOSE "$@"
    fi

else
    $COMPOSE ps
fi
