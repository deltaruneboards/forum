#!/usr/bin/env python3

import subprocess
import time


def cmd(*args):
    return [
        "mariadb",
        "--socket=/var/run/mariadb/mariadb.sock",
        "--user=root",
        "--password=aaaaaaaaaaaaaaaa",
        *args,
    ]


def execute(sql):
    return subprocess.run(
        cmd("--execute", sql),
        check=True,
        capture_output=True,
        text=True,
    ).stdout.strip()


def wait_for_database():
    while True:
        try:
            execute("SELECT 1")
            return
        except (subprocess.CalledProcessError, OSError):
            time.sleep(2)


def database_exists():
    return execute(
        "SELECT COUNT(*) FROM information_schema.schemata "
        "WHERE schema_name = 'deltaruneboards'"
    ) == "1"


def import_dump():
    execute(
        "CREATE DATABASE `deltaruneboards` "
        "CHARACTER SET utf8mb4 "
        "COLLATE utf8mb4_unicode_ci"
    )
    with open("/init/dump.sql", "rb") as dump:
        subprocess.run(
            cmd("--database=deltaruneboards"),
            stdin=dump,
            check=True,
        )


def main():
    wait_for_database()
    if database_exists():
        return
    import_dump()


if __name__ == "__main__":
    main()
