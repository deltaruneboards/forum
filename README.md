# DUMB forum files

This repository hosts forum files for the DELTARUNE Unofficial Message Boards. All commits to this repository are automatically synchronized to the server hosting the forum.

## Installation

If you want to contribute to this repository, you might want to set up a local instance of the DUMB to run on your computer. (If you're contributing exclusively JavaScript and CSS you may not need to do that! You can test your changes through browser extensions.)

It is recommended to use WSL to run the forum on Windows.

### Clone the repository

Install [Git](https://git-scm.com/) and [Git LFS](https://git-lfs.github.com/), then clone this repository:

```sh
git clone https://github.com/deltaruneboards/forum.git
cd forum
git lfs install
git lfs pull
```

### Run the forum

Install [Docker Engine](https://docs.docker.com/get-docker/engine/), then open the forum repository and run:

```sh
docker-compose up -d
```

You can then view the forum at http://localhost:4000/. Log in using the account `admin` with password `aaaabbbb`. Your changes to the code are automatically visible. If you want to stop running the forum, run:

```sh
docker-compose down
```

If you happen to change any files specifically in the `docker/` directory, you will need to rebuild the Docker images, and then restart the containers:

```sh
docker-compose down
docker-compose build
docker-compose up -d
```

## Scripts

This repository comes with some maintenance scripts you can run:

- `./scripts/enter_db.sh`: enters the MariaDB console of the locally-running forum instance
- `./scripts/update_dump.sh`: (to be run by administrators) updates `dump.sql` with new values from production (make sure to check there are no secrets in there)
