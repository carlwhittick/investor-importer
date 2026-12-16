{ pkgs, lib, config, ... }:

{
  # https://devenv.sh/languages/php/
  languages.php = {
    enable = true;
    version = "8.4";
    extensions = [ "pdo_sqlite" "intl" "zip" "bcmath" ];
    ini = ''
      memory_limit = 512M
    '' + builtins.readFile ./docker/php/uploads.ini;
  };

  # Node is needed for Vite (frontend assets).
  languages.javascript = {
    enable = true;
    package = pkgs.nodejs_22;
    npm.enable = true;
  };

  packages = [ pkgs.git ];

  # MySQL 8.4 to match Sail (devenv's default is MariaDB). Same databases and
  # credentials as Sail, so one .env works for both; `testing` is for phpunit.
  services.mysql = {
    enable = true;
    package = pkgs.mysql84;
    initialDatabases = [ { name = "laravel"; } { name = "testing"; } ];
    ensureUsers = [
      {
        name = "sail";
        password = "password";
        ensurePermissions = {
          "laravel.*" = "ALL PRIVILEGES";
          "testing.*" = "ALL PRIVILEGES";
        };
      }
    ];
    settings.mysqld.port = 3306;
  };

  # `devenv up` starts the Laravel dev server and Vite together.
  processes = {
    serve.exec = "php artisan serve --host=127.0.0.1 --port=8000";
    vite.exec = "npm run dev";
    # queue:listen kills a job after its own --timeout (default 60 s), whatever the job's $timeout says.
    queue.exec = "php artisan queue:listen --tries=1 --timeout=600";
  };

  scripts.setup.exec = ''
    set -e
    composer install
    [ -f .env ] || cp .env.example .env
    grep -q '^APP_KEY=base64' .env || php artisan key:generate
    npm install
  '';

  enterShell = ''
    echo "PHP $(php -r 'echo PHP_VERSION;') · Composer $(composer --version 2>/dev/null | awk '{print $3}') · Node $(node --version)"
    echo "Run 'setup' once, then 'devenv up', then 'php artisan migrate' in another shell."
  '';

  enterTest = ''
    php artisan test
  '';
}
