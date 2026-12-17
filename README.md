# ddd-cqs-rest-api-demo

This project is a demo of the [OpenSolid](https://github.com/open-solid/core)
approach on Symfony: a modular architecture with DDD building blocks.

The `Store/Product` module is the reference module. It has three layers:

- `Domain`: the `Product` aggregate, its value objects, events and errors,
  and the `ProductMetrics` read model.
- `Application`: the use cases (create, update, delete, find, search). Each use
  case is a command or a query with its handler. It also has the product
  metrics: a projection that the product events keep up to date for the
  dashboard.
- `Infrastructure`: the Doctrine repositories, the XML mappings and the
  projector of the product metrics.

The `Platform/Activity` module is the activity log. One subscriber gets the
domain events of all modules and records each event: its name, its payload and
its time.
The `Activity` page of the admin shows the log, with an event filter and the
payload of each activity.

The app runs on FrankenPHP in Docker, in the worker mode, and stores the data
in SQLite. Symfony Messenger sends the domain events to its Doctrine transport,
and a Messenger worker runs their subscribers.

## Requirements

- Docker with Docker Compose
- Make
- [mkcert](https://github.com/FiloSottile/mkcert), with its local CA installed
  (`mkcert -install`): it makes the HTTPS certificate of the subdomains

## Start

```bash
make start
```

The project has one application for each kernel context. Each application has
its own bundles, configuration and routes in `context/<context>/`, and all
applications share the modules of `src/`.

| Context | URL | Content |
| --- | --- | --- |
| `admin` | https://admin.store.localhost | The backoffice, with Phem |
| `api` | https://api.store.localhost | The API, with the Swagger UI at `/` |

A proxy sends each subdomain to the server of its context, with HTTPS. The first
`make start` creates the certificate with mkcert in `etc/docker/proxy/certs`.
The servers are also at http://localhost:8080 (`admin`) and
http://localhost:8081 (`api`), without HTTPS.

An open page of the admin shows a change of its code with no page load: the
hot reload of Phem. The proxy gives its stream at https://hot.store.localhost.

Run a console command in a context with the `k` variable:

```bash
make console c="debug:router" k=api
```

## License

This project has the MIT license. See the [LICENSE](LICENSE) file.
