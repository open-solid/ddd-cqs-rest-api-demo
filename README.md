# DDD demo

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

The app is then available at http://localhost:8080.

## License

This project has the MIT license. See the [LICENSE](LICENSE) file.
