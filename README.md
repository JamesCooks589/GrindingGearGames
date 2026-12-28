# Grinding Gear Games: a studio site concept

An unofficial concept for the Grinding Gear Games company website, made by
[James Cooks](https://jamescooks.dev) as part of an application for their Web Programmer role.
It is not affiliated with the studio, uses none of its artwork, and asks search engines not to index it.

Built with help from Claude Code.

## Run it

You need Docker.

```
docker compose up --build
```

Then open <http://localhost:8080>. The first start creates the database and adds the sample roles.

## What it uses

| Part | Choice |
| --- | --- |
| Back end | PHP 8.3, Laminas MVC, Doctrine ORM and Migrations |
| Database | MySQL 8.4 |
| Front end | SASS, and plain JavaScript modules loaded by RequireJS |
| Server | Nginx and PHP-FPM |
| Tests | PHPUnit for the app, Node's test runner for the gear maths |

## How a page gets made

1. Nginx serves real files from `public/` and sends everything else to `public/index.php`.
2. Laminas matches the address to a controller, using the routes in
   `module/Application/config/module.config.php`. The same file says how each class is built and what it is given.
3. `IndexController` asks `JobRepository` for the open roles.
4. Doctrine turns the database rows into `Job` objects. The attributes in `Entity/Job.php` say which property
   goes in which column.
5. The template in `view/application/index/index.phtml` prints them, inside `view/layout/layout.phtml`.

## The gears

The gears in the header are drawn live in a WebGL shader.

- `gear-train.js` works out where each gear sits and how far it has turned, so the teeth always mesh.
- `gear-shader.js` treats the gears as a height map and lights it from the side.
- `gear-scene.js` connects the two to scrolling and the pointer. It pauses off screen, and holds still for people who
  ask for reduced motion.

## Working on it

PHP and template edits show up when you refresh. After changing styles or JavaScript, run
`docker compose up --build` again.

To run the tests outside Docker, you need PHP 8.3 with SQLite, Composer and Node 22:

```
composer install && npm install
vendor/bin/phpunit
npm test
```

After changing an entity, add a migration in `data/migrations`, rebuild, and check that the two agree:

```
docker compose exec app php vendor/bin/doctrine-module orm:validate-schema
```

## Not built yet

Individual job pages, the application form, the admin area, the JSON API and Redis caching.
