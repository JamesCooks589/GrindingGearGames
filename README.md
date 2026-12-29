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

To use the admin area at <http://localhost:8080/admin>, create a login. This asks for a password, and running it again
for the same email resets the password:

```
docker compose exec app php vendor/bin/laminas app:create-admin you@example.com
```

## What it uses

| Part | Choice |
| --- | --- |
| Back end | PHP 8.3, Laminas MVC, Doctrine ORM and Migrations |
| Database | MySQL 8.4 |
| Sessions and login limits | Redis 8 |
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

## The admin area

Admins can add, edit, reorder, close and delete roles. It lives in its own Laminas module, `module/Admin`.

- **Every admin route is protected by default.** `Auth/Guard.php` runs after routing and only lets the login page through,
  so a new route can't be left open by accident.
- **Logins are limited** to ten attempts per address every fifteen minutes, counted in Redis. A wrong email and a wrong
  password get the same answer.
- **Every change needs a form token**, so another site can't submit a form on an admin's behalf.
- **A role's address never changes** when its title is edited, so shared links keep working.
- **Only closed roles can be deleted**, so nothing disappears from the site in one step.

Outside local development, leave `APP_DEBUG` unset. That hides error details and makes the login cookie HTTPS only.

## The gears

The gears in the header are drawn live in a WebGL shader.

- `gear-train.js` works out where each gear sits and how far it has turned, so the teeth always mesh.
- `gear-shader.js` treats the gears as a height map and lights it from the side.
- `gear-scene.js` connects the two to scrolling and the pointer. It pauses off screen, and holds still for people who
  ask for reduced motion.

## Working on it

PHP and template edits show up when you refresh. After changing styles or JavaScript, run
`docker compose up --build` again.

To run the tests (the second line needs Node 22):

```
docker compose run --rm test
npm install && npm test
```

After changing an entity, add a migration in `data/migrations`, rebuild, and check that the two agree:

```
docker compose exec app php vendor/bin/doctrine-module orm:validate-schema
```

## Not built yet

Filtering for the roles, the application form and the JSON API.
