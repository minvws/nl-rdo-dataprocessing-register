# syntax = edrevo/dockerfile-plus

# We extend the official Sail image by using a combination of
# the docker-compose `context` and the "INCLUDE" directive
INCLUDE+ ./Dockerfile


ARG TARGETARCH
# Keep in sync with the Hugo version in HOSTING_CHANGELOG.md.
ARG HUGO_VERSION=0.170.1
ARG PAGEFIND_VERSION=1.6.0

# Install Hugo  -  https://github.com/gohugoio/hugo/releases
# Note: We use the tarball, as `.deb` packages are only published for `amd64`
RUN curl -LJO https://github.com/gohugoio/hugo/releases/download/v${HUGO_VERSION}/hugo_extended_${HUGO_VERSION}_linux-${TARGETARCH}.tar.gz
RUN tar -xf hugo_extended_${HUGO_VERSION}_linux-${TARGETARCH}.tar.gz -C /usr/local/bin hugo
RUN rm hugo_extended_${HUGO_VERSION}_linux-${TARGETARCH}.tar.gz

# Install Pagefind (search index for the static website)  -  https://github.com/Pagefind/pagefind/releases
# Note: We replace `amd64`/`arm64` with `x86_64`/`aarch64` in the filename, as Pagefind uses those names
RUN curl -LJO https://github.com/Pagefind/pagefind/releases/download/v${PAGEFIND_VERSION}/pagefind-v${PAGEFIND_VERSION}-$(echo "$TARGETARCH" | sed "s/amd64/x86_64/;s/arm64/aarch64/")-unknown-linux-musl.tar.gz
RUN tar -xf pagefind-v${PAGEFIND_VERSION}-$(echo "$TARGETARCH" | sed "s/amd64/x86_64/;s/arm64/aarch64/")-unknown-linux-musl.tar.gz -C /usr/local/bin pagefind
RUN rm pagefind-v${PAGEFIND_VERSION}-*.tar.gz

# install exif
RUN apt-get update && apt-get install -y exiftool

# PHP ini
RUN echo "zend.assertions=1" >>  /etc/php/8.4/cli/conf.d/999-development.ini
