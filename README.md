php artisan serve
cloudflared tunnel --url http://127.0.0.1:8000

find . -path ./.git -prune -o -type f -name '*:Zone.Identifier' -delete
find . -path ./.git -prune -o -type f -name '*:Zone.Identifier' -exec rm -f {} +
find . -path ./.git -prune -o -type f -name '*:Zone.Identifier' -print
find . -type f -name '*:Zone.Identifier' -not -path './.git/*' -delete