# AGENTS.md

This application follows the OpenSolid approach: a modular architecture with
DDD building blocks from `open-solid/core`. The documentation is at
https://github.com/open-solid/core/tree/main/docs. `composer.lock` gives the
installed version. Read the source in `vendor/open-solid/` when the
documentation and the installed version differ.

## Project layout

The project has many applications in one repository, with the approach of
https://github.com/yceruto/symfony-ddd-skeleton. Each application is a kernel
context: `admin` or `api`. The PWA is not a kernel context: it will be a React
application that uses the endpoints of the `api` context.

- `src/` holds the modules: the business code that all contexts share. Its
  namespace is `App\`.
- `context/` holds the applications:
  - `context/Kernel.php` is the kernel of all contexts. It is the global class
    `Kernel`. It takes the context name as its third argument.
  - `context/<context>/config/` holds the bundles, the packages, the services
    and the routes of one context only.
  - `context/<context>/src/` holds the presentation code of one context: pages,
    controllers and console commands. Its namespace is `Admin\` or `Api\`.
  - `context/admin/assets/` and `context/admin/importmap.php` hold the
    JavaScript entry point, the Tailwind input CSS and `controllers.json`,
    which enables the Stimulus controllers of Phem.
- `config/` is the Symfony config directory for all contexts. `config/` and the
  `.env` files stay at the root. Put a bundle or a package there only when all
  contexts need it. For example, PhemBundle, TwigBundle and StimulusBundle are
  in `context/admin/config/bundles.php` only.
- `APP_CONTEXT` selects the context of a web server. The `--kernel` (`-k`)
  option selects the context of a console command: `bin/console about -k api`.
  The default is the `APP_CONTEXT` value of `.env`.
- Each context has its own container, cache (`var/cache/<context>`) and logs
  (`var/log/<context>`).
- `etc/` holds the other configuration files and the devops files:
  - `etc/docker/compose.yaml` is the Docker Compose file. It has one server
    for each context: `admin` (http://admin.store.localhost:8000, port 8080)
    and `api` (http://api.store.localhost:8000, port 8081). The `proxy` server
    is on port 8000. It sends each subdomain
    to the server of its context, with `etc/docker/proxy/Caddyfile`. Add the subdomain
    of a new context there and to the aliases of the `proxy` server. A
    `.localhost` name points to the local computer, so `/etc/hosts` needs no
    entry. The `admin` server also runs
    the `phemc` and `tailwind` background workers of FrankenPHP, which compile
    the `.phem` files and the CSS of the admin context again on each change.
  - `etc/docker/Dockerfile` adds `mbstring` and Composer to the FrankenPHP image.
  - `etc/phpunit/phpunit.dist.xml` is the PHPUnit configuration.
  - `etc/phpstan/phpstan.dist.neon` is the PHPStan configuration.
- The `Makefile` stays at the root and is the entry point for the commands.

## Modules

Each module has three layers. `src/Store/Product` is the reference module. A
module has no presentation code: that code is in `context/<context>/src`.

```
src/<Context>/<Module>/
├── Application/
│   └── <Aggregate>/
│       └── <Verb>/                  # one use case per directory
│           ├── <Verb><Aggregate>.php         # command or query
│           └── <Verb><Aggregate>Handler.php  # handler
├── Domain/
│   ├── Error/                       # domain errors
│   ├── Event/                       # domain events
│   ├── Model/                       # aggregate, entities, value objects
│   │   └── Props/                   # input DTOs of the aggregate
│   └── Repository/                  # repository interfaces
└── Infrastructure/
    ├── Persistence/Doctrine/        # repository implementations
    ├── Resources/config/
    │   ├── doctrine/mapping/        # Doctrine ORM XML mappings
    │   ├── packages/                # package config of the module
    │   └── services.yaml            # service definitions, when needed
    └── <Module>Extension.php        # extends ModuleExtension
