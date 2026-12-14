# AGENTS.md

This application follows the OpenSolid approach: a modular architecture with
DDD building blocks from `open-solid/core`. The documentation is at
https://github.com/open-solid/core/tree/main/docs. `composer.lock` gives the
installed version. Read the source in `vendor/open-solid/` when the
documentation and the installed version differ.

## Project layout

- `config/` is the Symfony config directory. `config/` and the `.env` files stay
  at the root.
- `etc/` holds the other configuration files and the devops files:
  - `etc/docker/compose.yaml` is the Docker Compose file.
  - `etc/docker/Dockerfile` adds `mbstring` and Composer to the FrankenPHP image.
  - `etc/phpunit/phpunit.dist.xml` is the PHPUnit configuration.
  - `etc/phpstan/phpstan.dist.neon` is the PHPStan configuration.
- The `Makefile` stays at the root and is the entry point for the commands.

## Modules

Each module has three layers. `src/Store/Product` is the reference module.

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

- Register the extension of a new module in `App\Kernel::build()`.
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

## Tests

- `tests/` mirrors `src/`. The test of `src/<path>/<Class>.php` is
  `tests/<path>/<Class>Test.php`.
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
- Run the tests with `make test`. The tests run in the php container.

## Static analysis

- PHPStan analyses `config/`, `public/`, `src/` and `tests/` at the `max` level.
  Run it with `make stan`.
- Fix the cause of an error. Do not add an ignore comment or a baseline entry.

## Configuration

- `opensolid.bus.strategy` selects the bus. The value here is `native`, because
  `symfony/messenger` is not installed. `bin/console debug:config opensolid`
  shows the resolved configuration.
