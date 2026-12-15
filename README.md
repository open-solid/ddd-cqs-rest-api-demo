# ddd-cqs-rest-api-demo

This project is a demo of the [OpenSolid](https://github.com/open-solid/core)
approach on Symfony: a modular architecture with DDD building blocks.

The `Store/Product` module is the reference module. It has three layers:

- `Domain`: the `Product` aggregate, its value objects, events and errors.
- `Application`: the use cases (create, update, delete, find, search). Each use
  case is a command or a query with its handler.
- `Infrastructure`: the Doctrine repository and the XML mapping.

The app runs on FrankenPHP in Docker and stores the data in SQLite.

## Requirements

- Docker with Docker Compose
- Make

## Start

```bash
make start
```

The project has one application for each kernel context. Each application has
its own bundles, configuration and routes in `context/<context>/`, and all
applications share the modules of `src/`.

| Context | URL | Content |
| --- | --- | --- |
| `admin` | http://admin.store.localhost:8000 | The backoffice, with Phem |
| `api` | http://api.store.localhost:8000 | The API, with the Swagger UI at `/` and the health check at `/health` |

A proxy on port 8000 sends each subdomain to the server of its context. The
servers are also at http://localhost:8080 (`admin`) and http://localhost:8081
(`api`).

Run a console command in a context with the `k` variable:

```bash
make console c="debug:router" k=api
```

## License

This project has the MIT license. See the [LICENSE](LICENSE) file.