```

- Register the extension of a new module in `Kernel::build()`. The alias of
  an extension comes from its class name. When two modules have the same name,
  add the context to the class name, such as `BackofficeProductExtension` for a
  `Backoffice/Product` module.
- Declare each new module in `config/archon.php`, with its imports and exports.
  Each context is also a module there. A context imports the modules that it
  uses, and a module exports `Application` and `Domain` for the contexts.
- The `ModuleExtension` registers the Doctrine mapping of the module. Do not
  add the mapping to `config/packages/doctrine.yaml`.
- The Domain layer does not depend on the Application layer or on the
  Infrastructure layer. The Application layer does not depend on the
  Infrastructure layer.

## Domain model

- Declare the properties of an aggregate in the class body, with
  `public private(set)`. Do not use constructor promotion in an aggregate.
- Keep the constructor private. Create the aggregate through a static factory
  method that has the name of the business operation, such as
  `Product::create()`.
- The factory method and the constructor take one Props DTO from
  `Domain/Model/Props`, such as `CreateProductProps`. A Props DTO is a
  `final readonly` class that holds value objects.
- Use a value object for each property. A value object checks its rules in the
  constructor and throws its own error class, such as `InvalidProductName`. A
  value object has an `equals()` method.
- Extend `App\Shared\Core\Domain\Model\Identifier` for an id and
  `App\Shared\Core\Domain\Model\StringObject` for a string value.
- Map the aggregate in XML, in `Infrastructure/Resources/config/doctrine/mapping`.
  Do not put Doctrine attributes in the Domain layer.

## Domain events

- An event extends `DomainEvent` and is a `final readonly` class in
  `Domain/Event`. The name is in the past tense, such as `ProductRenamed`.
- An event holds primitive types only (`string`, `int`, `float`, `bool`),
  because a transport can serialize the event.
- The aggregate uses the `InMemoryEventStore` trait and records events with
  `pushDomainEvent()`.
- A method that changes the aggregate returns early when the new value equals
  the current value. Thus the method records no event when nothing changes.
- A handler does not publish events. The publication of the recorded events is
  a task of the command bus middleware.
- A subscriber is a class with `#[AsDomainEventSubscriber]` and an `__invoke()`
  method that takes the event.

## Commands and queries

- A command changes the state and extends `Command`. A query reads data and
  extends `Query`. The two are `final readonly` classes.
- Declare the return type with `@extends Command<T>` or `@extends Query<T>`.
  Use `Command<void>` when the command returns nothing.
- Use value objects for the properties of a command or query, not primitive
  types. The exception is a message with `#[TransportStamp]` for an async
  transport: use primitive types there.
- A handler is a `final readonly` class with `#[AsCommandHandler]` or
  `#[AsQueryHandler]`. The `__invoke()` method takes the message. The type of
  that parameter connects the handler to the message.
- Name the repository property in the plural, such as `$products`.
- A command handler does not start a transaction and does not flush. The
  command bus runs each handler in a Doctrine transaction.
- Call a use case through `CommandBus::execute()` or `QueryBus::ask()`. Do not
  call a handler directly.

## Repositories and collections

- The repository interface is in `Domain/Repository`. The Doctrine
  implementation is in `Infrastructure/Persistence/Doctrine`.
- A repository has `add()`, `remove()`, `ofId()` and `search(Criteria)`. Add a
  method only when a use case needs it.
- `ofId()` returns `null` when the entity does not exist. A Finder service in
  `Application/<Aggregate>/Find`, such as `ProductFinder`, loads the entity or
  throws the not-found error. A handler that needs an existing entity uses the
  Finder, not `ofId()`.
- Return `OpenSolid\Core\Domain\Repository\Collection` for a list. In Doctrine,
  build the list with `LazyCriteriaCollection::for()`.
- A repository does not flush.

## Errors

- Do not throw `DomainError`, `EntityNotFound`, `InvariantViolation` or
  `InvalidStateTransition` directly. Throw a specific error class that extends
  one of them. Put the error class in `Domain/Error`.
- Group the errors of one subject in one class. Each failure has a named
  factory method, such as `InvalidProductName::empty()` and
  `InvalidProductName::tooLong()`. The factory method holds the message.
- The constructor is `final protected`, so a factory method calls
  `self::create()` or `self::createMany()`.
- Use the `InMemoryErrorStore` trait to collect many errors and throw them
  together.

## Presentation

- The presentation code of a context is in `context/<context>/src/Presentation`.
  Organize it by aggregate, such as
  `context/admin/src/Presentation/Product/ProductsPage.phem`.
- A page or a controller calls a use case through `QueryBus::ask()` or
  `CommandBus::execute()`. It does not use a repository or a handler directly.
- A context does not use the code of another context.

### Admin context (Phem)

- Only the admin context uses Phem. Its pages are Phem components: `.phem`
  files that `phemc` compiles to `var/phem`.
- Read the Phem docs of the installed version before you write a `.phem` file:
  `vendor/bin/phemc docs cheatsheet`, `vendor/bin/phemc search "<task>"` and
  `vendor/bin/phemc components <name>`. Run them in the admin container.
