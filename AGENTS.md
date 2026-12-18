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
    The admin context has a directory for each module there, such as
    `context/admin/src/Product`.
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
    for each context: `admin` (https://admin.store.localhost, port 8080) and `api`
    (https://api.store.localhost, port 8081). The `proxy` server ends HTTPS and
    sends each subdomain
    to the server of its context, with `etc/docker/proxy/Caddyfile`. Its
    certificate for `*.store.localhost` comes from mkcert: `make certs` creates
    it in `etc/docker/proxy/certs`, which Git ignores. The servers of the
    contexts trust the proxy with `SYMFONY_TRUSTED_PROXIES`, so a request has
    the `https` scheme. Add the subdomain
    of a new context there and to the aliases of the `proxy` server. A
    `.localhost` name points to the local computer, so `/etc/hosts` needs no
    entry. The `admin` server also compiles the `.phem` files and the CSS of
    the admin context again on each change. The `messenger` server runs the
    subscribers of the domain events.
  - `etc/docker/Dockerfile` adds `mbstring`, `pcntl`, `zip` and Composer to
    the stable FrankenPHP image (`dunglas/frankenphp`).
  - `etc/docker/<server>/` holds the files of one server of the Compose file,
    such as its `entrypoint.sh`.
  - `etc/phpunit/phpunit.dist.xml` is the PHPUnit configuration.
  - `etc/phpstan/phpstan.dist.neon` is the PHPStan configuration.
- The `Makefile` stays at the root and is the entry point for the commands.

## Modules

Each module has three layers. `src/Store/Product` is the reference module. A
module has no presentation code: that code is in `context/<context>/src`.
`src/Platform/Activity` is the activity log: a module that records the domain
events of all modules.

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
│   ├── Model/                       # aggregate, entities, value objects, read models
│   │   └── Props/                   # input DTOs of the aggregate
│   └── Repository/                  # repository interfaces
└── Infrastructure/
    ├── Persistence/Doctrine/        # repository implementations
    ├── Projection/                  # projectors of the read models
    ├── Subscriber/                  # the other subscribers of the domain events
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
- The `Domain`, `Application` and `Infrastructure` layers of a module are
  isolated. A layer of a module uses the layers of its own module and the
  `Domain` layer of the shared core only. No tool checks the rules between
  the layers, so check them in each change.
- A handler declares a repository interface of the `Domain` layer, and the
  container injects the Doctrine repository. Type the parameter of a handler
  with the interface of the `Domain` layer, and not with the Doctrine class.
- The `Presentation` layer is the code of the contexts:
  `Admin\<Module>\Presentation` and `Api\Presentation`. It can use the
  `Application` and `Domain` layers of all the modules. It cannot use the
  `Infrastructure` layer.
- Put each service of a context in a `Presentation` namespace.
- The buses are in `OpenSolid\Core`. The `Presentation` layer and the
  `Infrastructure` layer can use them.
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
  a task of the command bus middleware of OpenSolid (`publish_domain_events`).
  It takes the events of the aggregates after the handler, in the transaction
  of the command.
- Symfony Messenger sends each event to the `async` transport: the Doctrine
  transport of `MESSENGER_TRANSPORT_DSN`, which is the `messenger_messages`
  table. The event is in the transaction of the command. Thus a command that
  fails publishes no event, and a command that commits loses no event.
- A subscriber is a class with `#[AsDomainEventSubscriber]` and an `__invoke()`
  method that takes the event. A union type subscribes it to many events.
- A projector is in `Infrastructure/Projection`. Each other subscriber is in
  `Infrastructure/Subscriber`, such as `ActivityRecorder`.
- A subscriber with the `DomainEvent` type in its `__invoke()` gets all the
  domain events: Messenger gives a message to the handlers of its class and of
  each parent class. `ActivityRecorder` is the example. Use this only for a
  subscriber that does the same for each event.
- Messenger can give one event to a subscriber more than one time. Thus the
  change of a subscriber must be safe to repeat, or its command must find that
  the change is done, as `RecordActivityHandler` does with the id of the event.
- The subscribers run in the Messenger worker, which is the `messenger` server
  of Docker Compose. A request and a console command do not wait for the
  subscribers.
- A test has no worker. The `async` transport is `sync://` in the `test`
  environment (`config/packages/messenger.yaml`), so the subscribers run
  before the command returns.
- An error of a subscriber does not fail the command. Messenger gives the event
  to the subscriber again, 3 times. Then the event goes to the `failed`
  transport: `make console c="messenger:failed:show"` shows it, and
  `make console c="messenger:failed:retry"` consumes it again.
- A subscriber that changes the state calls `CommandBus::execute()`, so the
  change has its own transaction.
- An event holds all the values that a subscriber needs for its change, because
  the events of two commands can arrive in another order, and a subscriber
  cannot read a deleted aggregate. `ProductPriceChanged` holds the price before
  the change, and `ProductDeleted` holds the price at the deletion.
- A handler that deletes an aggregate calls its `delete()` method before
  `remove()`, so the aggregate records the event of the deletion.

## Projections

- A projection is a read model that the domain events keep up to date. A query
  reads it, so no query counts the current data. `ProductMetrics` is the
  reference projection: the numbers of the dashboard.
- The read model is a class in `Domain/Model`, such as `ProductMetrics`: the
  numbers of the products of one currency. Doctrine ORM maps it in XML, as it
  maps an aggregate, so `make db-update` creates its table. The read model is
  not an aggregate: it has a public constructor, no Props DTO and no events.
  Its methods make relative changes, such as `increase()` and `decrease()`.
- The read model has its own repository: an interface in `Domain/Repository`,
  such as `ProductMetricsRepository`, and a Doctrine implementation in
  `Infrastructure/Persistence/Doctrine`, such as
  `DoctrineProductMetricsRepository`. Do not use DBAL or SQL for a read model.
- The use cases of the read model are in `Application/<ReadModel>`, such as
  `Application/ProductMetrics/Find` and `Application/ProductMetrics/Increase`.
- The projector is a subscriber in `Infrastructure/Projection`, such as
  `ProductMetricsProjector`. It does not use the repository: it executes one
  command for each change, such as `IncreaseProductMetrics`, so the change has
  its own transaction. It uses only the values of the event. Each change is
  relative, such as one product more in a currency. Thus the result is the
  same when the events arrive in another order.
- Many workers can run, so a handler that changes a read model gets it
  with a repository method that locks its row, such as
  `ProductMetricsRepository::ofCurrency()`. The method uses
  `LockMode::PESSIMISTIC_WRITE`. Another worker then waits for the commit, and
  no change is lost. The handler adds the read model when the method returns
  `null`.
- A number of a read model can be wrong for a short time, when the events
  arrive out of order. `ProductMetrics` keeps a number that is zero or less,
  and the query does not return it.
- A projection has a rebuild command in `Application/<ReadModel>/Rebuild`, and
  a console command for it in a context:
  `make console c="app:product-metrics:rebuild"`. Run it for the data that is
  older than the projection, and after the loss of an event.
- A page that reads a projection can show a change a moment later.

## Activity log

- `src/Platform/Activity` is the activity log. It has one `Activity` for each
  domain event of the application: the id, the event, the payload and the
  time.
- `ActivityRecorder` is the only subscriber of the module. The type of the
  parameter of its `__invoke()` is `DomainEvent`, the base class of the
  events, so it gets the events of all modules. It executes one
  `RecordActivity` command for each event, so the activity has its own
  transaction. A new event, a new aggregate and a new module need no change
  of the activity log. Do not add a subscriber for each aggregate.
- `Activity` is a read-only model, and not an aggregate: it does not change,
  and it has no business rules. It uses constructor promotion, with a public
  constructor, no Props DTO and no value objects. Its values are primitive
  types. `RecordActivity`, `SearchActivities` and `FindActivity` have
  primitive types also. Do not add a value object to the module. The sort of
  `SearchActivities` is the `ActivitySort` enum, which has no rules.
- An activity gets all its values from the event:
  - `id` is the id of the event. Thus `RecordActivityHandler` records nothing
    for an event that arrives again.
  - `event` is the name of the event: the short name of the event class, such
    as `ProductRenamed`. It is a string and not an enum, so the events are not
    a fixed list. Do not change the name of an event class that the log has:
    its activities keep the name of the past.
  - `payload` is an array of all the data of the event: each public property,
    with its `id`, its `aggregateId` and its `occurredOn`. The time is a text
    there. Doctrine keeps the payload as JSON (the `json` type). The log has
    no column for an aggregate, because the payload has the `aggregateId`.
  - `occurredAt` is the `occurredOn` value of the event. Thus the log is the
    same when the events arrive in another order.
- An activity does not change, and `ActivityRepository` has no `remove()`. An
  activity stays in the log after the deletion of its aggregate, so its table
  has no relation to another table.
- `Activity` records no event, because it is the record of an event. It does
  not use the `InMemoryEventStore` trait.
- The activity log is not a projection: the current data cannot give the
  events of the past, so it has no rebuild command. The log has the events
  from the time of its first event only.
- `SearchActivities` reads the log, with the newest activity first. It can
  give the activities of one event only. It can sort the log by the time or
  by the name of the event (`ActivitySort`), in the two directions. The
  activities of one event have the newest activity first. It returns
  `Activity` objects, and not a DTO: an activity does not change, and a Phem
  feed needs the entity.
- `ListActivityEvents` gives the names of the events of the log, one time
  each. `FindActivity` gives one activity, or throws `ActivityNotFound`.
- `ActivityPage` of the admin shows the log, at `/activity`, with a filter of
  the event and heads that sort the log. `ActivityDetailPage` shows the time, the event and the payload of
  one activity, at `/activity/{id}`. A link of the log opens it in a modal.
- The module uses the base class of the events, and no class of another
  module. No module uses the activity log: the layers of the modules are
  isolated. The tests of the module use the events and the commands of the
  products as examples.

## Commands and queries

- A command changes the state and extends `Command`. A query reads data and
  extends `Query`. The two are `final readonly` classes.
- Declare the return type with `@extends Command<T>` or `@extends Query<T>`.
  Use `Command<void>` when the command returns nothing.
- Use value objects for the properties of a command or query, not primitive
  types. The exception is a message with `#[TransportStamp]` for an async
  transport: use primitive types there.
- A query that sorts its list has a backed enum for the sort, next to the
  query, such as `ProductSort` of `SearchProducts`. The query also has the
  direction, with the `\SortDirection` enum of PHP. The handler adds the
  fields that give the order of two items with the same value, so the pages
  of the list are stable.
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

- The presentation code of the api context is in
  `context/api/src/Presentation`. Organize it by aggregate, such as
  `context/api/src/Presentation/Health/GetHealthEndpoint.php`.
- The presentation code of the admin context is in modules, as the code of
  `src/` is: `context/admin/src/<Module>/Presentation`.
- A page or a controller calls a use case through `QueryBus::ask()` or
  `CommandBus::execute()`. It does not use a repository or a handler directly.
- A context does not use the code of another context.

### Admin context (Phem)

- Only the admin context uses Phem. Its pages are Phem components: `.phem`
  files that `phemc` compiles to `var/phem`.
- `context/admin/src` has one directory for each module of the admin, and each
  module has the `Presentation` layer only:

  ```
  context/admin/src/<Module>/
  └── Presentation/
      ├── Console/                   # console commands
      ├── Model/                     # DTOs and enums of the components
      ├── Services/                  # the other PHP services
      └── Ui/                        # .phem files only
  ```

  A module has only the directories that it needs.
- The modules of the admin are:
  - `Product`: the pages of the products, such as
    `Product/Presentation/Ui/ProductsPage.phem`, with `ProductDraft`,
    `ProductLookup` and `RebuildProductMetricsCommand`.
  - `Dashboard`: `DashboardPage` and `ShareMeter`.
  - `Activity`: `ActivityPage` and `ActivityFeed`, the page of the activity
    log, `ActivityDetailPage`, the page of one activity, and `ActivityLookup`.
  - `Shared`: the code that all the modules use. `Shared/Presentation/Ui` holds
    the layout components and the common components. `Shared/Presentation/Model`
    holds their enums, such as `ButtonVariant`.
- The namespace of a module is `Admin\<Module>\Presentation`, such as
  `Admin\Product\Presentation\Ui`.
- A module of the admin has the name of the subject of its pages. It can have
  the name of a module of `src/`, such as `Product`, or it can be a module of
  the admin only, such as `Dashboard`.
- Add a directory to `context/admin/src` for a new section of the admin. Do
  not put the files of two modules in one directory.
- A module can use the pages of another module for its links, such as the
  link of `DashboardPage` to `ProductsPage`.
- Read the Phem docs of the installed version before you write a `.phem` file:
  `vendor/bin/phemc docs cheatsheet`, `vendor/bin/phemc search "<task>"` and
  `vendor/bin/phemc components <name>`. Run them in the admin container.
- `context/admin/src/Shared/Presentation/Ui/AdminLayout.phem` is the layout of the
  admin: the menu on the left and the page on the right. Each admin page
  renders in `AdminLayout`. Add a menu item there for a new section.
- `Document` (the HTML document) is next to `AdminLayout`. `AdminLayout` holds
  the confirm dialog of the page.
- The menu stays in view while the page scrolls: it is `sticky`, with the
  height of the window.
- A page with a long list gives `fill` to `AdminLayout`, such as
  `ActivityPage`. The page then has the height of the window, as the menu
  has, and the list scrolls in its own box. The box has `min-h-0` and
  `overflow-auto`, and each `th` of its table is `sticky`, so the head of the
  table stays in view.
- Use a Phem feed (`Phem\Feed`) for a list that loads more items on demand,
  such as `ActivityFeed`. The items of a feed are Doctrine entities. An
  element with `onVisible` at the end of the list loads the next items, and
  it is in the box that scrolls. Give the component a `key` that changes with
  its filter and its sort: a new key starts a new feed.
- A feed that loads the pages of a list with a page number is correct only for
  a list that loses no item, such as the activity log. A new item then moves
  the next items to a later position, in each order of the list. The feed
  shows an item one time when a page gives it again.
- A feed element is in the markup of its own component. It cannot be in the
  children of a class component, such as the `Table` of Phem UI: the next
  render of the feed then fails. Thus `ActivityFeed` has a native table, and
  `ActivitySortHead` gives its heads the sort buttons of a `Table`.
- An item of a feed can render only a template component: a function that
  only returns markup, such as `ButtonLink` and an icon. It cannot render the
  `Button` of the admin or a part of Phem UI, such as a dialog trigger. Thus
  an action of an item is a `ButtonLink`, and a `ButtonLink` with `modal`
  opens the details of the item, as the link of an activity does.
- A `#[Url]` property has its value of the query string in `mount()`. Thus a
  page that loads its data in `mount()` uses the property, and it does not
  read the `Request`.
- Use the `Autocomplete` of Phem UI for a filter with suggestions of the
  server, such as the event filter of `ActivityPage`. Keep the text in a state
  in the `onChange` handler of its input, filter the suggestions in the
  render, and set the filter in the `onClick` handler of an item. An empty
  text removes the filter.
- Keep the search, the filters, the sort and the page number in the URL, with
  `#[State, Url]`. These values come from the user. Convert them to value
  objects in the component and ignore the values that are not valid.
- Use the `Table` of Phem UI for a table of data, such as `ProductList`. Keep
  the box of the table (`rounded-popup`, `bg-background`) around it, and give
  `px-5` to its heads and its cells.
- A `TableHead` with a `sortKey` sorts the list. The key is a value of the
  sort enum of the query, such as `ProductSort`. The page keeps the sort in
  the URL as one text, such as `-price`, and its handler of `onSort` shows the
  first page again. Read the text with `Sort::parse()` and the values of the
  enum, and use the default sort for a text that is not valid. Give the sort
  that the list has to the `Table`, and not the text of the URL.
- Use the Phem UI components (`Phem\Ui`) for the controls. Enable the Stimulus
  controller of a new component in `context/admin/assets/controllers.json`.
- `context/admin/src/Shared/Presentation/Ui` holds the components that all the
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
- Use the `Button` of `Shared/Presentation/Ui`, not the `Button` of `Phem\Ui`. It
  replaces the Phem UI button, and it has the props `variant` (`outline`,
  `primary`, `ghost`), `size` (`md`, `icon`, `icon-sm`) and `danger`.
  `ButtonLink` and `ConfirmButton` have the same props. Do not write the
  classes of a look at a button: `ButtonVariant::classes()` holds the recipe,
  with `Phem\variants()`. Add a look there, as a value of an axis or as a
  compound variant.
- A component with more than one look gets a backed enum prop. The enum is in
  the `Presentation/Model` directory of the module of the component. One axis needs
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
  PHP class in `Product/Presentation/Model`, so it does not use a class of a `.phem`
  file.
- Check the values with Validator constraints on the properties of the draft.
  Give each constraint a message for the user. Use `Assert\Sequentially` when a
  property has many rules, so a field shows one error. The submit handler has
  `#[Validated]`, and `phem:error` shows each error below its field.
- The constraints of a draft repeat the domain rules that the user can break.
  The domain value objects stay the source of the rules. The handler converts
  the values of the valid draft to value objects, and it does not catch the
  errors of the value objects.
- Use `ConfirmButton` for an action that deletes data. It asks in the
  confirm dialog of `AdminLayout`.
- Report the result of a command with a toast: `$reply->toast->success()`.
  `AdminLayout` holds the `ToastViewport`.
- A component that gets an id of the URL finds the entity in its `mount()`,
  with a lookup service such as `ProductLookup`, which throws a 404 error. The
  page or a child component can do this: `ProductPage` and `ProductForm` are
  the examples. Do not find the entity twice. Do not throw an HTTP error in a
  `<Suspense>` boundary that streams: the response then keeps the 200 status.
- Run `make check` after each change of a `.phem` file.

### Api context (OpenApiBundle)

- Only the api context uses `open-solid/open-api-bundle`. A controller is an
  invokable `final readonly` class with the name `<Verb><Subject>Endpoint`, such
  as `context/api/src/Presentation/Health/GetHealthEndpoint.php`.
- An endpoint with a constructor has `#[AsController]`, so the container gives
  it its services. `GetProductsEndpoint` and `GetProductEndpoint` are the
  reference endpoints.
- Declare the route with a route attribute of the bundle, such as `#[Get]` or
  `#[Post]`, not with `#[Route]`. The attribute is also the OpenAPI operation.
- Return a response class with the name `<Subject>Response`, such as
  `HealthResponse`. Add `#[Schema]` to the class and
  `#[Property]` to each property, so the OpenAPI document describes the
  response. The bundle serializes the response class to JSON.
- The Swagger UI is at `/` and the OpenAPI document is at `/openapi.json`.
  `context/api/config/openapi/api.yaml` holds the fixed parts of the document,
  such as `info`.
- The Swagger UI page is the template of the bundle. Its request interceptor
  asks for JSON, because Swagger UI sends `Accept: */*` for a response with the
  `application/json` media type. The `openapi.swagger_ui.default_accept`
  option holds the media type. Its default value is `application/json`, so
  `context/api/config/packages/openapi.yaml` does not set it.
- An endpoint that returns a list has `#[GetCollection]` and returns a `Page`
  of `Presentation/Common`. A `Page` gives the paginator of a query to the
  bundle and converts each item to its response class. The response has the
  `items` of the page and the `totalItems` of the list.
- The query parameters of an endpoint are a class with the name
  `<Verb><Subject>Params`, such as `GetProductsParams`. The endpoint gets it
  with `#[Query(validationFailedStatusCode: 422)]`. The class uses the
  `PaginationParams` trait of the bundle for `page` and `itemsPerPage`, and it
  has a `#[Param]` property for each filter.
- The constraints of a params class repeat the rules of the value objects, as
  the constraints of a draft do. Its `toQuery()` method converts the valid
  values to the query of the use case. An empty value of a filter is no filter.
- An id in a path is a `string` with `#[Path(format: 'uuid')]`. The bundle
  checks the format, and the endpoint converts the id to its value object.
- A value that is not valid gives a 422 response with the `violations`.
- An endpoint does not catch a domain error.
  `context/api/config/packages/framework.yaml` gives the status code of a base
  class of the domain errors: `EntityNotFound` is 404. Add the status code of
  another base class there when an endpoint needs it.
- Declare each error response of an endpoint in the `responses` of its route
  attribute, with a description. The bundle adds the body.
- An endpoint has a test in `tests/context/api/Presentation/<Subject>`. The
  test extends `Api\Tests\ApiKernelTestCase` and sends a request to the kernel
  with `getJson()`. A test that needs data creates the schema and the data in
  `setUp()`, with `createSchema()`.
- A params class has a unit test. It has a test for each value that a value
  object rejects, so `toQuery()` does not throw for valid parameters.

### Workers (Docker Compose)

- The image is the stable FrankenPHP image. Its web server runs the `admin`
  and `api` servers.
- The `admin` and `api` servers run FrankenPHP in the worker mode. A FrankenPHP
  worker starts the kernel one time and keeps it in memory for all its
  requests. `x-frankenphp-config` of `etc/docker/compose.yaml` holds the
  `worker` config, and each server gets it in `FRANKENPHP_CONFIG`.
- A service lives for many requests in a FrankenPHP worker. Do not keep the
  data of one request in a property of a service.
- A FrankenPHP worker starts again when a watched file changes, so a request
  uses the new code. The `watch` lines of the config name these files: the YAML
  files and `bundles.php` of `config/`, the PHP and YAML files of
  `context/`, the PHP, XML and YAML files of `src/`, the compiled `.phem` files
  of `var/phem`, and the PHP files of `vendor/composer`, which Composer writes
  after it installs the packages. Add a `watch` line for a new directory or a
  new file type.
- Do not watch a file that the app writes, such as `config/reference.php` or
  the files of `var/cache`. The kernel writes `config/reference.php` when it
  builds the container, so the worker would start again and again.
- A FrankenPHP worker does not watch the `.env` files. Start the servers again
  after a change of a `.env` file: `make restart`.
- A FrankenPHP worker cannot start without the packages, and its server then
  stops. Thus `make up` installs the packages first when `vendor/` does not
  exist.
- The `admin` server also runs the two compilers of the admin context, because
  only this context has `.phem` files and Tailwind CSS: `phemc watch`, which
  compiles the `.phem` files, and `tailwind:build --watch`, which builds the
  CSS. Its entrypoint, `etc/docker/admin/entrypoint.sh`, starts each compiler
  with the `compile` function, and then starts the web server as the main
  process. The function starts a compiler again when it stops.
- `phemc watch` also serves the hot reload stream of Phem. An open page of the
  admin then shows a change with its state, and it does not load again. The
  changes are those of a `.phem` file, of a PHP class of `context/admin/src`
  or of `src/`, of the assets of the admin and of the CSS of Tailwind. A
  change of a JavaScript file loads the page again.
- The stream is on port 35729 of the `admin` server (`--hot`). The `proxy`
  server gives it to the browser at https://hot.store.localhost (`--hot-url`),
  so an HTTPS page can use it. Hot reload runs only with the debug mode of
  the kernel.
- A FrankenPHP worker starts again after a build of `phemc`, because it
  watches `var/phem`. The page then renders with the new code.
- The `messenger` server runs the Messenger worker:
  `messenger:consume async`. It consumes the domain events of all contexts. It
  has its own container, with a restart when the worker stops and no health
  check. Its entrypoint is `etc/docker/messenger/entrypoint.sh`.
- Do not write a script in `etc/docker/compose.yaml`. A server that does not
  run the default command of the image has an entrypoint script in
  `etc/docker/<server>/entrypoint.sh`, and the Compose file names it in
  `entrypoint`. The script is executable, and its last command starts the main
  process with `exec`.
- Add a process that only one context needs to the entrypoint of the server of
  that context. Give a process that all contexts use its own server.
- The Messenger worker keeps its code and its container in memory. Start it
  again after a change of a subscriber or of a command that a subscriber
  executes: `make worker`.
- The output of a compiler is in the log of the `admin` server, and the output
  of the Messenger worker is in the log of the `messenger` server. The log of
  the `admin` and `api` servers shows each start of the FrankenPHP workers:
  `make logs`.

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
  `InMemoryProductRepository`. A read model has an in-memory repository also,
  such as `InMemoryProductMetricsRepository`.
- The test of a projector gives the projector a stub of `CommandBus` and
  asserts the commands that the projector executed. The tests of the handlers
  assert the numbers.
- A test of a flow through many classes is next to the test of the class that
  starts the flow. `ActivityLogTest` is next to `ActivityRecorderTest`: it
  executes the commands of the products and reads the activity log with the
  query bus.
- The in-memory collection does not sort two equal `DateTimeImmutable` objects
  or two equal value objects by the next field of an `orderBy()`. Test such an
  order with the database, as `ProductsPageTest` does for the products with
  the same currency.
- The test of a page that reads a projection changes the data with
  `CommandBus::execute()`, so the projector runs. The tests have no Messenger
  worker: the subscribers run before the command returns.
- Create an aggregate for a test with its Object Mother, such as
  `ProductMother::create()`. Its `createdAt` parameter sets the time of the
  creation, for a test of an order by that time.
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
- An admin page has a test in `tests/context/admin/<Module>/Presentation/Ui`.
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

- `opensolid.bus.strategy` selects the bus. The value here is `symfony`, which
  is the default when `symfony/messenger` is installed. OpenSolid then
  configures the buses, the transports and the routing of Messenger.
  `bin/console debug:config opensolid` and `bin/console debug:messenger` show
  the resolved configuration.
- `config/packages/messenger.yaml` holds only the changes to the Messenger
  configuration of OpenSolid, such as the `sync://` transport of the tests.
