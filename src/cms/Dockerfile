# syntax = edrevo/dockerfile-plus

# We extend the official Sail image by using a combination of
# the docker-compose `context` and the "INCLUDE" directive
INCLUDE+ ./Dockerfile


ARG TARGETARCH
# Keep in sync with the Hugo version in HOSTING_CHANGELOG.md.
ARG HUGO_VERSION=0.171.1
ARG HUGO_SHA256_amd64=fafdf1a78bb49fcf477407e11cb5a4e746cb819aeb870e80253b9e3a6be3537f
ARG HUGO_SHA256_arm64=332a02cf1fb8c15717befab8d80b03d47041820c208f614c6c40e3c424067f6f
ARG PAGEFIND_VERSION=1.6.0
ARG PAGEFIND_SHA256_amd64=004d40c9a644c995dadc42b8031196c6f17e7a6dacf9a6c15c63286dd6ead5f2
ARG PAGEFIND_SHA256_arm64=ad286f25e3109a2c6c740bb46998f75e1eae93df41f64c4699f0c2bc8db101ce

# Install Hugo  -  https://github.com/gohugoio/hugo/releases
# Note: We use the tarball, as `.deb` packages are only published for `amd64`
# The checksums come from `hugo_<version>_checksums.txt` in the release; update them together with the version.
RUN curl -fL -o hugo.tar.gz https://github.com/gohugoio/hugo/releases/download/v${HUGO_VERSION}/hugo_extended_${HUGO_VERSION}_linux-${TARGETARCH}.tar.gz \
    && case "$TARGETARCH" in amd64) SHA256="$HUGO_SHA256_amd64" ;; arm64) SHA256="$HUGO_SHA256_arm64" ;; esac \
    && echo "$SHA256  hugo.tar.gz" | sha256sum -c - \
    && tar -xf hugo.tar.gz -C /usr/local/bin hugo \
    && rm hugo.tar.gz

# Install Pagefind (search index for the static website)  -  https://github.com/Pagefind/pagefind/releases
# The checksums come from the `.sha256` files in the release; update them together with the version.
RUN case "$TARGETARCH" in amd64) ARCH=x86_64; SHA256="$PAGEFIND_SHA256_amd64" ;; arm64) ARCH=aarch64; SHA256="$PAGEFIND_SHA256_arm64" ;; esac \
    && curl -fL -o pagefind.tar.gz https://github.com/Pagefind/pagefind/releases/download/v${PAGEFIND_VERSION}/pagefind-v${PAGEFIND_VERSION}-${ARCH}-unknown-linux-musl.tar.gz \
    && echo "$SHA256  pagefind.tar.gz" | sha256sum -c - \
    && tar -xf pagefind.tar.gz -C /usr/local/bin pagefind \
    && rm pagefind.tar.gz

# install exif
RUN apt-get update && apt-get install -y exiftool

# PHP ini
RUN echo "zend.assertions=1" >>  /etc/php/8.4/cli/conf.d/999-development.ini