- `context/admin/src/Presentation/Layout` holds `Document` (the HTML document),
  `AdminLayout` (the menu on the left) and `ConfirmDialog`. Each admin page
  renders in `AdminLayout`. Add a menu item there for a new section.
- Keep the search, the filters and the page number in the URL, with
  `#[State, Url]`. These values come from the user. Convert them to value
  objects in the component and ignore the values that are not valid.
- Use the Phem UI components (`Phem\Ui`) for the controls. Enable the Stimulus
  controller of a new component in `context/admin/assets/controllers.json`.
- `context/admin/src/Presentation/Common` holds the components that all the
  admin pages share, such as `ButtonLink`, `ConfirmButton` and the icons of
  `Icons.phem`.
- `context/admin/assets/styles/app.css` sets the look of the admin with the
  variables of the Phem UI theme: dark cards on a light canvas, with a green
  accent. The page is the canvas (`surface-canvas`): a light field of colors
  with waves and lines. Its colors are the `--canvas` tokens. `AdminLayout`
  puts the menu and
  the page in cards (`bg-card`, `rounded-card`, `shadow-card`). A control or a
  tile in a card uses `bg-background` and `rounded-popup`. Use these classes
  and the theme colors, such as `text-muted-foreground` and `text-primary`. Do
  not write a color value in a component.
- The two dark surfaces alternate. A card has the base surface. A control, a
  tile, a popup and a dialog on it have the raised surface. A pill in a tile
  and a control in a dialog have the base surface again. Give a dialog the
  `surface-dialog` class: it sets the surface, the backdrop and the colors of
  the controls in the dialog.
- A page that puts its content in many cards gives `cards` to `AdminLayout`
  and uses the `Card` component, such as `DashboardPage`. Its title is then a
  card, and its content is on the canvas.
- Show one number as a large figure or as a tile with its name. Show the
  shares of a total as a list of rows, each with a name, a bar and a count,
  such as `ShareMeter`. The bars have one color, and the text has the text
  colors. Do not use a pie or a ring for each row.
- Use the `Button` of `Presentation/Common`, not the `Button` of `Phem\Ui`. It
  replaces the Phem UI button, and it has the props `variant` (`outline`,
  `primary`, `ghost`), `size` (`md`, `icon`, `icon-sm`) and `danger`.
  `ButtonLink` and `ConfirmButton` have the same props. Do not write the
  classes of a look at a button: `ButtonVariant::classes()` holds the recipe,
  with `Phem\variants()`. Add a look there, as a value of an axis or as a
  compound variant.
- A component with more than one look gets a backed enum prop. One axis needs
  only a method of the enum with a `match`. Two axes or more need a recipe
  with `Phem\variants()`.
- A button of a table row, of the page buttons or of a toast shows an icon
  only (`size="icon"`). Give it its name in `aria-label` and in `title`. A button of a page
  title or of a form keeps its text, with an icon before the text when the
  icon helps. An icon is decorative: it has `aria-hidden`.
- A form is a page with its own URL, such as `NewProductPage`. A link with
  `phem:modal` (`<ButtonLink modal>`) opens it in a modal over the current
  page. The page reads `#[Header(Header::MODAL)]` and gives it to the `modal`
  prop of `AdminLayout`, which then renders the title and the content only.
- A handler of a form returns a `RedirectTo` after it saves. A redirect to the
  page under the modal closes the modal, and that page renders again. A link
  that opens a form from another page gives its page in the `from` query
  value, such as `ProductForm::FROM_DASHBOARD`, so the form goes back to it.
- A form keeps the values of its fields in a draft: a DTO in a `#[State]`
  property with `#[Assert\Valid]`, such as `ProductDraft`. The draft is a plain
  PHP class in a `.php` file, so it does not use a class of a `.phem` file.
- Check the values with Validator constraints on the properties of the draft.
  Give each constraint a message for the user. Use `Assert\Sequentially` when a
  property has many rules, so a field shows one error. The submit handler has
  `#[Validated]`, and `phem:error` shows each error below its field.
- The constraints of a draft repeat the domain rules that the user can break.
  The domain value objects stay the source of the rules. The handler converts
  the values of the valid draft to value objects, and it does not catch the
  errors of the value objects.
- Use `ConfirmButton` for an action that deletes data. It asks in the
  `ConfirmDialog` of `AdminLayout`.
- Report the result of a command with a toast: `$reply->toast->success()`.
  `AdminLayout` holds the `ToastViewport`.
- A page with an id in its URL finds the entity in its `mount()`, with a lookup
  service such as `ProductLookup`, which throws a 404 error. Do not throw an
  HTTP error in a child component: Phem gives a 500 page for it.
