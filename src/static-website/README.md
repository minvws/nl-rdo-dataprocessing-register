# Verwerkings register public website

This directory contains a hugo configuration for building static html files for the public website. The markdown content for this website will be provided by the CMS.

The styling is Manon with its `rijkshuisstijl-2008` theme, both installed with npm in this directory. Vite compiles `assets/main.scss` to `assets/build`.

# Getting started

## Prerequisites

-   An up-to-date [Docker (Desktop)](https://www.docker.com/products/docker-desktop/) installation
-   Run `task frontend:build` in `src/cms`, and again after every change to the SCSS

### Run development server

```
docker run -p 1313:1313 \
  -v ${PWD}:/src \
  --rm \
  hugomods/hugo:exts-0.120.4 \
  hugo server --bind 0.0.0.0
```

### Build site

```
docker run \
  -v ${PWD}:/src \
  hugomods/hugo:exts-0.120.4 \
  hugo
```
