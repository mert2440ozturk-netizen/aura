from collections.abc import Iterator
from contextlib import contextmanager

import psycopg
from pgvector.psycopg import register_vector

from app.core.config import (
    DB_DATABASE,
    DB_HOST,
    DB_PASSWORD,
    DB_PORT,
    DB_USERNAME,
)


@contextmanager
def database_connection() -> Iterator[psycopg.Connection]:
    with psycopg.connect(
        host=DB_HOST,
        port=DB_PORT,
        dbname=DB_DATABASE,
        user=DB_USERNAME,
        password=DB_PASSWORD,
        connect_timeout=5,
    ) as connection:
        register_vector(connection)

        yield connection