- Run `make check` after each change of a `.phem` file.

### Api context (OpenApiBundle)

- Only the api context uses `open-solid/open-api-bundle`. A controller is an
  invokable `final readonly` class with the name `<Verb><Subject>Endpoint`, such
  as `context/api/src/Presentation/Health/GetHealthEndpoint.php`.
- Declare the route with a route attribute of the bundle, such as `#[Get]` or
  `#[Post]`, not with `#[Route]`. The attribute is also the OpenAPI operation.
- Return a response class with the name `<Subject>Response`, such as
  `HealthResponse`. Add `#[Schema]` to the class and
  `#[Property]` to each property, so the OpenAPI document describes the
  response. The bundle serializes the response class to JSON.
- The Swagger UI is at `/` and the OpenAPI document is at `/openapi.json`.
  `context/api/config/openapi/api.yaml` holds the fixed parts of the document,
  such as `info`.
- An endpoint has a test in `tests/context/api/Presentation/<Subject>`. The
  test extends `Api\Tests\ApiKernelTestCase` and sends a request to the kernel.

### Background workers (FrankenPHP)

- A background worker is a long task that the web server of a context runs,
  such as a watch process. It follows the approach of
  https://github.com/nicolas-grekas/frankenphp-background-workers-warsaw2026.
- Declare the worker in the `FRANKENPHP_CONFIG` value of the server in
  `etc/docker/compose.yaml`, with the `background` option, the `bin/worker.php`
  file and a name. Only the `admin` server has workers.
- `bin/worker.php` starts the kernel of the context and runs the service that
  has the name of the worker.
- `src/Shared/Core/Infrastructure/Worker` holds the generic classes:
  `BackgroundWorker` (the interface), `BackgroundWorkers` (runs a worker by its
  name) and `WatchWorker` (keeps one watch process alive).
- The service of a worker is in `context/<context>/src/Infrastructure/Worker`. It implements
  `BackgroundWorker` and has `#[AsTaggedItem('<name>')]`. Extend `WatchWorker`
  for a watch process, such as `PhemcWorker` and `TailwindWorker`.
- A worker calls `ready()` on its handle after it starts, and leaves its loop
  when `wait()` returns `false`.
- The output of a worker is in the log of the server: `make logs`.

## Tests

- `tests/` mirrors `src/`. The test of `src/<path>/<Class>.php` is
  `tests/<path>/<Class>Test.php`.
- `tests/context/<context>/` mirrors `context/<context>/src/`. Its namespace is
  `Admin\Tests\` for the admin context and `Api\Tests\` for the api context. Add the namespace of a new context to
  `autoload-dev` in `composer.json`.
- The Domain layer and the Application layer have unit tests. A unit test does
  not start the kernel and does not use a database.
- Do not mock the repository. Use the in-memory repository in
  `tests/<Context>/<Module>/Domain/Repository`, such as
  `InMemoryProductRepository`.
- Create an aggregate for a test with its Object Mother, such as
  `ProductMother::create()`.
- Test the unhappy paths also. Each rule of a value object has a test for the
  values it rejects, and each handler has a test for each error it can throw.
- Assert the specific domain error and its factory method, with
  `expectExceptionObject(InvalidProductName::empty())`. Do not expect only the
  base class.
- Each error class has a test in `tests/<Context>/<Module>/Domain/Error` that
  checks the base class and the message of each factory method.
- When an operation fails, assert that the state did not change and that the
  aggregate recorded no event.
- Call the handler directly in a handler test: `$handler(new CreateProduct(...))`.
- An admin page has a test in `tests/context/admin/Presentation/<Aggregate>`.
  The test extends `Admin\Tests\AdminKernelTestCase`, which starts the kernel
  of the admin context. It uses `Phem\Test\InteractsWithPhem` and opens the
  page with `visit()`. It creates the schema and the data in `setUp()`.
  DAMADoctrineTestBundle rolls them back after each test.
- Run the tests with `make test`. The tests run in the admin container. The
  command compiles the `.phem` files first.

## Static analysis

- PHPStan analyses `config/`, `context/`, `public/`, `src/` and `tests/` at the
  `max` level.
  Run it with `make stan`.
- Fix the cause of an error. Do not add an ignore comment or a baseline entry.

## Configuration

- `opensolid.bus.strategy` selects the bus. The value here is `native`, because
  `symfony/messenger` is not installed. `bin/console debug:config opensolid`
  shows the resolved configuration.
