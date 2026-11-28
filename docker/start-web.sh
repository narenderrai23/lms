#!/bin/sh
# The image's default command: FrankenPHP answering HTTP on :80
# (docker/frankenphp/Caddyfile).
#
# Runs as www-data, the image's user; FrankenPHP may bind :80 as www-data
# (setcap in the Dockerfile). exec keeps it the container's main process, so
# `docker stop` reaches it and requests in flight can finish.
exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
